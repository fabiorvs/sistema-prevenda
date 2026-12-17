<?php

declare(strict_types=1);

namespace App\Modules\Finance\Services;

use App\Modules\Finance\Repositories\PaymentAdjustmentRepository;
use CodeIgniter\Database\ConnectionInterface;
use CodeIgniter\Exceptions\PageNotFoundException;
use DomainException;

final class PaymentAdjustmentService
{
    public function __construct(
        private readonly ConnectionInterface $db,
        private readonly PaymentAdjustmentRepository $payments,
        private readonly PaymentAmount $amounts,
        private readonly PaymentBalanceCalculator $balances,
        private readonly PaymentAdjustmentLimitCalculator $limits,
    ) {
    }

    /** @return array{payment: array<string, mixed>, maximumAmount: string} */
    public function formData(int $tenantId, int $preorderId, int $paymentId): array
    {
        $payment = $this->paymentForAdjustment($tenantId, $preorderId, $paymentId);
        $allocation = $this->singleAllocation($tenantId, $paymentId);
        $entry = $this->payments->financialEntryForTenant($tenantId, (int) $allocation['financial_entry_id']);

        if ($entry === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $maximum = $this->limits->maximumReplacementInCents(
            $this->amounts->toCents((string) $entry['amount']),
            $this->sumAllocationsInCents($this->payments->allocationsForEntry($tenantId, (int) $entry['id'])),
            $this->amounts->toCents((string) $allocation['amount']),
        );

        return [
            'payment' => $payment,
            'maximumAmount' => $this->amounts->fromCents($maximum),
        ];
    }

    public function adjust(
        int $tenantId,
        int $preorderId,
        int $paymentId,
        int $actorUserId,
        string $newAmount,
        ?string $reason,
    ): void {
        $newAmountInCents = $this->amounts->toCents($newAmount);
        if ($newAmountInCents <= 0) {
            throw new DomainException('O pagamento deve ser maior que zero.');
        }

        $this->db->transStart();

        try {
            $payment = $this->payments->findPaymentForTenantForUpdate($tenantId, $preorderId, $paymentId);
            if ($payment === null) {
                throw PageNotFoundException::forPageNotFound();
            }
            if ($this->payments->hasRefundForPayment($tenantId, $paymentId)) {
                throw new DomainException('Não é possível ajustar um pagamento que já foi estornado.');
            }

            $allocation = $this->singleLockedAllocation($tenantId, $paymentId);
            $entry = $this->payments->financialEntryForTenantForUpdate($tenantId, (int) $allocation['financial_entry_id']);
            if ($entry === null) {
                throw PageNotFoundException::forPageNotFound();
            }

            $oldAmountInCents = $this->amounts->toCents((string) $payment['amount']);
            if ($oldAmountInCents === $newAmountInCents) {
                throw new DomainException('Informe um valor diferente do pagamento atual.');
            }

            $entryAmountInCents = $this->amounts->toCents((string) $entry['amount']);
            $allocatedInCents = $this->sumAllocationsInCents(
                $this->payments->allocationsForEntryForUpdate($tenantId, (int) $entry['id']),
            );
            $allocationAmountInCents = $this->amounts->toCents((string) $allocation['amount']);
            $maximumInCents = $this->limits->maximumReplacementInCents(
                $entryAmountInCents,
                $allocatedInCents,
                $allocationAmountInCents,
            );
            $this->balances->assertDoesNotExceedRemaining($newAmountInCents, $maximumInCents);

            $now = gmdate('Y-m-d H:i:s');
            $newAmountDecimal = $this->amounts->fromCents($newAmountInCents);
            if (! $this->payments->updatePaymentAmount($tenantId, $paymentId, [
                'amount' => $newAmountDecimal,
                'updated_at' => $now,
            ])) {
                throw new \RuntimeException('Não foi possível atualizar o pagamento.');
            }
            if (! $this->payments->updateAllocationAmount($tenantId, (int) $allocation['id'], [
                'amount' => $newAmountDecimal,
                'updated_at' => $now,
            ])) {
                throw new \RuntimeException('Não foi possível atualizar o rateio do pagamento.');
            }

            $newAllocatedInCents = $allocatedInCents - $allocationAmountInCents + $newAmountInCents;
            if (! $this->payments->updateFinancialEntryStatus($tenantId, (int) $entry['id'], [
                'status' => $this->balances->statusFor($entryAmountInCents, $newAllocatedInCents),
                'updated_at' => $now,
            ])) {
                throw new \RuntimeException('Não foi possível atualizar o status da conta.');
            }
            if (! $this->payments->createAdjustment([
                'tenant_id' => $tenantId,
                'payment_id' => $paymentId,
                'actor_user_id' => $actorUserId,
                'old_amount' => $this->amounts->fromCents($oldAmountInCents),
                'new_amount' => $newAmountDecimal,
                'reason' => trim((string) $reason) ?: null,
                'created_at' => $now,
            ])) {
                throw new \RuntimeException('Não foi possível registrar o histórico do ajuste.');
            }
        } catch (\Throwable $exception) {
            $this->db->transRollback();

            throw $exception;
        }

        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            throw new \RuntimeException('Não foi possível ajustar o pagamento.');
        }
    }

    /** @return array<string, mixed> */
    private function paymentForAdjustment(int $tenantId, int $preorderId, int $paymentId): array
    {
        $payment = $this->payments->findPaymentForTenant($tenantId, $preorderId, $paymentId);
        if ($payment === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        if ($this->payments->hasRefundForPayment($tenantId, $paymentId)) {
            throw new DomainException('Não é possível ajustar um pagamento que já foi estornado.');
        }

        return $payment;
    }

    /** @return array<string, mixed> */
    private function singleAllocation(int $tenantId, int $paymentId): array
    {
        return $this->requireSingleAllocation($this->payments->allocationsForPayment($tenantId, $paymentId));
    }

    /** @return array<string, mixed> */
    private function singleLockedAllocation(int $tenantId, int $paymentId): array
    {
        return $this->requireSingleAllocation($this->payments->allocationsForPaymentForUpdate($tenantId, $paymentId));
    }

    /** @param list<array<string, mixed>> $allocations @return array<string, mixed> */
    private function requireSingleAllocation(array $allocations): array
    {
        if (count($allocations) !== 1) {
            throw new DomainException('Este pagamento não pode ser ajustado porque possui rateios financeiros incompatíveis.');
        }

        return $allocations[0];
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
