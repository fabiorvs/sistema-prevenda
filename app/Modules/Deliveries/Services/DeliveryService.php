<?php

declare(strict_types=1);

namespace App\Modules\Deliveries\Services;

use App\Modules\Deliveries\DTOs\DeliveryReceiptData;
use App\Modules\Deliveries\Repositories\DeliveryRepository;
use CodeIgniter\Database\BaseConnection;

final class DeliveryService
{
    private readonly DeliveryRepository $deliveries;

    public function __construct(private readonly BaseConnection $db)
    {
        $this->deliveries = new DeliveryRepository($db);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findOrder(int $tenantId, int $preorderId): ?array
    {
        $order = $this->deliveries->findOrder($tenantId, $preorderId);

        if ($order === null) {
            return null;
        }

        $order['items'] = $this->deliveries->itemsForOrder($tenantId, $preorderId);
        $order['events'] = $this->deliveries->eventsForOrder($tenantId, $preorderId);

        return $order;
    }

    /**
     * @param array<int, int|string> $quantities
     * @param array{tracking_code?:string, expected_delivery_date?:string, actual_delivery_date?:string, notes?:string} $data
     */
    public function receiveItems(int $tenantId, int $preorderId, int $actorUserId, array $quantities, array $data): void
    {
        $order = $this->findOrder($tenantId, $preorderId);

        if ($order === null) {
            throw new \InvalidArgumentException('Pré-venda não encontrada.');
        }

        $receiptPlan = [];
        foreach ($order['items'] as $item) {
            $quantity = max(0, (int) ($quantities[(int) $item['id']] ?? 0));
            if ($quantity === 0) {
                continue;
            }

            $pending = (int) $item['quantity'] - (int) $item['received_quantity'];
            if ($quantity > $pending) {
                throw new \InvalidArgumentException('A quantidade recebida de ' . $item['product_name'] . ' excede o pendente.');
            }

            $receiptPlan[] = ['item' => $item, 'quantity' => $quantity];
        }

        if ($receiptPlan === []) {
            throw new \InvalidArgumentException('Informe ao menos uma quantidade recebida.');
        }

        $this->db->transStart();
        $now = gmdate('Y-m-d H:i:s');
        $receiptData = DeliveryReceiptData::fromInput($data, date('Y-m-d'));

        foreach ($receiptPlan as $receipt) {
            $item = $receipt['item'];
            $quantity = $receipt['quantity'];
            $newReceivedQuantity = (int) $item['received_quantity'] + $quantity;
            $itemStatus = $newReceivedQuantity === (int) $item['quantity']
                ? DeliveryStatus::RECEIVED
                : DeliveryStatus::PARTIALLY_RECEIVED;

            $this->deliveries->updateItem($tenantId, (int) $item['id'], [
                    'received_quantity' => $newReceivedQuantity,
                    'status' => $itemStatus,
                    'updated_at' => $now,
            ]);

            $this->recordEvent($tenantId, $preorderId, (int) $item['id'], (string) $item['status'], $itemStatus, $quantity, $receiptData->trackingCode, $receiptData->expectedDeliveryDate, $receiptData->actualDeliveryDate, $receiptData->notes, $actorUserId, $now);
        }

        $items = $this->deliveries->quantitiesForOrder($tenantId, $preorderId);
        $newStatus = DeliveryStatus::fromItems($items);
        $actualDate = $newStatus === DeliveryStatus::RECEIVED
            ? $receiptData->actualDeliveryDate
            : null;

        $this->deliveries->updateOrder($tenantId, $preorderId, [
                'status' => $newStatus,
                'tracking_code' => $receiptData->trackingCode,
                'expected_delivery_date' => $receiptData->expectedDeliveryDate,
                'actual_delivery_date' => $actualDate,
                'updated_at' => $now,
        ]);
        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            throw new \RuntimeException('Não foi possível registrar o recebimento.');
        }
    }

    private function recordEvent(
        int $tenantId,
        int $preorderId,
        ?int $itemId,
        ?string $oldStatus,
        string $newStatus,
        int $receivedQuantity,
        ?string $trackingCode,
        ?string $expectedDate,
        ?string $actualDate,
        ?string $notes,
        int $actorUserId,
        string $createdAt,
    ): void {
        $this->deliveries->createEvent([
            'tenant_id' => $tenantId,
            'preorder_id' => $preorderId,
            'preorder_item_id' => $itemId,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'received_quantity' => $receivedQuantity,
            'tracking_code' => $trackingCode,
            'expected_delivery_date' => $expectedDate,
            'actual_delivery_date' => $actualDate,
            'notes' => trim((string) $notes) ?: null,
            'actor_user_id' => $actorUserId,
            'created_at' => $createdAt,
        ]);
    }

}
