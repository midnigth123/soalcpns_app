<?php

namespace App\Models;

use CodeIgniter\Model;

class TryoutPackageQuestionModel extends Model
{
    protected $table            = 'tryout_package_questions';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useTimestamps    = false;
    protected $allowedFields    = [
        'tryout_package_id',
        'question_id',
        'question_order',
        'created_at',
    ];

    public function getPackageQuestions(int $packageId): array
    {
        return $this->select('tryout_package_questions.question_order, questions.*, categories.code AS category_code, categories.name AS category_name')
            ->join('questions', 'questions.id = tryout_package_questions.question_id')
            ->join('categories', 'categories.id = questions.category_id')
            ->where('tryout_package_questions.tryout_package_id', $packageId)
            ->where('questions.is_active', 1)
            ->orderBy('tryout_package_questions.question_order', 'ASC')
            ->findAll();
    }

    public function getPackageQuestionsForTaking(int $packageId): array
    {
        return $this->select('tryout_package_questions.question_order, questions.id, questions.category_id, questions.sub_category, questions.question_text, categories.code AS category_code')
            ->join('questions', 'questions.id = tryout_package_questions.question_id')
            ->join('categories', 'categories.id = questions.category_id')
            ->where('tryout_package_questions.tryout_package_id', $packageId)
            ->where('questions.is_active', 1)
            ->orderBy('tryout_package_questions.question_order', 'ASC')
            ->findAll();
    }
}
