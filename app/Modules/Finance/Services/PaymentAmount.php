<?php

declare(strict_types=1);

namespace App\Modules\Finance\Services;

use DomainException;

final class PaymentAmount
{
    public function toCents(string $value): int
    {
        $normalized = str_replace(',', '.', trim($value));
        if (! preg_match('/^(0|[1-9][0-9]*)(?:\.([0-9]{1,2}))?$/', $normalized, $parts)) {
            throw new DomainException('Informe um valor monetário válido.');
        }

        $fraction = str_pad($parts[2] ?? '', 2, '0');

        return ((int) $parts[1] * 100) + (int) $fraction;
    }

    public function fromCents(int $amountInCents): string
    {
        return intdiv($amountInCents, 100) . '.' . str_pad((string) ($amountInCents % 100), 2, '0', STR_PAD_LEFT);
    }
}
