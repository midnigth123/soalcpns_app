<?php

namespace App\Controllers;

use App\Models\PaymentOrderModel;
use App\Models\TryoutPackageModel;
use App\Models\UserModel;
use App\Services\MidtransService;
use App\Services\PaymentSettingsService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

class UpgradeController extends BaseController
{
    public function index(): string
    {
        $userId       = (int) session()->get('user_id');
        $userModel    = new UserModel();
        $orderModel   = new PaymentOrderModel();
        $packageModel = new TryoutPackageModel();
        $settingsSvc  = new PaymentSettingsService();
        $midtrans     = new MidtransService();

        $settings     = $settingsSvc->getSettings();
        $isConfigured = $settingsSvc->isMidtransConfigured($settings);

        // Jika kembali dari redirect Midtrans (?order=CPNS-...), sinkronkan status langsung dari API Midtrans
        $callbackOrder = trim((string) ($this->request->getGet('order') ?? $this->request->getGet('order_id') ?? ''));
        if ($callbackOrder !== '' && $isConfigured) {
            $pendingOrd = $orderModel->where('order_code', $callbackOrder)->where('user_id', $userId)->first();
            if ($pendingOrd !== null && $pendingOrd['status'] === 'pending' && ($pendingOrd['gateway'] ?? '') === 'midtrans') {
                try {
                    $tx     = $midtrans->fetchTransactionStatus($callbackOrder, $settings);
                    $status = $midtrans->syncOrderWithGatewayPayload($pendingOrd, $tx);
                    if ($status === 'approved') {
                        session()->setFlashdata('success', "Pembayaran {$callbackOrder} terkonfirmasi otomatis! Akun Premium Anda kini aktif.");
                    }
                } catch (Throwable $e) {
                    // Biarkan tetap pending jika belum terbayar
                }
            }
        }

        $user         = $userModel->find($userId);
        $hasPremium   = $userModel->hasPremiumAccess($userId);
        $orders       = $orderModel->getByUser($userId);
        $premiumCount = $packageModel->where('is_active', 1)->where('access_level', 'premium')->countAllResults();

        // Generate nominal unik 3 digit hanya jika memakai mode manual
        $uniqueCode = (int) (session()->get('upgrade_unique_code') ?: random_int(101, 899));
        session()->set('upgrade_unique_code', $uniqueCode);

        $basePrice    = (int) $settings['price'];
        $uniqueAmount = $basePrice + $uniqueCode;

        return view('upgrade/index', [
            'title'              => 'Upgrade Akun Premium',
            'user'               => $user,
            'hasPremium'         => $hasPremium,
            'orders'             => $orders,
            'premiumCount'       => $premiumCount,
            'price'              => $basePrice,
            'uniqueCode'         => $uniqueCode,
            'uniqueAmount'       => $uniqueAmount,
            'settings'           => $settings,
            'midtransConfigured' => $isConfigured,
            'snapJsUrl'          => $midtrans->getSnapJsUrl(! empty($settings['midtrans_is_production'])),
        ]);
    }

    public function createMidtransPayment(): ResponseInterface
    {
        $userId      = (int) session()->get('user_id');
        $userModel   = new UserModel();
        $orderModel  = new PaymentOrderModel();
        $settingsSvc = new PaymentSettingsService();
        $midtrans    = new MidtransService();

        if ($userModel->hasPremiumAccess($userId)) {
            return $this->response->setJSON([
                'status'    => 'already_premium',
                'message'   => 'Akun Anda sudah berstatus Premium aktif.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $settings = $settingsSvc->getSettings();
        if (! $settingsSvc->isMidtransConfigured($settings)) {
            return $this->response->setStatusCode(422)->setJSON([
                'status'    => 'error',
                'message'   => 'Payment Gateway Midtrans belum dikonfigurasi oleh Administrator (isi Client Key & Server Key di menu Verifikasi Pembayaran).',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $basePrice = (int) $settings['price'];
        $user      = $userModel->find($userId) ?? [];

        // Gunakan ulang order Midtrans pending yang masih baru (< 12 jam) dengan nominal sama
        $cutoff   = date('Y-m-d H:i:s', time() - 43200);
        $existing = $orderModel->where('user_id', $userId)
            ->where('gateway', 'midtrans')
            ->where('status', 'pending')
            ->where('amount', $basePrice)
            ->where('created_at >=', $cutoff)
            ->orderBy('id', 'DESC')
            ->first();

        if ($existing !== null && ! empty($existing['snap_token']) && ! empty($existing['payment_url'])) {
            return $this->response->setJSON([
                'status'       => 'ok',
                'order_code'   => $existing['order_code'],
                'snap_token'   => $existing['snap_token'],
                'redirect_url' => $existing['payment_url'],
                'csrf_hash'    => csrf_hash(),
            ]);
        }

        $orderCode = 'CPNS-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        $orderData = [
            'user_id'        => $userId,
            'order_code'     => $orderCode,
            'amount'         => $basePrice,
            'payment_method' => 'Midtrans (QRIS / E-Wallet / VA)',
            'gateway'        => 'midtrans',
            'status'         => 'pending',
            'notes'          => 'Checkout otomatis via Midtrans Snap',
        ];

        $orderId = $orderModel->insert($orderData, true);

        try {
            $snap = $midtrans->createSnapTransaction($orderData, $user, $settings);
            $orderModel->update((int) $orderId, [
                'snap_token'  => $snap['token'],
                'payment_url' => $snap['redirect_url'],
            ]);

            return $this->response->setJSON([
                'status'       => 'ok',
                'order_code'   => $orderCode,
                'snap_token'   => $snap['token'],
                'redirect_url' => $snap['redirect_url'],
                'csrf_hash'    => csrf_hash(),
            ]);
        } catch (Throwable $e) {
            $orderModel->delete((int) $orderId);

            return $this->response->setStatusCode(502)->setJSON([
                'status'    => 'error',
                'message'   => $e->getMessage(),
                'csrf_hash' => csrf_hash(),
            ]);
        }
    }

    public function checkMidtransStatus(string $orderCode): ResponseInterface|RedirectResponse
    {
        $userId     = (int) session()->get('user_id');
        $orderModel = new PaymentOrderModel();
        $order      = $orderModel->where('order_code', trim($orderCode))->where('user_id', $userId)->first();
        $wantsJson  = $this->request->isAJAX() || str_contains((string) $this->request->getHeaderLine('Accept'), 'application/json');

        if ($order === null) {
            if ($wantsJson) {
                return $this->response->setStatusCode(404)->setJSON([
                    'paid'      => false,
                    'message'   => 'Order tidak ditemukan.',
                    'csrf_hash' => csrf_hash(),
                ]);
            }
            return redirect()->to('/upgrade')->with('error', 'Order tidak ditemukan.');
        }

        if ($order['status'] === 'approved') {
            if ($wantsJson) {
                return $this->response->setJSON([
                    'paid'       => true,
                    'status'     => 'approved',
                    'order_code' => $order['order_code'],
                    'csrf_hash'  => csrf_hash(),
                ]);
            }
            return redirect()->to('/upgrade')->with('success', 'Pembayaran sudah terkonfirmasi! Akun Premium Anda aktif.');
        }

        $settingsSvc = new PaymentSettingsService();
        $settings    = $settingsSvc->getSettings();
        $midtrans    = new MidtransService();

        try {
            $tx        = $midtrans->fetchTransactionStatus((string) $order['order_code'], $settings);
            $newStatus = $midtrans->syncOrderWithGatewayPayload($order, $tx);
            $paid      = ($newStatus === 'approved');

            if ($wantsJson) {
                return $this->response->setJSON([
                    'paid'           => $paid,
                    'status'         => $newStatus,
                    'gateway_status' => $tx['transaction_status'] ?? 'pending',
                    'order_code'     => $order['order_code'],
                    'csrf_hash'      => csrf_hash(),
                ]);
            }

            if ($paid) {
                return redirect()->to('/upgrade')->with('success', "Pembayaran {$order['order_code']} berhasil diverifikasi otomatis! Akun Premium Anda aktif.");
            }

            return redirect()->to('/upgrade')->with('info', 'Status pembayaran di Midtrans masih: ' . ($tx['transaction_status'] ?? 'pending') . '.');
        } catch (Throwable $e) {
            if ($wantsJson) {
                return $this->response->setStatusCode(422)->setJSON([
                    'paid'      => false,
                    'status'    => $order['status'],
                    'message'   => $e->getMessage(),
                    'csrf_hash' => csrf_hash(),
                ]);
            }
            return redirect()->to('/upgrade')->with('error', $e->getMessage());
        }
    }

    public function submitOrder(): RedirectResponse
    {
        $userId    = (int) session()->get('user_id');
        $userModel = new UserModel();

        if ($userModel->hasPremiumAccess($userId)) {
            return redirect()->to('/upgrade')->with('info', 'Akun Anda sudah berstatus Premium aktif.');
        }

        $rules = [
            'payment_method' => 'required|max_length[80]',
            'notes'          => 'permit_empty|max_length[500]',
            'payment_proof'  => 'uploaded[payment_proof]|ext_in[payment_proof,jpg,jpeg,png,pdf]|max_size[payment_proof,4096]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $file      = $this->request->getFile('payment_proof');
        $proofName = null;

        if ($file !== null && $file->isValid() && ! $file->hasMoved()) {
            $uploadDir = WRITEPATH . 'uploads/payments';
            if (! is_dir($uploadDir)) {
                mkdir($uploadDir, 0775, true);
            }
            $proofName = $file->getRandomName();
            $file->move($uploadDir, $proofName);
        }

        $settingsSvc  = new PaymentSettingsService();
        $settings     = $settingsSvc->getSettings();
        $uniqueCode   = (int) (session()->get('upgrade_unique_code') ?: random_int(101, 899));
        $finalAmount  = (int) $settings['price'] + $uniqueCode;

        $orderModel = new PaymentOrderModel();
        $orderCode  = 'CPNS-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));

        $orderModel->insert([
            'user_id'        => $userId,
            'order_code'     => $orderCode,
            'amount'         => $finalAmount,
            'payment_method' => trim((string) $this->request->getPost('payment_method')),
            'payment_proof'  => $proofName,
            'notes'          => trim((string) $this->request->getPost('notes')),
            'status'         => 'pending',
        ]);

        session()->remove('upgrade_unique_code');

        return redirect()->to('/upgrade')->with('success', "Konfirmasi pembayaran {$orderCode} (Rp" . number_format($finalAmount, 0, ',', '.') . ") berhasil dikirim. Menunggu verifikasi Admin.");
    }

    public function qrisImage(): ResponseInterface
    {
        $settingsSvc = new PaymentSettingsService();
        $settings    = $settingsSvc->getSettings();

        if (empty($settings['qris_image'])) {
            throw PageNotFoundException::forPageNotFound('Gambar QRIS belum tersedia.');
        }

        $safeName = basename((string) $settings['qris_image']);
        $path     = WRITEPATH . 'uploads/payments/' . $safeName;
        if (! is_file($path)) {
            throw PageNotFoundException::forPageNotFound('File QRIS tidak ditemukan.');
        }

        return $this->response->download($path, null)->inline();
    }
}
