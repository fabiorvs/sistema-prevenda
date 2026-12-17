<?php

declare(strict_types=1);

use App\Modules\Finance\Services\PreorderDownPaymentLimitCalculator;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class PreorderDownPaymentLimitCalculatorTest extends CIUnitTestCase
{
    public function testLimitsTheDownPaymentAfterRegisteredInstallments(): void
    {
        $maximum = (new PreorderDownPaymentLimitCalculator())->maximumInCents(11000, 2500);

        self::assertSame(8500, $maximum);
    }

    public function testDoesNotReturnANegativeLimit(): void
    {
        $maximum = (new PreorderDownPaymentLimitCalculator())->maximumInCents(11000, 12000);

        self::assertSame(0, $maximum);
    }
}
