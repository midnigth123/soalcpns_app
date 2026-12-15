<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddQuestionPoolType extends Migration
{
    public function up(): void
    {
        if (! $this->db->fieldExists('question_type', 'questions')) {
            $this->forge->addColumn('questions', [
                'question_type' => [
                    'type'       => 'ENUM',
                    'constraint' => ['tryout', 'practice'],
                    'default'    => 'practice',
                    'null'       => false,
                    'after'      => 'category_id',
                ],
            ]);

            $table = $this->db->prefixTable('questions');
            $this->db->query("CREATE INDEX idx_questions_type_active ON {$table} (question_type, is_active)");
        }
    }

    public function down(): void
    {
        if ($this->db->fieldExists('question_type', 'questions')) {
            $table = $this->db->prefixTable('questions');
            $this->db->query("DROP INDEX idx_questions_type_active ON {$table}");
            $this->forge->dropColumn('questions', 'question_type');
        }
    }
}
