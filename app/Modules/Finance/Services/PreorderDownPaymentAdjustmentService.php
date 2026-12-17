<?php

declare(strict_types=1);

namespace App\Modules\Finance\Services;

use App\Modules\Deliveries\Services\DeliveryStatus;
use App\Modules\Finance\Repositories\PreorderDownPaymentAdjustmentRepository;
use CodeIgniter\Database\ConnectionInterface;
use CodeIgniter\Exceptions\PageNotFoundException;
use DomainException;

final class PreorderDownPaymentAdjustmentService
{
    public function __construct(
        private readonly ConnectionInterface $db,
        private readonly PreorderDownPaymentAdjustmentRepository $preorders,
        private readonly PaymentAmount $amounts,
        private readonly PaymentBalanceCalculator $balances,
        private readonly PreorderDownPaymentLimitCalculator $limits,
    ) {
    }

    /** @return array{preorder: array<string, mixed>, maximumAmount: string} */
    public function formData(int $tenantId, int $preorderId): array
    {
        $preorder = $this->preorderForAdjustment($tenantId, $preorderId);
        $totalInCents = $this->preorderTotalInCents($preorder, $this->preorders->itemsForPreorderForUpdate($tenantId, $preorderId));
        $entry = $this->preorders->entryForPreorderForUpdate($tenantId, $preorderId);
        $allocatedInCents = $entry === null
            ? 0
            : $this->sumAllocationsInCents($this->preorders->allocationsForEntryForUpdate($tenantId, (int) $entry['id']));

        return [
            'preorder' => $preorder,
            'maximumAmount' => $this->amounts->fromCents(
                $this->limits->maximumInCents($totalInCents, $allocatedInCents),
            ),
        ];
    }

    public function adjust(
        int $tenantId,
        int $preorderId,
        int $actorUserId,
        string $newAmount,
        ?string $reason,
    ): void {
        $newAmountInCents = $this->amounts->toCents($newAmount);
        $this->db->transStart();

        try {
            $preorder = $this->preorders->preorderForTenantForUpdate($tenantId, $preorderId);
            if ($preorder === null) {
                throw PageNotFoundException::forPageNotFound();
            }
            $this->assertAdjustableStatus((string) $preorder['status']);

            $totalInCents = $this->preorderTotalInCents(
                $preorder,
                $this->preorders->itemsForPreorderForUpdate($tenantId, $preorderId),
            );
            $entry = $this->preorders->entryForPreorderForUpdate($tenantId, $preorderId);
            $allocatedInCents = $entry === null
                ? 0
                : $this->sumAllocationsInCents(
                    $this->preorders->allocationsForEntryForUpdate($tenantId, (int) $entry['id']),
                );
            $maximumInCents = $this->limits->maximumInCents($totalInCents, $allocatedInCents);
            if ($newAmountInCents > $maximumInCents) {
                throw new DomainException('O sinal não pode exceder o valor ainda disponível da pré-venda.');
            }

            $oldAmountInCents = $this->amounts->toCents((string) $preorder['down_payment_amount']);
            if ($oldAmountInCents === $newAmountInCents) {
                throw new DomainException('Informe um valor diferente da entrada atual.');
            }

            $now = gmdate('Y-m-d H:i:s');
            $newAmountDecimal = $this->amounts->fromCents($newAmountInCents);
            if (! $this->preorders->updatePreorder($tenantId, $preorderId, [
                'down_payment_amount' => $newAmountDecimal,
                'updated_at' => $now,
            ])) {
                throw new \RuntimeException('Não foi possível atualizar a entrada da pré-venda.');
            }

            $outstandingInCents = $totalInCents - $newAmountInCents;
            if ($entry === null && $outstandingInCents > 0) {
                if (! $this->preorders->createEntry([
                    'tenant_id' => $tenantId,
                    'preorder_id' => $preorderId,
                    'description' => 'Saldo da pré-venda ' . $preorder['reference'],
                    'due_date' => $preorder['expected_delivery_date'] ?: null,
                    'amount' => $this->amounts->fromCents($outstandingInCents),
                    'status' => 'pending',
                    'created_at' => $now,
                    'updated_at' => $now,
                ])) {
                    throw new \RuntimeException('Não foi possível criar o saldo financeiro da pré-venda.');
                }
            }

            if ($entry !== null && ! $this->preorders->updateEntry($tenantId, (int) $entry['id'], [
                'amount' => $this->amounts->fromCents($outstandingInCents),
                'status' => $outstandingInCents === 0
                    ? 'paid'
                    : $this->balances->statusFor($outstandingInCents, $allocatedInCents),
                'updated_at' => $now,
            ])) {
                throw new \RuntimeException('Não foi possível atualizar o saldo financeiro da pré-venda.');
            }

            if (! $this->preorders->createAdjustment([
                'tenant_id' => $tenantId,
                'preorder_id' => $preorderId,
                'actor_user_id' => $actorUserId,
                'old_amount' => $this->amounts->fromCents($oldAmountInCents),
                'new_amount' => $newAmountDecimal,
                'reason' => trim((string) $reason) ?: null,
                'created_at' => $now,
            ])) {
                throw new \RuntimeException('Não foi possível registrar o histórico do ajuste da entrada.');
            }
        } catch (\Throwable $exception) {
            $this->db->transRollback();

            throw $exception;
        }

        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            throw new \RuntimeException('Não foi possível ajustar a entrada da pré-venda.');
        }
    }

    /** @return array<string, mixed> */
    private function preorderForAdjustment(int $tenantId, int $preorderId): array
    {
        $preorder = $this->preorders->preorderForTenant($tenantId, $preorderId);
        if ($preorder === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        $this->assertAdjustableStatus((string) $preorder['status']);

        return $preorder;
    }

    private function assertAdjustableStatus(string $status): void
    {
        if ($status === DeliveryStatus::CANCELED) {
            throw new DomainException('Não é possível ajustar a entrada de uma pré-venda cancelada.');
        }
    }

    /** @param array<string, mixed> $preorder @param list<array<string, mixed>> $items */
    private function preorderTotalInCents(array $preorder, array $items): int
    {
        $itemsTotal = 0;
        foreach ($items as $item) {
            $itemsTotal += (int) $item['quantity'] * $this->amounts->toCents((string) $item['unit_price']);
        }

        return max(
            0,
            $itemsTotal
                + $this->amounts->toCents((string) $preorder['shipping_amount'])
                - $this->amounts->toCents((string) $preorder['discount_amount']),
        );
    }

    /** @param list<array<string, mixed>> $allocations */
    private function sumAllocationsInCents(array $allocations): int
    {
        $total = 0;
        foreach ($allocations as $allocation) {
            $total += $this->amounts->toCents((string) $allocation['amount']);
        }

        return $total;
    }
}
