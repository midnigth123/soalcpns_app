<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateQuestionOptionsTable extends Migration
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
            'question_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
            ],
            'option_label' => [
                'type'       => 'CHAR',
                'constraint' => 1,
            ],
            'option_text' => [
                'type' => 'TEXT',
            ],
            'score_weight' => [
                'type'       => 'INT',
                'constraint' => 11,
                'default'    => 0,
            ],
            'is_correct' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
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
        $this->forge->addUniqueKey(['question_id', 'option_label'], 'uq_question_options_label');
        $this->forge->addForeignKey('question_id', 'questions', 'id', 'CASCADE', 'CASCADE', 'fk_question_options_question');
        $this->forge->createTable('question_options', true, ['ENGINE' => 'InnoDB']);
    }

    public function down(): void
    {
        $this->forge->dropTable('question_options', true);
    }
}
