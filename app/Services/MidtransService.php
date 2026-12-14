<?php

namespace App\Services;

use App\Models\PaymentOrderModel;
use App\Models\UserModel;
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

        $payload = [
            'transaction_details' => [
                'order_id'     => $order['order_code'],
                'gross_amount' => (int) $order['amount'],
            ],
            'item_details' => [
                [
                    'id'       => 'CPNS-PREMIUM-ALL',
                    'price'    => (int) $order['amount'],
                    'quantity' => 1,
                    'name'     => 'Akses Premium CAT CPNS All-Access',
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
        $orderId     = (string) ($payload['order_id'] ?? '');
        $statusCode  = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signature   = (string) ($payload['signature_key'] ?? '');

        if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $signature === '' || $serverKey === '') {
            return false;
        }

        $expected = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        return hash_equals($expected, $signature);
    }

    /**
     * Sinkronkan status order & aktivasi Premium berdasarkan payload resmi Midtrans.
     */
    public function syncOrderWithGatewayPayload(array $order, array $tx): string
    {
        $reportedAmount = (int) round((float) ($tx['gross_amount'] ?? 0));
        if ($reportedAmount > 0 && $reportedAmount !== (int) $order['amount']) {
            throw new RuntimeException('Nominal pembayaran dari gateway tidak sesuai dengan tagihan order.');
        }

        $txStatus    = strtolower((string) ($tx['transaction_status'] ?? 'pending'));
        $fraudStatus = strtolower((string) ($tx['fraud_status'] ?? 'accept'));
        $rawType     = (string) ($tx['payment_type'] ?? '');
        $paymentType = $rawType !== '' ? strtoupper(str_replace('_', ' ', $rawType)) : (string) $order['payment_method'];
        $txId        = (string) ($tx['transaction_id'] ?? ($order['gateway_tx_id'] ?? ''));

        if ($txStatus === 'settlement' || ($txStatus === 'capture' && $fraudStatus === 'accept')) {
            $newStatus = 'approved';
        } elseif (in_array($txStatus, ['deny', 'cancel', 'expire', 'failure'], true)
            || ($txStatus === 'capture' && $fraudStatus === 'deny')) {
            $newStatus = 'rejected';
        } else {
            $newStatus = 'pending';
        }

        $db         = Database::connect();
        $orderModel = new PaymentOrderModel();
        $userModel  = new UserModel();
        $now        = Time::now('Asia/Jakarta')->toDateTimeString();

        $db->transStart();

        $updateData = [
            'gateway_status' => $txStatus,
            'gateway_tx_id'  => $txId !== '' ? $txId : null,
            'payment_method' => 'Midtrans (' . $paymentType . ')',
        ];

        if ($newStatus === 'approved') {
            $updateData['status']      = 'approved';
            $updateData['verified_at'] = $order['verified_at'] ?? $now;
            $orderModel->update((int) $order['id'], $updateData);
            $userModel->update((int) $order['user_id'], ['is_premium' => 1]);
        } elseif ($newStatus === 'rejected' && $order['status'] === 'pending') {
            $updateData['status'] = 'rejected';
            $orderModel->update((int) $order['id'], $updateData);
        } else {
            $orderModel->update((int) $order['id'], $updateData);
        }

        $db->transComplete();

        if (! $db->transStatus()) {
            throw new RuntimeException('Gagal memperbarui status order di database.');
        }

        return $newStatus;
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
