<?php

namespace App\Models;

use CodeIgniter\Model;

class ExamAttemptModel extends Model
{
    protected $table            = 'exam_attempts';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'user_id',
        'tryout_package_id',
        'started_at',
        'ends_at',
        'submitted_at',
        'status',
        'twk_score',
        'tiu_score',
        'tkp_score',
        'total_score',
        'is_passed',
        'passing_snapshot',
    ];

    public function getActiveAttempt(int $userId, int $packageId): ?array
    {
        return $this->where('user_id', $userId)
            ->where('tryout_package_id', $packageId)
            ->where('status', 'in_progress')
            ->orderBy('id', 'DESC')
            ->first();
    }

    public function getHistoryByUser(int $userId, int $limit = 100, ?string $packageType = null, bool $lightweight = false): array
    {
        $cols = $lightweight
            ? 'exam_attempts.id, exam_attempts.tryout_package_id, exam_attempts.started_at, exam_attempts.ends_at, exam_attempts.submitted_at, exam_attempts.status, exam_attempts.twk_score, exam_attempts.tiu_score, exam_attempts.tkp_score, exam_attempts.total_score, exam_attempts.is_passed, tryout_packages.title AS package_title, tryout_packages.package_type, tryout_packages.duration_minutes'
            : 'exam_attempts.*, tryout_packages.title AS package_title, tryout_packages.package_type, tryout_packages.duration_minutes';

        $builder = $this->select($cols)
            ->join('tryout_packages', 'tryout_packages.id = exam_attempts.tryout_package_id')
            ->where('exam_attempts.user_id', $userId)
            ->orderBy('exam_attempts.id', 'DESC');

        if ($packageType !== null && in_array($packageType, ['tryout_akbar', 'latihan_kategori'], true)) {
            $builder->where('tryout_packages.package_type', $packageType);
        }

        if ($limit > 0) {
            $builder->limit($limit);
        }

        return $builder->findAll();
    }

    public function getActiveInProgressByUser(int $userId): array
    {
        return $this->select('exam_attempts.id, exam_attempts.tryout_package_id, exam_attempts.started_at, exam_attempts.ends_at, exam_attempts.status, tryout_packages.title AS package_title, tryout_packages.package_type, tryout_packages.duration_minutes')
            ->join('tryout_packages', 'tryout_packages.id = exam_attempts.tryout_package_id')
            ->where('exam_attempts.user_id', $userId)
            ->where('exam_attempts.status', 'in_progress')
            ->orderBy('exam_attempts.id', 'DESC')
            ->findAll();
    }

    public function getAllWithUserAndPackage(int $limit = 150): array
    {
        return $this->select('exam_attempts.id, exam_attempts.user_id, exam_attempts.tryout_package_id, exam_attempts.started_at, exam_attempts.status, exam_attempts.twk_score, exam_attempts.tiu_score, exam_attempts.tkp_score, exam_attempts.total_score, exam_attempts.is_passed, users.name AS user_name, users.email AS user_email, tryout_packages.title AS package_title, tryout_packages.package_type')
            ->join('users', 'users.id = exam_attempts.user_id')
            ->join('tryout_packages', 'tryout_packages.id = exam_attempts.tryout_package_id')
            ->orderBy('exam_attempts.id', 'DESC')
            ->limit($limit)
            ->findAll();
    }

    public function getPaginatedWithUserAndPackage(?string $search = null, int $perPage = 50): array
    {
        $this->select('exam_attempts.id, exam_attempts.user_id, exam_attempts.tryout_package_id, exam_attempts.started_at, exam_attempts.status, exam_attempts.twk_score, exam_attempts.tiu_score, exam_attempts.tkp_score, exam_attempts.total_score, exam_attempts.is_passed, users.name AS user_name, users.email AS user_email, tryout_packages.title AS package_title, tryout_packages.package_type')
            ->join('users', 'users.id = exam_attempts.user_id')
            ->join('tryout_packages', 'tryout_packages.id = exam_attempts.tryout_package_id')
            ->orderBy('exam_attempts.id', 'DESC');

        $trimmed = trim((string) $search);
        if ($trimmed !== '') {
            $this->groupStart()
                ->like('users.name', $trimmed)
                ->orLike('users.email', $trimmed)
                ->orLike('tryout_packages.title', $trimmed)
                ->groupEnd();
        }

        return $this->paginate(max(1, min(200, $perPage)));
    }
}
