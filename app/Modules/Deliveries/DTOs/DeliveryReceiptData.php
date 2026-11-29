<?php

declare(strict_types=1);

namespace App\Modules\Deliveries\DTOs;

final readonly class DeliveryReceiptData
{
    public function __construct(
        public ?string $trackingCode,
        public ?string $expectedDeliveryDate,
        public string $actualDeliveryDate,
        public ?string $notes,
    ) {
    }

    /**
     * @param array{tracking_code?: string, expected_delivery_date?: string, actual_delivery_date?: string, notes?: string} $data
     */
    public static function fromInput(array $data, string $defaultActualDeliveryDate): self
    {
        return new self(
            self::nullableText($data['tracking_code'] ?? null),
            self::nullableText($data['expected_delivery_date'] ?? null),
            self::nullableText($data['actual_delivery_date'] ?? null) ?? $defaultActualDeliveryDate,
            self::nullableText($data['notes'] ?? null),
        );
    }

    private static function nullableText(?string $value): ?string
    {
        return trim((string) $value) ?: null;
    }
}
