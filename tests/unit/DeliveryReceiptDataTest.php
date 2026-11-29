<?php

declare(strict_types=1);

use App\Modules\Deliveries\DTOs\DeliveryReceiptData;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class DeliveryReceiptDataTest extends CIUnitTestCase
{
    public function testMissingOptionalLogisticsFieldsAreNormalized(): void
    {
        $receipt = DeliveryReceiptData::fromInput([
            'actual_delivery_date' => '2026-11-29',
            'notes' => 'Chegada completa marcada na pré-venda.',
        ], '2026-11-30');

        self::assertNull($receipt->trackingCode);
        self::assertNull($receipt->expectedDeliveryDate);
        self::assertSame('2026-11-29', $receipt->actualDeliveryDate);
        self::assertSame('Chegada completa marcada na pré-venda.', $receipt->notes);
    }

    public function testMissingActualDeliveryDateUsesTheProvidedDefault(): void
    {
        $receipt = DeliveryReceiptData::fromInput([], '2026-11-29');

        self::assertSame('2026-11-29', $receipt->actualDeliveryDate);
    }
}
