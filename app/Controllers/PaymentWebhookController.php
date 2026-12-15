<?php

namespace App\Controllers;

use App\Models\PaymentOrderModel;
use App\Services\MidtransService;
use App\Services\PaymentSettingsService;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

class PaymentWebhookController extends BaseController
{
    public function midtrans(): ResponseInterface
    {
        $payload = json_decode((string) $this->request->getBody(), true);
        if (! is_array($payload)) {
            return $this->response->setStatusCode(400)->setJSON(['status' => 'invalid_json']);
        }

        $settingsSvc = new PaymentSettingsService();
        $settings    = $settingsSvc->getSettings();
        $serverKey   = trim((string) ($settings['midtrans_server_key'] ?? ''));

        $midtrans = new MidtransService();
        if (! $midtrans->verifyWebhookSignature($payload, $serverKey)) {
            return $this->response->setStatusCode(403)->setJSON(['status' => 'invalid_signature']);
        }

        $orderCode  = is_scalar($payload['order_id'] ?? null) ? trim((string) $payload['order_id']) : '';
        if ($orderCode !== '' && str_starts_with($orderCode, 'payment_notif_test_')) {
            return $this->response->setJSON([
                'status'     => 'ok',
                'order_code' => $orderCode,
                'message'    => 'Test notification verified.',
            ]);
        }

        $orderModel = new PaymentOrderModel();
        $order      = $orderModel->where('order_code', $orderCode)->first();

        if ($order === null) {
            return $this->response->setStatusCode(404)->setJSON(['status' => 'order_not_found']);
        }

        try {
            $newStatus = $midtrans->syncOrderWithGatewayPayload($order, $payload);

            return $this->response->setJSON([
                'status'     => 'ok',
                'order_code' => $orderCode,
                'new_status' => $newStatus,
            ]);
        } catch (Throwable $e) {
            log_message('error', 'Midtrans webhook sync failed for {order}: {msg}', [
                'order' => $orderCode,
                'msg'   => $e->getMessage(),
            ]);

            return $this->response->setStatusCode(422)->setJSON([
                'status'  => 'error',
                'message' => 'Gagal memproses notifikasi pembayaran.',
            ]);
        }
    }
}
