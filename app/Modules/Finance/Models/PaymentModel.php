<?php

declare(strict_types=1);

namespace App\Modules\Finance\Models;

use CodeIgniter\Model;

final class PaymentModel extends Model
{
    protected $table = 'payments';
    protected $primaryKey = 'id';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'tenant_id',
        'preorder_id',
        'amount',
        'type',
        'category',
        'method',
        'status',
        'paid_at',
        'proof_path',
        'idempotency_key',
        'notes',
    ];
}
