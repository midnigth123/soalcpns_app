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

        if ((int) ($user['is_premium'] ?? 0) !== 1) {
            return false;
        }

        if (! empty($user['premium_until'])) {
            $untilTs = strtotime((string) $user['premium_until']);
            if ($untilTs !== false && $untilTs < time()) {
                return false;
            }
        }

        return true;
    }

    public function hasPremiumAccess(int $userId): bool
    {
        return $this->isUserPremium($this->select('id, role, is_premium, premium_until')->find($userId));
    }

    public function computeExtendedPremiumUntil(?array $user, ?int $planDays): ?string
    {
        if ($planDays === null || $planDays <= 0) {
            return null;
        }

        $tz    = new \DateTimeZone('Asia/Jakarta');
        $nowTs = (new \DateTimeImmutable('now', $tz))->getTimestamp();
        $base  = $nowTs;

        if (! empty($user['premium_until'])) {
            $currTs = strtotime((string) $user['premium_until']);
            if ($currTs !== false && $currTs > $nowTs) {
                $base = $currTs;
            }
        }

        return (new \DateTimeImmutable('@' . ($base + ($planDays * 86400))))
            ->setTimezone($tz)
            ->format('Y-m-d H:i:s');
    }
}
