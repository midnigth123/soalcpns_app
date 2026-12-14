<?php

namespace App\Models;

use CodeIgniter\Model;

class TryoutPackageModel extends Model
{
    protected $table            = 'tryout_packages';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'title',
        'slug',
        'description',
        'package_type',
        'category_id',
        'duration_minutes',
        'total_questions',
        'composition_rules',
        'is_active',
        'is_featured',
        'access_level',
        'price',
    ];

    public function getActivePackages(?string $packageType = null): array
    {
        $builder = $this->select('tryout_packages.*, categories.code AS category_code, categories.name AS category_name')
            ->join('categories', 'categories.id = tryout_packages.category_id', 'left')
            ->where('tryout_packages.is_active', 1);

        if ($packageType !== null && in_array($packageType, ['tryout_akbar', 'latihan_kategori'], true)) {
            $builder->where('tryout_packages.package_type', $packageType);
        }

        return $builder->orderBy('tryout_packages.id', 'ASC')
            ->findAll();
    }
}
