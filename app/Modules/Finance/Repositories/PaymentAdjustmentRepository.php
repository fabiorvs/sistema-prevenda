<?php

declare(strict_types=1);

namespace App\Modules\Finance\Repositories;

use CodeIgniter\Database\ConnectionInterface;

final class PaymentAdjustmentRepository
{
    public function __construct(private readonly ConnectionInterface $db)
    {
    }

    /** @return array<string, mixed>|null */
    public function findPaymentForTenant(int $tenantId, int $preorderId, int $paymentId): ?array
    {
        return $this->db->table('payments')
            ->where([
                'id' => $paymentId,
                'tenant_id' => $tenantId,
                'preorder_id' => $preorderId,
                'type' => 'payment',
                'status' => 'confirmed',
            ])
            ->get()
            ->getRowArray();
    }

    /** @return list<array<string, mixed>> */
    public function allocationsForPayment(int $tenantId, int $paymentId): array
    {
        return $this->db->table('payment_allocations')
            ->where(['tenant_id' => $tenantId, 'payment_id' => $paymentId])
            ->get()
            ->getResultArray();
    }

    /** @return array<string, mixed>|null */
    public function financialEntryForTenant(int $tenantId, int $entryId): ?array
    {
        return $this->db->table('financial_entries')
            ->where(['id' => $entryId, 'tenant_id' => $tenantId])
            ->get()
            ->getRowArray();
    }

    /** @return list<array<string, mixed>> */
    public function allocationsForEntry(int $tenantId, int $entryId): array
    {
        return $this->db->table('payment_allocations')
            ->where(['tenant_id' => $tenantId, 'financial_entry_id' => $entryId])
            ->get()
            ->getResultArray();
    }

    /** @return array<string, mixed>|null */
    public function findPaymentForTenantForUpdate(int $tenantId, int $preorderId, int $paymentId): ?array
    {
        return $this->db->query(
            'SELECT * FROM payments WHERE id = ? AND tenant_id = ? AND preorder_id = ? AND type = ? AND status = ? FOR UPDATE',
            [$paymentId, $tenantId, $preorderId, 'payment', 'confirmed'],
        )->getRowArray();
    }

    /** @return list<array<string, mixed>> */
    public function allocationsForPaymentForUpdate(int $tenantId, int $paymentId): array
    {
        return $this->db->query(
            'SELECT * FROM payment_allocations WHERE tenant_id = ? AND payment_id = ? FOR UPDATE',
            [$tenantId, $paymentId],
        )->getResultArray();
    }

    /** @return array<string, mixed>|null */
    public function financialEntryForTenantForUpdate(int $tenantId, int $entryId): ?array
    {
        return $this->db->query(
            'SELECT * FROM financial_entries WHERE id = ? AND tenant_id = ? FOR UPDATE',
            [$entryId, $tenantId],
        )->getRowArray();
    }

    /** @return list<array<string, mixed>> */
    public function allocationsForEntryForUpdate(int $tenantId, int $entryId): array
    {
        return $this->db->query(
            'SELECT * FROM payment_allocations WHERE tenant_id = ? AND financial_entry_id = ? FOR UPDATE',
            [$tenantId, $entryId],
        )->getResultArray();
    }

    public function hasRefundForPayment(int $tenantId, int $paymentId): bool
    {
        return $this->db->table('payments')
            ->where([
                'tenant_id' => $tenantId,
                'type' => 'refund',
                'notes' => 'Estorno do pagamento #' . $paymentId,
            ])
            ->countAllResults() > 0;
    }

    /** @param array<string, scalar|null> $data */
    public function updatePaymentAmount(int $tenantId, int $paymentId, array $data): bool
    {
        return $this->db->table('payments')
            ->where(['id' => $paymentId, 'tenant_id' => $tenantId])
            ->update($data);
    }

    /** @param array<string, scalar|null> $data */
    public function updateAllocationAmount(int $tenantId, int $allocationId, array $data): bool
    {
        return $this->db->table('payment_allocations')
            ->where(['id' => $allocationId, 'tenant_id' => $tenantId])
            ->update($data);
    }

    /** @param array<string, scalar|null> $data */
    public function updateFinancialEntryStatus(int $tenantId, int $entryId, array $data): bool
    {
        return $this->db->table('financial_entries')
            ->where(['id' => $entryId, 'tenant_id' => $tenantId])
            ->update($data);
    }

    /** @param array<string, scalar|null> $data */
    public function createAdjustment(array $data): bool
    {
        return $this->db->table('payment_adjustments')->insert($data);
    }
}
