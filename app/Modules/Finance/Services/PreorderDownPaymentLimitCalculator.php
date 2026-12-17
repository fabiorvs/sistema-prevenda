<?php

declare(strict_types=1);

namespace App\Modules\Finance\Services;

final class PreorderDownPaymentLimitCalculator
{
    public function maximumInCents(int $preorderTotalInCents, int $allocatedAmountInCents): int
    {
        return max(0, $preorderTotalInCents - $allocatedAmountInCents);
    }
}
