<?php

namespace App\Models;

use CodeIgniter\Model;

class MaterialModel extends Model
{
    protected $table            = 'materials';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'category_id',
        'title',
        'slug',
        'summary',
        'key_points',
        'content',
        'pdf_path',
        'estimated_minutes',
        'sort_order',
        'status',
    ];

    public function getPublishedWithCategory(?string $categorySlug = null): array
    {
        $builder = $this->select('materials.*, categories.code AS category_code, categories.name AS category_name, categories.slug AS category_slug')
            ->join('categories', 'categories.id = materials.category_id')
            ->where('materials.status', 'published')
            ->orderBy('categories.sort_order', 'ASC')
            ->orderBy('materials.sort_order', 'ASC');

        if ($categorySlug !== null && $categorySlug !== '') {
            $builder->where('categories.slug', $categorySlug);
        }

        return $builder->findAll();
    }

    /**
     * Hitung jumlah materi terbit per kategori tanpa memuat kolom HTML content.
     *
     * @return array<int, int> [category_id => total]
     */
    public function getPublishedCountsByCategory(): array
    {
        $rows = $this->db->table($this->table)
            ->select('category_id, COUNT(*) AS total')
            ->where('status', 'published')
            ->groupBy('category_id')
            ->get()
            ->getResultArray();

        $counts = [];
        foreach ($rows as $row) {
            $counts[(int) $row['category_id']] = (int) $row['total'];
        }

        return $counts;
    }

    public function getAllWithCategory(): array
    {
        return $this->select('materials.*, categories.code AS category_code, categories.name AS category_name')
            ->join('categories', 'categories.id = materials.category_id')
            ->orderBy('categories.sort_order', 'ASC')
            ->orderBy('materials.sort_order', 'ASC')
            ->findAll();
    }

    public function findPublishedBySlug(string $slug): ?array
    {
        return $this->select('materials.*, categories.code AS category_code, categories.name AS category_name, categories.slug AS category_slug')
            ->join('categories', 'categories.id = materials.category_id')
            ->where('materials.slug', $slug)
            ->where('materials.status', 'published')
            ->first();
    }
}
