<?php

declare(strict_types=1);

namespace App\Modules\Finance\Models;

use CodeIgniter\Model;

final class PaymentAdjustmentModel extends Model
{
    protected $table = 'payment_adjustments';
    protected $primaryKey = 'id';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'tenant_id',
        'payment_id',
        'actor_user_id',
        'old_amount',
        'new_amount',
        'reason',
        'created_at',
    ];
}
