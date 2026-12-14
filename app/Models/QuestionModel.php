<?php

namespace App\Models;

use CodeIgniter\Model;

class QuestionModel extends Model
{
    protected $table            = 'questions';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'category_id',
        'question_type',
        'sub_category',
        'difficulty',
        'question_text',
        'scoring_type',
        'correct_score',
        'wrong_score',
        'explanation',
        'is_active',
    ];

    public function getWithCategory(?int $categoryId = null, ?string $difficulty = null, int $limit = 200, ?string $questionType = null): array
    {
        $builder = $this->select('questions.id, questions.category_id, questions.question_type, questions.sub_category, questions.difficulty, questions.question_text, questions.scoring_type, questions.is_active, categories.code AS category_code, categories.name AS category_name')
            ->join('categories', 'categories.id = questions.category_id')
            ->orderBy('questions.id', 'DESC');

        if ($categoryId !== null && $categoryId > 0) {
            $builder->where('questions.category_id', $categoryId);
        }

        if ($difficulty !== null && $difficulty !== '') {
            $builder->where('questions.difficulty', $difficulty);
        }

        if ($questionType !== null && in_array($questionType, ['tryout', 'practice'], true)) {
            $builder->where('questions.question_type', $questionType);
        }

        return $builder->limit($limit)->findAll();
    }

    public function getSubCategoriesByCategory(): array
    {
        return $this->select('questions.category_id, categories.code AS category_code, categories.name AS category_name, questions.sub_category, COUNT(questions.id) AS total_questions')
            ->join('categories', 'categories.id = questions.category_id')
            ->where('questions.is_active', 1)
            ->where('questions.question_type', 'practice')
            ->groupBy('questions.category_id, categories.code, categories.name, questions.sub_category')
            ->orderBy('categories.sort_order', 'ASC')
            ->orderBy('questions.sub_category', 'ASC')
            ->findAll();
    }

    public function getForPractice(?int $categoryId = null, ?string $subCategory = null, int $limit = 10): array
    {
        $builder = $this->select('questions.*, categories.code AS category_code, categories.name AS category_name')
            ->join('categories', 'categories.id = questions.category_id')
            ->where('questions.is_active', 1)
            ->where('questions.question_type', 'practice');

        if ($categoryId !== null && $categoryId > 0) {
            $builder->where('questions.category_id', $categoryId);
        }

        if ($subCategory !== null && $subCategory !== '') {
            $builder->where('questions.sub_category', $subCategory);
        }

        return $builder->orderBy('RAND()', '', false)
            ->limit(max(1, min(50, $limit)))
            ->findAll();
    }
}
