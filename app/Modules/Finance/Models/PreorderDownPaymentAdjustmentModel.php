<?php

declare(strict_types=1);

namespace App\Modules\Finance\Models;

use CodeIgniter\Model;

final class PreorderDownPaymentAdjustmentModel extends Model
{
    protected $table = 'preorder_down_payment_adjustments';
    protected $primaryKey = 'id';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'tenant_id',
        'preorder_id',
        'actor_user_id',
        'old_amount',
        'new_amount',
        'reason',
        'created_at',
    ];
}
