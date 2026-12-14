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

    public function getByUser(int $userId): array
    {
        return $this->where('user_id', $userId)
            ->orderBy('id', 'DESC')
            ->findAll();
    }

    public function getAllWithUser(): array
    {
        return $this->select('payment_orders.*, users.name AS user_name, users.email AS user_email, users.is_premium')
            ->join('users', 'users.id = payment_orders.user_id')
            ->orderBy('payment_orders.id', 'DESC')
            ->findAll();
    }
}
