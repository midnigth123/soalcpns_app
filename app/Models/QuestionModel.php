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

    public function getWithCategory(?int $categoryId = null, ?string $difficulty = null, int $limit = 200, ?string $questionType = null, bool $onlyActive = false): array
    {
        $builder = $this->applyCategoryFilterQuery($categoryId, $difficulty, $questionType, $onlyActive, null);

        if ($limit > 0) {
            $builder->limit($limit);
        }

        return $builder->findAll();
    }

    /**
     * Ambil daftar bank soal terpaginasi untuk panel admin beserta dukungan pencarian teks.
     */
    public function getPaginatedWithCategory(
        ?int $categoryId = null,
        ?string $difficulty = null,
        ?string $questionType = null,
        ?string $search = null,
        int $perPage = 50
    ): array {
        $this->applyCategoryFilterQuery($categoryId, $difficulty, $questionType, false, $search);

        return $this->paginate(max(1, min(200, $perPage)));
    }

    private function applyCategoryFilterQuery(
        ?int $categoryId,
        ?string $difficulty,
        ?string $questionType,
        bool $onlyActive,
        ?string $search
    ): self {
        $this->select('questions.id, questions.category_id, questions.question_type, questions.sub_category, questions.difficulty, questions.question_text, questions.scoring_type, questions.is_active, categories.code AS category_code, categories.name AS category_name')
            ->join('categories', 'categories.id = questions.category_id')
            ->orderBy('questions.id', 'DESC');

        if ($onlyActive) {
            $this->where('questions.is_active', 1);
        }

        if ($categoryId !== null && $categoryId > 0) {
            $this->where('questions.category_id', $categoryId);
        }

        if ($difficulty !== null && $difficulty !== '') {
            $this->where('questions.difficulty', $difficulty);
        }

        if ($questionType !== null && in_array($questionType, ['tryout', 'practice'], true)) {
            $this->where('questions.question_type', $questionType);
        }

        $trimmedSearch = trim((string) $search);
        if ($trimmedSearch !== '') {
            $this->groupStart()
                ->like('questions.question_text', $trimmedSearch)
                ->orLike('questions.sub_category', $trimmedSearch)
                ->groupEnd();
        }

        return $this;
    }

    public function getSubCategoriesByCategory(): array
    {
        return $this->select('questions.category_id, categories.code AS category_code, categories.name AS category_name, questions.sub_category, COUNT(questions.id) AS total_questions')
            ->join('categories', 'categories.id = questions.category_id')
            ->where('questions.is_active', 1)
            ->where('questions.question_type', 'practice')
            ->groupBy('questions.category_id, categories.code, categories.name, categories.sort_order, questions.sub_category')
            ->orderBy('categories.sort_order', 'ASC')
            ->orderBy('questions.sub_category', 'ASC')
            ->findAll();
    }

    public function getForPractice(?int $categoryId = null, ?string $subCategory = null, int $limit = 10): array
    {
        $safeLimit = max(1, min(50, $limit));
        $idBuilder = $this->db->table($this->table)
            ->select('questions.id')
            ->where('questions.is_active', 1)
            ->where('questions.question_type', 'practice');

        if ($categoryId !== null && $categoryId > 0) {
            $idBuilder->where('questions.category_id', $categoryId);
        }

        if ($subCategory !== null && $subCategory !== '') {
            $idBuilder->where('questions.sub_category', $subCategory);
        }

        $idRows = $idBuilder->get()->getResultArray();
        if ($idRows === []) {
            return [];
        }

        $ids = array_map(static fn (array $r): int => (int) $r['id'], $idRows);
        shuffle($ids);
        $selectedIds = array_slice($ids, 0, $safeLimit);

        $rows = $this->select('questions.*, categories.code AS category_code, categories.name AS category_name')
            ->join('categories', 'categories.id = questions.category_id')
            ->whereIn('questions.id', $selectedIds)
            ->findAll();

        $byId = [];
        foreach ($rows as $row) {
            $byId[(int) $row['id']] = $row;
        }

        $ordered = [];
        foreach ($selectedIds as $id) {
            if (isset($byId[$id])) {
                $ordered[] = $byId[$id];
            }
        }

        return $ordered;
    }
}
