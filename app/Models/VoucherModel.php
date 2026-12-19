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
        'description',
        'discount_type',
        'discount_value',
        'max_discount',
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
    public function evaluateForPrice(?array $voucher, int $basePrice): array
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

        $maxUses   = $voucher['max_uses'] !== null ? (int) $voucher['max_uses'] : null;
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
}
