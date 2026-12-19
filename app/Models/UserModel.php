<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table            = 'users';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'name',
        'email',
        'password_hash',
        'role',
        'target_instansi',
        'is_premium',
        'premium_until',
        'is_active',
    ];

    public function findActiveByEmail(string $email): ?array
    {
        return $this->where('email', $email)
            ->where('is_active', 1)
            ->first();
    }

    public function findPublicProfileById(int $userId): ?array
    {
        return $this->select('id, name, email, role, target_instansi, is_premium, premium_until, is_active, created_at')
            ->find($userId);
    }

    public function isUserPremium(?array $user): bool
    {
        if ($user === null) {
            return false;
        }

        if (($user['role'] ?? 'peserta') === 'admin') {
            return true;
        }

        return (int) ($user['is_premium'] ?? 0) === 1;
    }

    public function hasPremiumAccess(int $userId): bool
    {
        return $this->isUserPremium($this->select('id, role, is_premium')->find($userId));
    }
}
