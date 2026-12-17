<?php

declare(strict_types=1);

namespace App\Modules\Finance\Repositories;

use CodeIgniter\Database\ConnectionInterface;

final class PreorderDownPaymentAdjustmentRepository
{
    public function __construct(private readonly ConnectionInterface $db)
    {
    }

    /** @return array<string, mixed>|null */
    public function preorderForTenant(int $tenantId, int $preorderId): ?array
    {
        return $this->db->table('preorders')
            ->where(['id' => $preorderId, 'tenant_id' => $tenantId])
            ->get()
            ->getRowArray();
    }

    /** @return array<string, mixed>|null */
    public function preorderForTenantForUpdate(int $tenantId, int $preorderId): ?array
    {
        return $this->db->query(
            'SELECT * FROM preorders WHERE id = ? AND tenant_id = ? FOR UPDATE',
            [$preorderId, $tenantId],
        )->getRowArray();
    }

    /** @return list<array<string, mixed>> */
    public function itemsForPreorderForUpdate(int $tenantId, int $preorderId): array
    {
        return $this->db->query(
            'SELECT quantity, unit_price FROM preorder_items WHERE tenant_id = ? AND preorder_id = ? FOR UPDATE',
            [$tenantId, $preorderId],
        )->getResultArray();
    }

    /** @return array<string, mixed>|null */
    public function entryForPreorderForUpdate(int $tenantId, int $preorderId): ?array
    {
        return $this->db->query(
            'SELECT * FROM financial_entries WHERE tenant_id = ? AND preorder_id = ? ORDER BY id LIMIT 1 FOR UPDATE',
            [$tenantId, $preorderId],
        )->getRowArray();
    }

    /** @return list<array<string, mixed>> */
    public function allocationsForEntryForUpdate(int $tenantId, int $entryId): array
    {
        return $this->db->query(
            'SELECT amount FROM payment_allocations WHERE tenant_id = ? AND financial_entry_id = ? FOR UPDATE',
            [$tenantId, $entryId],
        )->getResultArray();
    }

    /** @param array<string, scalar|null> $data */
    public function updatePreorder(int $tenantId, int $preorderId, array $data): bool
    {
        return $this->db->table('preorders')
            ->where(['id' => $preorderId, 'tenant_id' => $tenantId])
            ->update($data);
    }

    /** @param array<string, scalar|null> $data */
    public function updateEntry(int $tenantId, int $entryId, array $data): bool
    {
        return $this->db->table('financial_entries')
            ->where(['id' => $entryId, 'tenant_id' => $tenantId])
            ->update($data);
    }

    /** @param array<string, scalar|null> $data */
    public function createEntry(array $data): bool
    {
        return $this->db->table('financial_entries')->insert($data);
    }

    /** @param array<string, scalar|null> $data */
    public function createAdjustment(array $data): bool
    {
        return $this->db->table('preorder_down_payment_adjustments')->insert($data);
    }
}
