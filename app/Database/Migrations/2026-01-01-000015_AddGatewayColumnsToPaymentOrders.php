<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddGatewayColumnsToPaymentOrders extends Migration
{
    public function up(): void
    {
        if (! $this->db->fieldExists('gateway', 'payment_orders')) {
            $this->forge->addColumn('payment_orders', [
                'gateway' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                    'default'    => 'manual',
                    'after'      => 'payment_method',
                ],
                'snap_token' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 120,
                    'null'       => true,
                    'after'      => 'gateway',
                ],
                'payment_url' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'after'      => 'snap_token',
                ],
                'gateway_tx_id' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'null'       => true,
                    'after'      => 'payment_url',
                ],
                'gateway_status' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 40,
                    'null'       => true,
                    'after'      => 'gateway_tx_id',
                ],
            ]);
        }
    }

    public function down(): void
    {
        foreach (['gateway_status', 'gateway_tx_id', 'payment_url', 'snap_token', 'gateway'] as $col) {
            if ($this->db->fieldExists($col, 'payment_orders')) {
                $this->forge->dropColumn('payment_orders', $col);
            }
        }
    }
}
