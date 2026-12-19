<?php

namespace App\Services;

use App\Models\PaymentOrderModel;
use App\Models\UserModel;
use App\Models\VoucherModel;
use CodeIgniter\I18n\Time;
use Config\Database;
use RuntimeException;

class MidtransService
{
    public function getSnapJsUrl(bool $isProduction): string
    {
        return $isProduction
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';
    }

    /**
     * Buat transaksi Midtrans Snap (mendukung QRIS, ShopeePay, GoPay, DANA, OVO, Virtual Account).
     *
     * @return array{token: string, redirect_url: string}
     */
    public function createSnapTransaction(array $order, array $user, array $settings): array
    {
        $serverKey = trim((string) ($settings['midtrans_server_key'] ?? ''));
        if ($serverKey === '') {
            throw new RuntimeException('Midtrans Server Key belum dikonfigurasi oleh Administrator.');
        }

        $isProd   = ! empty($settings['midtrans_is_production']);
        $endpoint = $isProd
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';

        $planDays  = ! empty($order['plan_days']) ? (int) $order['plan_days'] : null;
        $itemLabel = ($order['plan_type'] ?? 'lifetime') === '30d' && $planDays !== null
            ? "Akses Premium CAT CPNS ({$planDays} Hari)"
            : 'Akses Premium CAT CPNS All-Access (Lifetime)';

        $payload = [
            'transaction_details' => [
                'order_id'     => $order['order_code'],
                'gross_amount' => (int) $order['amount'],
            ],
            'item_details' => [
                [
                    'id'       => ($order['plan_type'] ?? 'lifetime') === '30d' ? 'CPNS-PREMIUM-30D' : 'CPNS-PREMIUM-LIFETIME',
                    'price'    => (int) $order['amount'],
                    'quantity' => 1,
                    'name'     => $itemLabel,
                ],
            ],
            'customer_details' => [
                'first_name' => mb_substr((string) ($user['name'] ?? 'Peserta'), 0, 50),
                'email'      => (string) ($user['email'] ?? ''),
            ],
            'callbacks' => [
                'finish' => site_url('upgrade?order=' . urlencode((string) $order['order_code'])),
            ],
        ];

        $data = $this->requestJson('POST', $endpoint, $serverKey, $payload);

        if (empty($data['token']) || empty($data['redirect_url'])) {
            throw new RuntimeException('Respons Midtrans Snap tidak memuat token pembayaran.');
        }

        return [
            'token'        => (string) $data['token'],
            'redirect_url' => (string) $data['redirect_url'],
        ];
    }

    /**
     * Ambil status transaksi langsung dari Midtrans Core API server-to-server.
     */
    public function fetchTransactionStatus(string $orderCode, array $settings): array
    {
        $serverKey = trim((string) ($settings['midtrans_server_key'] ?? ''));
        if ($serverKey === '') {
            throw new RuntimeException('Midtrans Server Key belum dikonfigurasi.');
        }

        $isProd   = ! empty($settings['midtrans_is_production']);
        $endpoint = ($isProd ? 'https://api.midtrans.com/v2/' : 'https://api.sandbox.midtrans.com/v2/')
            . rawurlencode($orderCode) . '/status';

        return $this->requestJson('GET', $endpoint, $serverKey);
    }

    /**
     * Validasi signature SHA-512 webhook Midtrans.
     */
    public function verifyWebhookSignature(array $payload, string $serverKey): bool
    {
        if (! is_scalar($payload['order_id'] ?? null)
            || ! is_scalar($payload['status_code'] ?? null)
            || ! is_scalar($payload['gross_amount'] ?? null)
            || ! is_string($payload['signature_key'] ?? null)) {
            return false;
        }

        $orderId     = (string) $payload['order_id'];
        $statusCode  = (string) $payload['status_code'];
        $grossAmount = (string) $payload['gross_amount'];
        $signature   = $payload['signature_key'];

        if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $signature === '' || $serverKey === '') {
            return false;
        }

        $expected = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        return hash_equals($expected, $signature);
    }

    /**
     * Sinkronkan status order & aktivasi Premium berdasarkan payload resmi Midtrans (aman dari race condition & overflow).
     */
    public function syncOrderWithGatewayPayload(array $order, array $tx): string
    {
        $txOrderId = trim((string) ($tx['order_id'] ?? ''));
        if ($txOrderId !== '' && $txOrderId !== (string) ($order['order_code'] ?? '')) {
            throw new RuntimeException('Order ID pada payload tidak cocok dengan tagihan.');
        }

        $reportedAmount = (int) round((float) ($tx['gross_amount'] ?? 0));
        if ($reportedAmount <= 0 || $reportedAmount !== (int) $order['amount']) {
            throw new RuntimeException('Nominal pembayaran dari gateway tidak sesuai dengan tagihan order.');
        }

        $txStatus    = strtolower((string) ($tx['transaction_status'] ?? 'pending'));
        $fraudStatus = strtolower((string) ($tx['fraud_status'] ?? 'accept'));
        $rawType     = is_string($tx['payment_type'] ?? null) ? trim($tx['payment_type']) : '';
        $txId        = is_scalar($tx['transaction_id'] ?? null) ? trim((string) $tx['transaction_id']) : '';

        if ($rawType !== '') {
            $paymentType   = strtoupper(str_replace('_', ' ', $rawType));
            $paymentMethod = mb_substr('Midtrans (' . $paymentType . ')', 0, 80);
        } else {
            $paymentMethod = mb_substr((string) ($order['payment_method'] ?? 'Midtrans'), 0, 80);
        }

        $isRefunded = in_array($txStatus, ['refund', 'partial_refund', 'chargeback', 'partial_chargeback'], true);
        if ($txStatus === 'settlement' || ($txStatus === 'capture' && $fraudStatus === 'accept')) {
            $targetStatus = 'approved';
        } elseif ($isRefunded || in_array($txStatus, ['deny', 'cancel', 'expire', 'failure'], true)
            || ($txStatus === 'capture' && $fraudStatus === 'deny')) {
            $targetStatus = 'rejected';
        } else {
            $targetStatus = 'pending';
        }

        $db         = Database::connect();
        $orderModel = new PaymentOrderModel();
        $userModel  = new UserModel();
        $now        = Time::now('Asia/Jakarta')->toDateTimeString();

        $db->transStart();

        $lockedOrder = $order;
        if ($db->DBDriver === 'MySQLi') {
            $row = $db->query(
                'SELECT * FROM ' . $db->prefixTable('payment_orders') . ' WHERE id = ? FOR UPDATE',
                [(int) $order['id']]
            )->getRowArray();
            if (is_array($row)) {
                $lockedOrder = $row;
            }
        }

        $currentStatus = (string) ($lockedOrder['status'] ?? 'pending');
        $finalStatus   = $currentStatus;

        $updateData = [
            'gateway_status' => mb_substr($txStatus, 0, 40),
            'gateway_tx_id'  => $txId !== '' ? mb_substr($txId, 0, 100) : ($lockedOrder['gateway_tx_id'] ?? null),
            'payment_method' => $paymentMethod,
        ];

        if ($currentStatus === 'pending') {
            if ($targetStatus === 'approved') {
                $updateData['status']      = 'approved';
                $updateData['verified_at'] = $lockedOrder['verified_at'] ?? $now;
                $orderModel->update((int) $lockedOrder['id'], $updateData);
                $targetUser   = $userModel->find((int) $lockedOrder['user_id']);
                $planDays     = (($lockedOrder['plan_type'] ?? 'lifetime') === '30d')
                    ? max(1, (int) ($lockedOrder['plan_days'] ?? 30))
                    : null;
                $premiumUntil = $userModel->computeExtendedPremiumUntil($targetUser, $planDays);
                $userModel->update((int) $lockedOrder['user_id'], [
                    'is_premium'    => 1,
                    'premium_until' => $premiumUntil,
                ]);
                if (! empty($lockedOrder['voucher_code'])) {
                    (new VoucherModel())->incrementUsageByCode((string) $lockedOrder['voucher_code']);
                }
                AnalyticsService::invalidateUserCache((int) $lockedOrder['user_id']);
                $finalStatus = 'approved';
            } elseif ($targetStatus === 'rejected') {
                $updateData['status'] = 'rejected';
                $orderModel->update((int) $lockedOrder['id'], $updateData);
                $finalStatus = 'rejected';
            } else {
                $orderModel->update((int) $lockedOrder['id'], $updateData);
            }
        } elseif ($currentStatus === 'approved' && $isRefunded) {
            $updateData['status'] = 'rejected';
            $orderModel->update((int) $lockedOrder['id'], $updateData);
            $otherApproved = $orderModel->where('user_id', (int) $lockedOrder['user_id'])
                ->where('status', 'approved')
                ->where('id !=', (int) $lockedOrder['id'])
                ->countAllResults();
            if ($otherApproved === 0) {
                $userModel->update((int) $lockedOrder['user_id'], ['is_premium' => 0, 'premium_until' => null]);
            }
            AnalyticsService::invalidateUserCache((int) $lockedOrder['user_id']);
            $finalStatus = 'rejected';
        } else {
            // Order sudah rejected atau sudah final — catat metadata gateway saja tanpa mengubah status
            $orderModel->update((int) $lockedOrder['id'], $updateData);
        }

        $db->transComplete();

        if (! $db->transStatus()) {
            throw new RuntimeException('Gagal memperbarui status order di database.');
        }

        return $finalStatus;
    }

    /**
     * Kirim request HTTP JSON dengan Basic Auth Server Key Midtrans.
     */
    private function requestJson(string $method, string $url, string $serverKey, ?array $body = null): array
    {
        $ch = curl_init($url);
        if ($ch === false) {
            throw new RuntimeException('Gagal menginisialisasi koneksi ke gateway Midtrans.');
        }

        $headers = [
            'Accept: application/json',
            'Content-Type: application/json',
            'Authorization: Basic ' . base64_encode($serverKey . ':'),
        ];

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_CUSTOMREQUEST  => strtoupper($method),
        ]);

        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE));
        }

        $rawResponse = curl_exec($ch);
        $curlErr     = curl_error($ch);
        $httpCode    = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($rawResponse === false) {
            throw new RuntimeException('Koneksi ke Midtrans gagal: ' . $curlErr);
        }

        $decoded = json_decode((string) $rawResponse, true);
        if (! is_array($decoded)) {
            throw new RuntimeException('Respons Midtrans tidak valid (HTTP ' . $httpCode . ').');
        }

        if ($httpCode >= 400) {
            $errMsg = implode(', ', (array) ($decoded['error_messages'] ?? [$decoded['status_message'] ?? ('HTTP ' . $httpCode)]));
            throw new RuntimeException('Midtrans: ' . $errMsg);
        }

        return $decoded;
    }
}
