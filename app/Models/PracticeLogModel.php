<?php

namespace App\Models;

use CodeIgniter\Model;

class PracticeLogModel extends Model
{
    protected $table            = 'practice_logs';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useTimestamps    = false;
    protected $allowedFields    = [
        'user_id',
        'question_id',
        'selected_option_id',
        'is_correct',
        'score_earned',
        'created_at',
    ];
}
