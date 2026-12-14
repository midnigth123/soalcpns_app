<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateExamAnswersTable extends Migration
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
            'exam_attempt_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
            ],
            'question_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
            ],
            'selected_option_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
                'null'       => true,
            ],
            'is_doubtful' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
            ],
            'score_earned' => [
                'type'       => 'INT',
                'constraint' => 11,
                'default'    => 0,
            ],
            'answered_at' => [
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
        $this->forge->addUniqueKey(['exam_attempt_id', 'question_id'], 'uq_exam_answers_attempt_question');
        $this->forge->addForeignKey('exam_attempt_id', 'exam_attempts', 'id', 'CASCADE', 'CASCADE', 'fk_exam_answers_attempt');
        $this->forge->addForeignKey('question_id', 'questions', 'id', 'RESTRICT', 'CASCADE', 'fk_exam_answers_question');
        $this->forge->addForeignKey('selected_option_id', 'question_options', 'id', 'SET NULL', 'CASCADE', 'fk_exam_answers_option');
        $this->forge->createTable('exam_answers', true, ['ENGINE' => 'InnoDB']);
    }

    public function down(): void
    {
        $this->forge->dropTable('exam_answers', true);
    }
}
