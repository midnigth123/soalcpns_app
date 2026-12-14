<?php

namespace App\Models;

use CodeIgniter\Model;

class QuestionOptionModel extends Model
{
    protected $table            = 'question_options';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'question_id',
        'option_label',
        'option_text',
        'score_weight',
        'is_correct',
    ];

    public function getByQuestionId(int $questionId): array
    {
        return $this->where('question_id', $questionId)
            ->orderBy('option_label', 'ASC')
            ->findAll();
    }

    public function getGroupedByQuestionIds(array $questionIds): array
    {
        if ($questionIds === []) {
            return [];
        }

        $rows = $this->whereIn('question_id', $questionIds)
            ->orderBy('option_label', 'ASC')
            ->findAll();

        $grouped = [];
        foreach ($rows as $row) {
            $grouped[(int) $row['question_id']][] = $row;
        }

        return $grouped;
    }

    public function getOptionsForTaking(array $questionIds): array
    {
        if ($questionIds === []) {
            return [];
        }

        $rows = $this->select('id, question_id, option_label, option_text')
            ->whereIn('question_id', $questionIds)
            ->orderBy('option_label', 'ASC')
            ->findAll();

        $grouped = [];
        foreach ($rows as $row) {
            $grouped[(int) $row['question_id']][] = $row;
        }

        return $grouped;
    }
}
