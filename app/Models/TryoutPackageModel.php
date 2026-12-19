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
        'starts_at',
        'ends_at',
    ];

    /**
     * Status jadwal event Try Out: open | upcoming | ended
     *
     * @return array{status: string, starts_at: ?string, ends_at: ?string, seconds_until_start: int, seconds_until_end: int}
     */
    public function getScheduleState(array $package): array
    {
        $tz     = new \DateTimeZone('Asia/Jakarta');
        $nowTs  = (new \DateTimeImmutable('now', $tz))->getTimestamp();
        $starts = ! empty($package['starts_at']) ? (new \DateTimeImmutable((string) $package['starts_at'], $tz))->getTimestamp() : null;
        $ends   = ! empty($package['ends_at']) ? (new \DateTimeImmutable((string) $package['ends_at'], $tz))->getTimestamp() : null;

        if ($starts !== null && $nowTs < $starts) {
            return [
                'status'              => 'upcoming',
                'starts_at'           => (string) $package['starts_at'],
                'ends_at'             => $package['ends_at'] ?? null,
                'seconds_until_start' => $starts - $nowTs,
                'seconds_until_end'   => $ends !== null ? max(0, $ends - $nowTs) : 0,
            ];
        }

        if ($ends !== null && $nowTs > $ends) {
            return [
                'status'              => 'ended',
                'starts_at'           => $package['starts_at'] ?? null,
                'ends_at'             => (string) $package['ends_at'],
                'seconds_until_start' => 0,
                'seconds_until_end'   => 0,
            ];
        }

        return [
            'status'              => 'open',
            'starts_at'           => $package['starts_at'] ?? null,
            'ends_at'             => $package['ends_at'] ?? null,
            'seconds_until_start' => 0,
            'seconds_until_end'   => $ends !== null ? max(0, $ends - $nowTs) : 0,
        ];
    }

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
