<?php

namespace App\Models;

use CodeIgniter\Model;

class CategoryModel extends Model
{
    protected $table            = 'categories';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'code',
        'name',
        'slug',
        'description',
        'scoring_type',
        'passing_grade',
        'sort_order',
    ];

    public function getAllOrdered(): array
    {
        $cached = cache('categories_ordered');
        if (is_array($cached)) {
            return $cached;
        }

        $rows = $this->orderBy('sort_order', 'ASC')->findAll();
        cache()->save('categories_ordered', $rows, 300);

        return $rows;
    }
}
