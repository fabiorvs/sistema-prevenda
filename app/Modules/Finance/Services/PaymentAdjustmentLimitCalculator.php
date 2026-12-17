<?php

declare(strict_types=1);

namespace App\Modules\Finance\Services;

use DomainException;

final class PaymentAdjustmentLimitCalculator
{
    public function maximumReplacementInCents(
        int $entryAmountInCents,
        int $allocatedAmountInCents,
        int $currentAllocationInCents,
    ): int {
        if ($currentAllocationInCents <= 0 || $allocatedAmountInCents < $currentAllocationInCents) {
            throw new DomainException('Os lançamentos financeiros deste pagamento estão inconsistentes.');
        }

        $otherAllocationsInCents = $allocatedAmountInCents - $currentAllocationInCents;

        return max(0, $entryAmountInCents - $otherAllocationsInCents);
    }
}
