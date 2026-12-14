<?php

namespace App\Models;

use CodeIgniter\Model;

class MaterialProgressModel extends Model
{
    protected $table            = 'material_progress';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'user_id',
        'material_id',
        'is_completed',
        'completed_at',
    ];

    public function getCompletedMapForUser(int $userId): array
    {
        $rows = $this->where('user_id', $userId)
            ->where('is_completed', 1)
            ->findAll();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['material_id']] = true;
        }

        return $map;
    }
}
