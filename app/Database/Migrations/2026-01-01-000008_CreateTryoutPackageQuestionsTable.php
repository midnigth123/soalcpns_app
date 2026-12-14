<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateTryoutPackageQuestionsTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'constraint'     => 20,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'tryout_package_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'question_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
            ],
            'question_order' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['tryout_package_id', 'question_id'], 'uq_pkg_question');
        $this->forge->addUniqueKey(['tryout_package_id', 'question_order'], 'uq_pkg_order');
        $this->forge->addForeignKey('tryout_package_id', 'tryout_packages', 'id', 'CASCADE', 'CASCADE', 'fk_pkg_questions_package');
        $this->forge->addForeignKey('question_id', 'questions', 'id', 'CASCADE', 'CASCADE', 'fk_pkg_questions_question');
        $this->forge->createTable('tryout_package_questions', true, ['ENGINE' => 'InnoDB']);
    }

    public function down(): void
    {
        $this->forge->dropTable('tryout_package_questions', true);
    }
}
