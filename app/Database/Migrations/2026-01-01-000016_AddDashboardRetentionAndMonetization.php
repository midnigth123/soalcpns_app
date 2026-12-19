<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddDashboardRetentionAndMonetization extends Migration
{
    public function up(): void
    {
        // 1. Bookmark soal sulit (untuk review di Bank Kesalahan & Bookmark)
        if (! $this->db->tableExists('question_bookmarks')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'BIGINT',
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'user_id' => [
                    'type'       => 'BIGINT',
                    'constraint' => 20,
                    'unsigned'   => true,
                ],
                'question_id' => [
                    'type'       => 'BIGINT',
                    'constraint' => 20,
                    'unsigned'   => true,
                ],
                'note' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['user_id', 'question_id'], 'uq_question_bookmarks_user_q');
            $this->forge->addKey(['user_id', 'created_at'], false, false, 'idx_question_bookmarks_user_created');
            $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE', 'fk_qbookmarks_user');
            $this->forge->addForeignKey('question_id', 'questions', 'id', 'CASCADE', 'CASCADE', 'fk_qbookmarks_question');
            $this->forge->createTable('question_bookmarks', true);
        }

        // 2. Kode voucher diskon untuk monetisasi Upgrade Premium
        if (! $this->db->tableExists('vouchers')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'code' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 40,
                ],
                'description' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 160,
                    'null'       => true,
                ],
                'discount_type' => [
                    'type'       => 'ENUM',
                    'constraint' => ['percent', 'fixed'],
                    'default'    => 'percent',
                ],
                'discount_value' => [
                    'type'     => 'INT',
                    'unsigned' => true,
                    'default'  => 0,
                ],
                'max_discount' => [
                    'type'     => 'INT',
                    'unsigned' => true,
                    'null'     => true,
                ],
                'max_uses' => [
                    'type'     => 'INT',
                    'unsigned' => true,
                    'null'     => true,
                ],
                'used_count' => [
                    'type'     => 'INT',
                    'unsigned' => true,
                    'default'  => 0,
                ],
                'valid_until' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'is_active' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 1,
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
            $this->forge->addUniqueKey('code', 'uq_vouchers_code');
            $this->forge->addKey(['is_active', 'valid_until'], false, false, 'idx_vouchers_active_valid');
            $this->forge->createTable('vouchers', true);
        }

        // 3. Kolom voucher pada payment_orders
        if (! $this->db->fieldExists('voucher_code', 'payment_orders')) {
            $this->forge->addColumn('payment_orders', [
                'voucher_code' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 40,
                    'null'       => true,
                    'after'      => 'amount',
                ],
                'discount_amount' => [
                    'type'     => 'INT',
                    'unsigned' => true,
                    'default'  => 0,
                    'after'    => 'voucher_code',
                ],
            ]);
        }

        // 4. Jadwal event serentak pada tryout_packages
        if (! $this->db->fieldExists('starts_at', 'tryout_packages')) {
            $this->forge->addColumn('tryout_packages', [
                'starts_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                    'after' => 'price',
                ],
                'ends_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                    'after' => 'starts_at',
                ],
            ]);
        }

        // 5. Index komposit exam_answers untuk mempercepat analitik sub-materi
        if ($this->db->DBDriver === 'MySQLi') {
            $idxCheck = $this->db->query("SHOW INDEX FROM `{$this->db->prefixTable('exam_answers')}` WHERE Key_name = 'idx_exam_answers_attempt_opt'")->getResultArray();
            if ($idxCheck === []) {
                $this->db->query("CREATE INDEX idx_exam_answers_attempt_opt ON `{$this->db->prefixTable('exam_answers')}` (exam_attempt_id, selected_option_id)");
            }
        }
    }

    public function down(): void
    {
        if ($this->db->DBDriver === 'MySQLi') {
            $idxCheck = $this->db->query("SHOW INDEX FROM `{$this->db->prefixTable('exam_answers')}` WHERE Key_name = 'idx_exam_answers_attempt_opt'")->getResultArray();
            if ($idxCheck !== []) {
                $this->db->query("DROP INDEX idx_exam_answers_attempt_opt ON `{$this->db->prefixTable('exam_answers')}`");
            }
        }

        if ($this->db->fieldExists('starts_at', 'tryout_packages')) {
            $this->forge->dropColumn('tryout_packages', ['starts_at', 'ends_at']);
        }

        if ($this->db->fieldExists('voucher_code', 'payment_orders')) {
            $this->forge->dropColumn('payment_orders', ['voucher_code', 'discount_amount']);
        }

        $this->forge->dropTable('vouchers', true);
        $this->forge->dropTable('question_bookmarks', true);
    }
}
