<?php

namespace App\Models;

use CodeIgniter\Model;

class ExamAnswerModel extends Model
{
    protected $table            = 'exam_answers';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'exam_attempt_id',
        'question_id',
        'selected_option_id',
        'is_doubtful',
        'score_earned',
        'answered_at',
    ];

    public function getMapByAttempt(int $attemptId): array
    {
        $rows = $this->where('exam_attempt_id', $attemptId)->findAll();
        $map  = [];

        foreach ($rows as $row) {
            $map[(int) $row['question_id']] = $row;
        }

        return $map;
    }
}
