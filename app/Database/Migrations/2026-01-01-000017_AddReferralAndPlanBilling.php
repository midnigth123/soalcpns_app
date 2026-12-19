<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddReferralAndPlanBilling extends Migration
{
    public function up(): void
    {
        // 1. Kolom referral & persentase komisi pada tabel vouchers
        if ($this->db->tableExists('vouchers') && ! $this->db->fieldExists('referrer_user_id', 'vouchers')) {
            $this->forge->addColumn('vouchers', [
                'referrer_user_id' => [
                    'type'       => 'BIGINT',
                    'constraint' => 20,
                    'unsigned'   => true,
                    'null'       => true,
                    'after'      => 'code',
                ],
                'commission_percent' => [
                    'type'       => 'TINYINT',
                    'constraint' => 3,
                    'unsigned'   => true,
                    'default'    => 0,
                    'after'      => 'max_discount',
                ],
            ]);
        }

        // 2. Kolom jenis paket (lifetime vs 30d) & pencatatan komisi referral pada payment_orders
        if ($this->db->tableExists('payment_orders') && ! $this->db->fieldExists('plan_type', 'payment_orders')) {
            $this->forge->addColumn('payment_orders', [
                'plan_type' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'default'    => 'lifetime',
                    'after'      => 'amount',
                ],
                'plan_days' => [
                    'type'     => 'INT',
                    'unsigned' => true,
                    'null'     => true,
                    'after'    => 'plan_type',
                ],
                'referrer_user_id' => [
                    'type'       => 'BIGINT',
                    'constraint' => 20,
                    'unsigned'   => true,
                    'null'       => true,
                    'after'      => 'discount_amount',
                ],
                'referral_commission' => [
                    'type'     => 'INT',
                    'unsigned' => true,
                    'default'  => 0,
                    'after'    => 'referrer_user_id',
                ],
            ]);
        }
    }

    public function down(): void
    {
        if ($this->db->tableExists('payment_orders')) {
            foreach (['referral_commission', 'referrer_user_id', 'plan_days', 'plan_type'] as $col) {
                if ($this->db->fieldExists($col, 'payment_orders')) {
                    $this->forge->dropColumn('payment_orders', $col);
                }
            }
        }

        if ($this->db->tableExists('vouchers')) {
            foreach (['commission_percent', 'referrer_user_id'] as $col) {
                if ($this->db->fieldExists($col, 'vouchers')) {
                    $this->forge->dropColumn('vouchers', $col);
                }
            }
        }
    }
}
