<?php

namespace App\Models;

use CodeIgniter\Model;

class PaymentOrderModel extends Model
{
    protected $table            = 'payment_orders';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'user_id',
        'order_code',
        'amount',
        'plan_type',
        'plan_days',
        'voucher_code',
        'discount_amount',
        'referrer_user_id',
        'referral_commission',
        'payment_method',
        'gateway',
        'snap_token',
        'payment_url',
        'gateway_tx_id',
        'gateway_status',
        'payment_proof',
        'notes',
        'status',
        'verified_by',
        'verified_at',
    ];

    public function getLatestPendingByUser(int $userId): ?array
    {
        return $this->select('id, order_code, amount, plan_type, plan_days, voucher_code, discount_amount, payment_method, gateway, snap_token, payment_url, gateway_status, created_at')
            ->where('user_id', $userId)
            ->where('status', 'pending')
            ->orderBy('id', 'DESC')
            ->first();
    }

    public function getByUser(int $userId, int $limit = 50): array
    {
        $builder = $this->where('user_id', $userId)
            ->orderBy('id', 'DESC');

        if ($limit > 0) {
            $builder->limit($limit);
        }

        return $builder->findAll();
    }

    public function getAllWithUser(int $limit = 200): array
    {
        $builder = $this->select('payment_orders.*, users.name AS user_name, users.email AS user_email, users.is_premium')
            ->join('users', 'users.id = payment_orders.user_id')
            ->orderBy('payment_orders.id', 'DESC');

        if ($limit > 0) {
            $builder->limit($limit);
        }

        return $builder->findAll();
    }

    public function getPaginatedWithUser(?string $search = null, int $perPage = 50): array
    {
        $this->select('payment_orders.*, users.name AS user_name, users.email AS user_email, users.is_premium')
            ->join('users', 'users.id = payment_orders.user_id')
            ->orderBy('payment_orders.id', 'DESC');

        $trimmed = trim((string) $search);
        if ($trimmed !== '') {
            $this->groupStart()
                ->like('payment_orders.order_code', $trimmed)
                ->orLike('users.name', $trimmed)
                ->orLike('users.email', $trimmed)
                ->groupEnd();
        }

        return $this->paginate(max(1, min(200, $perPage)));
    }
}
