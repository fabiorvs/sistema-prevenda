<?php

declare(strict_types=1);

use App\Modules\Finance\Services\PaymentAdjustmentLimitCalculator;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class PaymentAdjustmentLimitCalculatorTest extends CIUnitTestCase
{
    public function testLimitsReplacementToTheRemainingBalanceAfterOtherPayments(): void
    {
        $maximum = (new PaymentAdjustmentLimitCalculator())->maximumReplacementInCents(
            10000,
            7000,
            2000,
        );

        self::assertSame(5000, $maximum);
    }

    public function testRejectsAnInconsistentPaymentAllocation(): void
    {
        $this->expectException(\DomainException::class);

        (new PaymentAdjustmentLimitCalculator())->maximumReplacementInCents(10000, 1000, 2000);
    }
}
