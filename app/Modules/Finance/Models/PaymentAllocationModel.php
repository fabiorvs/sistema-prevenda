<?php

declare(strict_types=1);

namespace App\Modules\Finance\Models;

use CodeIgniter\Model;

final class PaymentAllocationModel extends Model
{
    protected $table = 'payment_allocations';
    protected $primaryKey = 'id';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'tenant_id',
        'payment_id',
        'financial_entry_id',
        'amount',
    ];
}
