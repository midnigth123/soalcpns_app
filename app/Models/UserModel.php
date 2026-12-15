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

    public function hasPremiumAccess(int $userId): bool
    {
        $user = $this->find($userId);
        if ($user === null) {
            return false;
        }

        if (($user['role'] ?? 'peserta') === 'admin') {
            return true;
        }

        if ((int) ($user['is_premium'] ?? 0) !== 1) {
            return false;
        }

        // Langganan Premium bersifat Lifetime (sekali bayar, aktif selamanya)
        return true;
    }
}
