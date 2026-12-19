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

    /**
     * Hitung jumlah materi terbit yang sudah diselesaikan per kategori.
     *
     * @return array<int, int> [category_id => completed_count]
     */
    public function getPublishedCompletedCountsByCategory(int $userId): array
    {
        $rows = $this->db->table($this->table . ' mp')
            ->select('m.category_id, COUNT(*) AS completed_count')
            ->join('materials m', 'm.id = mp.material_id')
            ->where('mp.user_id', $userId)
            ->where('mp.is_completed', 1)
            ->where('m.status', 'published')
            ->groupBy('m.category_id')
            ->get()
            ->getResultArray();

        $counts = [];
        foreach ($rows as $row) {
            $counts[(int) $row['category_id']] = (int) $row['completed_count'];
        }

        return $counts;
    }
}
