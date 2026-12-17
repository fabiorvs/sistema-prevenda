<?php

declare(strict_types=1);

use App\Modules\Finance\Services\PaymentAmount;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class PaymentAmountTest extends CIUnitTestCase
{
    public function testConvertsDecimalMoneyToCentsWithoutFloatingPointArithmetic(): void
    {
        $amounts = new PaymentAmount();

        self::assertSame(123456, $amounts->toCents('1234,56'));
        self::assertSame('1234.56', $amounts->fromCents(123456));
    }

    public function testRejectsInvalidMoneyInput(): void
    {
        $this->expectException(\DomainException::class);

        (new PaymentAmount())->toCents('12.345.67');
    }
}
