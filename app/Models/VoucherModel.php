<?php

namespace App\Models;

use CodeIgniter\I18n\Time;
use CodeIgniter\Model;

class VoucherModel extends Model
{
    protected $table         = 'vouchers';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'code',
        'referrer_user_id',
        'description',
        'discount_type',
        'discount_value',
        'max_discount',
        'commission_percent',
        'max_uses',
        'used_count',
        'valid_until',
        'is_active',
    ];

    public function findByCode(string $code): ?array
    {
        $normalized = strtoupper(trim($code));
        if ($normalized === '') {
            return null;
        }

        return $this->where('code', $normalized)->first();
    }

    /**
     * Validasi voucher & hitung diskon terhadap harga dasar (minimal total akhir Rp1.000 agar valid di gateway).
     *
     * @return array{valid: bool, message: string, discount_amount: int, final_price: int, voucher: ?array}
     */
    public function evaluateForPrice(?array $voucher, int $basePrice, ?int $userId = null): array
    {
        if ($voucher === null) {
            return [
                'valid'           => false,
                'message'         => 'Kode voucher tidak ditemukan.',
                'discount_amount' => 0,
                'final_price'     => $basePrice,
                'voucher'         => null,
            ];
        }

        if ($userId !== null && ! empty($voucher['referrer_user_id']) && (int) $voucher['referrer_user_id'] === $userId) {
            return [
                'valid'           => false,
                'message'         => 'Kode referral pribadi tidak dapat dipakai untuk akun Anda sendiri.',
                'discount_amount' => 0,
                'final_price'     => $basePrice,
                'voucher'         => null,
            ];
        }

        if ((int) ($voucher['is_active'] ?? 0) !== 1) {
            return [
                'valid'           => false,
                'message'         => 'Kode voucher sudah dinonaktifkan.',
                'discount_amount' => 0,
                'final_price'     => $basePrice,
                'voucher'         => null,
            ];
        }

        if (! empty($voucher['valid_until'])) {
            $now   = Time::now('Asia/Jakarta')->getTimestamp();
            $until = Time::parse((string) $voucher['valid_until'], 'Asia/Jakarta')->getTimestamp();
            if ($now > $until) {
                return [
                    'valid'           => false,
                    'message'         => 'Masa berlaku kode voucher telah berakhir.',
                    'discount_amount' => 0,
                    'final_price'     => $basePrice,
                    'voucher'         => null,
                ];
            }
        }

        $maxUses   = isset($voucher['max_uses']) && $voucher['max_uses'] !== null ? (int) $voucher['max_uses'] : null;
        $usedCount = (int) ($voucher['used_count'] ?? 0);
        if ($maxUses !== null && $usedCount >= $maxUses) {
            return [
                'valid'           => false,
                'message'         => 'Kuota penggunaan kode voucher sudah habis.',
                'discount_amount' => 0,
                'final_price'     => $basePrice,
                'voucher'         => null,
            ];
        }

        $type  = (string) ($voucher['discount_type'] ?? 'percent');
        $value = max(0, (int) ($voucher['discount_value'] ?? 0));

        if ($type === 'percent') {
            $rawDiscount = (int) floor(($basePrice * min(100, $value)) / 100);
            $maxCap      = $voucher['max_discount'] !== null ? (int) $voucher['max_discount'] : 0;
            if ($maxCap > 0) {
                $rawDiscount = min($rawDiscount, $maxCap);
            }
        } else {
            $rawDiscount = $value;
        }

        $maxAllowedDiscount = max(0, $basePrice - 1000);
        $discount           = min($rawDiscount, $maxAllowedDiscount);
        $finalPrice         = max(1000, $basePrice - $discount);

        return [
            'valid'           => $discount > 0,
            'message'         => $discount > 0 ? 'Voucher berhasil diterapkan.' : 'Voucher tidak memberikan potongan harga.',
            'discount_amount' => $discount,
            'final_price'     => $finalPrice,
            'voucher'         => $voucher,
        ];
    }

    public function incrementUsageByCode(string $code): void
    {
        $normalized = strtoupper(trim($code));
        if ($normalized === '') {
            return;
        }

        $this->db->query(
            'UPDATE `' . $this->db->prefixTable($this->table) . '` SET used_count = used_count + 1 WHERE code = ? AND (max_uses IS NULL OR used_count < max_uses)',
            [$normalized]
        );
    }

    public function getOrCreateReferralForUser(int $userId, string $userName = ''): ?array
    {
        if ($userId <= 0) {
            return null;
        }

        $existing = $this->where('referrer_user_id', $userId)->orderBy('id', 'ASC')->first();
        if ($existing !== null) {
            return $existing;
        }

        $cleanName = preg_replace('/[^A-Z0-9]/', '', strtoupper($userName));
        $prefix    = substr($cleanName !== '' ? $cleanName : 'NIP', 0, 5);
        $code      = 'REF-' . $prefix . $userId;
        if ($this->findByCode($code) !== null) {
            $code = 'REF-' . $userId . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        }

        $id = $this->insert([
            'code'               => $code,
            'referrer_user_id'   => $userId,
            'description'        => 'Referral ' . ($userName !== '' ? $userName : 'Peserta #' . $userId),
            'discount_type'      => 'percent',
            'discount_value'     => 10,
            'max_discount'       => 10000,
            'commission_percent' => 10,
            'max_uses'           => null,
            'used_count'         => 0,
            'is_active'          => 1,
        ], true);

        return $id ? $this->find((int) $id) : null;
    }

    /**
     * @return array{total_referred: int, total_commission: int}
     */
    public function getReferralStatsForUser(int $userId): array
    {
        if ($userId <= 0 || ! $this->db->fieldExists('referrer_user_id', 'payment_orders')) {
            return ['total_referred' => 0, 'total_commission' => 0];
        }

        $row = $this->db->table('payment_orders')
            ->select('COUNT(*) AS total_referred, COALESCE(SUM(referral_commission), 0) AS total_commission')
            ->where('referrer_user_id', $userId)
            ->where('status', 'approved')
            ->get()
            ->getRowArray();

        return [
            'total_referred'   => (int) ($row['total_referred'] ?? 0),
            'total_commission' => (int) ($row['total_commission'] ?? 0),
        ];
    }
}
