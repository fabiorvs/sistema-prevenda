<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class CreatePreorderDownPaymentAdjustments extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'tenant_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'preorder_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'actor_user_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'old_amount' => ['type' => 'DECIMAL', 'constraint' => '12,2'],
            'new_amount' => ['type' => 'DECIMAL', 'constraint' => '12,2'],
            'reason' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'created_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['tenant_id', 'preorder_id']);
        $this->forge->addKey(['actor_user_id', 'created_at']);
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('preorder_id', 'preorders', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('actor_user_id', 'users', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('preorder_down_payment_adjustments', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('preorder_down_payment_adjustments', true);
    }
}
