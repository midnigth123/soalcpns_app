<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPremiumAccessAndOrders extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('users', [
            'is_premium' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
                'after'      => 'target_instansi',
            ],
            'premium_until' => [
                'type'  => 'DATETIME',
                'null'  => true,
                'after' => 'is_premium',
            ],
        ]);

        $this->forge->addColumn('tryout_packages', [
            'price' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'default'    => 0,
                'after'      => 'access_level',
            ],
        ]);

        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'constraint'     => 20,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'user_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
            ],
            'order_code' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
            ],
            'amount' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'default'    => 49000,
            ],
            'payment_method' => [
                'type'       => 'VARCHAR',
                'constraint' => 80,
                'default'    => 'Transfer Bank / QRIS',
            ],
            'payment_proof' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'notes' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['pending', 'approved', 'rejected'],
                'default'    => 'pending',
            ],
            'verified_by' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
                'null'       => true,
            ],
            'verified_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('order_code', 'uq_payment_orders_code');
        $this->forge->addKey(['user_id', 'status'], false, false, 'idx_payment_orders_user_status');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE', 'fk_payment_orders_user');
        $this->forge->addForeignKey('verified_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_payment_orders_verifier');
        $this->forge->createTable('payment_orders', true, ['ENGINE' => 'InnoDB']);

        // Kunci seluruh paket Try Out Akbar SKD sebagai Premium, sisakan latihan TIU sebagai Free
        $this->db->table('tryout_packages')
            ->where('package_type', 'tryout_akbar')
            ->update([
                'access_level' => 'premium',
                'price'        => 49000,
            ]);
    }

    public function down(): void
    {
        $this->forge->dropTable('payment_orders', true);
        $this->forge->dropColumn('tryout_packages', ['price']);
        $this->forge->dropColumn('users', ['is_premium', 'premium_until']);
    }
}
