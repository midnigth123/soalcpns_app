<?php

namespace App\Controllers;

use App\Models\PaymentOrderModel;
use App\Models\TryoutPackageModel;
use App\Models\UserModel;
use App\Models\VoucherModel;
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

        // Tangkap kode referral dari URL (?ref=...) jika ada
        $refParam = strtoupper(trim((string) ($this->request->getGet('ref') ?? '')));
        if ($refParam !== '') {
            $voucherSvc = new VoucherModel();
            $refVoucher = $voucherSvc->findByCode($refParam);
            $refEval    = $voucherSvc->evaluateForPrice($refVoucher, (int) $settings['price'], $userId);
            if ($refEval['valid']) {
                session()->set('upgrade_voucher_code', $refParam);
            }
        }

        // Pilih paket durasi (lifetime vs 30d jika diaktifkan Admin)
        $plan30dPrice = max(0, (int) ($settings['plan_30d_price'] ?? 0));
        $reqPlan      = strtolower(trim((string) ($this->request->getGet('plan') ?? '')));
        if ($reqPlan === '30d' && $plan30dPrice > 0) {
            session()->set('upgrade_plan_type', '30d');
        } elseif ($reqPlan === 'lifetime') {
            session()->set('upgrade_plan_type', 'lifetime');
        }
        $selectedPlan = ($plan30dPrice > 0 && session()->get('upgrade_plan_type') === '30d') ? '30d' : 'lifetime';

        // Generate nominal unik 3 digit hanya jika memakai mode manual
        $uniqueCode = (int) (session()->get('upgrade_unique_code') ?: random_int(101, 899));
        session()->set('upgrade_unique_code', $uniqueCode);

        $basePrice    = $selectedPlan === '30d' ? $plan30dPrice : (int) $settings['price'];
        $pricing      = $this->resolveSessionVoucherPricing($basePrice, $userId);
        $finalPrice   = $pricing['final_price'];
        $uniqueAmount = $finalPrice + $uniqueCode;

        $voucherModel = new VoucherModel();
        $myReferral   = $voucherModel->where('referrer_user_id', $userId)->orderBy('id', 'ASC')->first();
        $refStats     = $voucherModel->getReferralStatsForUser($userId);

        return view('upgrade/index', [
            'title'              => 'Upgrade Akun Premium',
            'user'               => $user,
            'hasPremium'         => $hasPremium,
            'orders'             => $orders,
            'premiumCount'       => $premiumCount,
            'selectedPlan'       => $selectedPlan,
            'lifetimePrice'      => (int) $settings['price'],
            'plan30dPrice'       => $plan30dPrice,
            'price'              => $basePrice,
            'finalPrice'         => $finalPrice,
            'discountAmount'     => $pricing['discount_amount'],
            'appliedVoucher'     => $pricing['voucher'],
            'uniqueCode'         => $uniqueCode,
            'uniqueAmount'       => $uniqueAmount,
            'settings'           => $settings,
            'myReferral'         => $myReferral,
            'refStats'           => $refStats,
            'midtransConfigured' => $isConfigured,
            'snapJsUrl'          => $midtrans->getSnapJsUrl(! empty($settings['midtrans_is_production'])),
        ]);
    }

    public function applyVoucher(): RedirectResponse
    {
        $userId    = (int) session()->get('user_id');
        $throttler = \Config\Services::throttler();
        if ($throttler->check('voucher_apply_' . $userId, 12, MINUTE) === false) {
            return redirect()->to('/upgrade')->with('error', 'Terlalu banyak percobaan kode voucher. Silakan tunggu 1 menit.');
        }

        $code         = strtoupper(trim((string) ($this->request->getPost('voucher_code') ?? '')));
        $settings     = (new PaymentSettingsService())->getSettings();
        $plan30dPrice = max(0, (int) ($settings['plan_30d_price'] ?? 0));
        $selectedPlan = ($plan30dPrice > 0 && session()->get('upgrade_plan_type') === '30d') ? '30d' : 'lifetime';
        $basePrice    = $selectedPlan === '30d' ? $plan30dPrice : (int) ($settings['price'] ?? 49000);
        $voucherSvc   = new VoucherModel();
        $voucher      = $voucherSvc->findByCode($code);
        $eval         = $voucherSvc->evaluateForPrice($voucher, $basePrice, $userId);

        if (! $eval['valid']) {
            session()->remove('upgrade_voucher_code');
            return redirect()->to('/upgrade')->with('error', $eval['message']);
        }

        session()->set('upgrade_voucher_code', $code);
        return redirect()->to('/upgrade')->with(
            'success',
            "Voucher {$code} berhasil diterapkan! Diskon Rp" . number_format($eval['discount_amount'], 0, ',', '.') . '.'
        );
    }

    public function clearVoucher(): RedirectResponse
    {
        session()->remove('upgrade_voucher_code');
        return redirect()->to('/upgrade')->with('info', 'Kode voucher dihapus.');
    }

    /**
     * @return array{discount_amount: int, final_price: int, voucher: ?array}
     */
    private function resolveSessionVoucherPricing(int $basePrice, ?int $userId = null): array
    {
        $sessionCode = strtoupper(trim((string) (session()->get('upgrade_voucher_code') ?? '')));
        if ($sessionCode === '') {
            return [
                'discount_amount' => 0,
                'final_price'     => $basePrice,
                'voucher'         => null,
            ];
        }

        $voucherModel = new VoucherModel();
        $eval         = $voucherModel->evaluateForPrice($voucherModel->findByCode($sessionCode), $basePrice, $userId);
        if (! $eval['valid']) {
            session()->remove('upgrade_voucher_code');
            return [
                'discount_amount' => 0,
                'final_price'     => $basePrice,
                'voucher'         => null,
            ];
        }

        return [
            'discount_amount' => $eval['discount_amount'],
            'final_price'     => $eval['final_price'],
            'voucher'         => $eval['voucher'],
        ];
    }

    public function createMidtransPayment(): ResponseInterface
    {
        $userId      = (int) session()->get('user_id');

        $throttler = \Config\Services::throttler();
        if ($throttler->check('pay_init_' . $userId, 15, MINUTE) === false) {
            return $this->response->setStatusCode(429)->setJSON([
                'status'    => 'error',
                'message'   => 'Terlalu banyak permintaan pembayaran. Silakan tunggu sebentar.',
                'csrf_hash' => csrf_hash(),
            ]);
        }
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
        if (($settings['gateway_mode'] ?? 'manual') !== 'midtrans') {
            return $this->response->setStatusCode(422)->setJSON([
                'status'    => 'error',
                'message'   => 'Mode pembayaran aktif saat ini adalah transfer manual, bukan Midtrans otomatis.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        if (! $settingsSvc->isMidtransConfigured($settings)) {
            return $this->response->setStatusCode(422)->setJSON([
                'status'    => 'error',
                'message'   => 'Payment Gateway Midtrans belum dikonfigurasi oleh Administrator (isi Client Key & Server Key di menu Verifikasi Pembayaran).',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $plan30dPrice = max(0, (int) ($settings['plan_30d_price'] ?? 0));
        $reqPlan      = strtolower(trim((string) ($this->request->getPost('plan_type') ?? session()->get('upgrade_plan_type') ?? 'lifetime')));
        $selectedPlan = ($plan30dPrice > 0 && $reqPlan === '30d') ? '30d' : 'lifetime';
        $planDays     = $selectedPlan === '30d' ? 30 : null;
        $basePrice    = $selectedPlan === '30d' ? $plan30dPrice : (int) $settings['price'];
        if ($basePrice <= 0) {
            return $this->response->setStatusCode(422)->setJSON([
                'status'    => 'error',
                'message'   => 'Harga paket Premium tidak valid.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $pricing        = $this->resolveSessionVoucherPricing($basePrice, $userId);
        $finalPrice     = $pricing['final_price'];
        $discountAmount = $pricing['discount_amount'];
        $voucherRow     = $pricing['voucher'];
        $voucherCode    = $voucherRow !== null ? (string) $voucherRow['code'] : null;
        $referrerId     = ($voucherRow !== null && ! empty($voucherRow['referrer_user_id'])) ? (int) $voucherRow['referrer_user_id'] : null;
        $commPercent    = ($voucherRow !== null && $referrerId !== null) ? max(0, min(50, (int) ($voucherRow['commission_percent'] ?? 0))) : 0;
        $refCommission  = $commPercent > 0 ? (int) floor(($finalPrice * $commPercent) / 100) : 0;

        $user         = $userModel->find($userId) ?? [];
        $isProd       = ! empty($settings['midtrans_is_production']);
        $expectedHost = $isProd ? 'app.midtrans.com' : 'app.sandbox.midtrans.com';

        // Gunakan ulang order Midtrans pending yang masih baru (< 10 menit), paket & nominal cocok, dan belum expired
        $cutoff   = date('Y-m-d H:i:s', time() - 600);
        $existing = $orderModel->where('user_id', $userId)
            ->where('gateway', 'midtrans')
            ->where('status', 'pending')
            ->where('plan_type', $selectedPlan)
            ->where('amount', $finalPrice)
            ->where('created_at >=', $cutoff)
            ->orderBy('id', 'DESC')
            ->first();

        if ($existing !== null
            && ! empty($existing['snap_token'])
            && ! empty($existing['payment_url'])
            && str_contains((string) $existing['payment_url'], $expectedHost)
            && ! in_array(strtolower((string) ($existing['gateway_status'] ?? '')), ['expire', 'deny', 'cancel', 'failure'], true)) {
            $canReuse = true;
            try {
                $liveTx     = $midtrans->fetchTransactionStatus((string) $existing['order_code'], $settings);
                $liveStatus = $midtrans->syncOrderWithGatewayPayload($existing, $liveTx);
                if ($liveStatus === 'approved') {
                    return $this->response->setJSON([
                        'status'    => 'already_premium',
                        'message'   => 'Pembayaran sebelumnya telah berhasil diverifikasi.',
                        'csrf_hash' => csrf_hash(),
                    ]);
                }
                if ($liveStatus === 'rejected') {
                    $canReuse = false;
                }
            } catch (Throwable $e) {
                // 404 saat peserta belum memilih channel di Snap berarti token masih fresh & bisa dipakai ulang
            }

            if ($canReuse) {
                return $this->response->setJSON([
                    'status'       => 'ok',
                    'order_code'   => $existing['order_code'],
                    'snap_token'   => $existing['snap_token'],
                    'redirect_url' => $existing['payment_url'],
                    'csrf_hash'    => csrf_hash(),
                ]);
            }
        }

        $orderCode = 'CPNS-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        $orderData = [
            'user_id'             => $userId,
            'order_code'          => $orderCode,
            'amount'              => $finalPrice,
            'plan_type'           => $selectedPlan,
            'plan_days'           => $planDays,
            'voucher_code'        => $voucherCode,
            'discount_amount'     => $discountAmount,
            'referrer_user_id'    => $referrerId,
            'referral_commission' => $refCommission,
            'payment_method'      => 'Midtrans (QRIS / E-Wallet / VA)',
            'gateway'             => 'midtrans',
            'status'              => 'pending',
            'notes'               => $voucherCode !== null ? 'Checkout Midtrans Snap (Voucher: ' . $voucherCode . ')' : 'Checkout otomatis via Midtrans Snap',
        ];

        $orderId = $orderModel->insert($orderData, true);
        if (! $orderId) {
            return $this->response->setStatusCode(500)->setJSON([
                'status'    => 'error',
                'message'   => 'Gagal membuat data transaksi pembayaran.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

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
            log_message('error', 'Midtrans createSnapTransaction failed for {order}: {msg}', [
                'order' => $orderCode,
                'msg'   => $e->getMessage(),
            ]);

            $publicMsg = session()->get('user_role') === 'admin'
                ? $e->getMessage()
                : 'Gagal memulai transaksi Midtrans. Silakan coba lagi atau hubungi Administrator untuk memeriksa konfigurasi Midtrans.';

            return $this->response->setStatusCode(502)->setJSON([
                'status'    => 'error',
                'message'   => $publicMsg,
                'csrf_hash' => csrf_hash(),
            ]);
        }
    }

    public function checkMidtransStatus(string $orderCode): ResponseInterface|RedirectResponse
    {
        $userId     = (int) session()->get('user_id');
        $throttler  = \Config\Services::throttler();
        $wantsJson  = $this->request->isAJAX() || str_contains((string) $this->request->getHeaderLine('Accept'), 'application/json');
        if ($throttler->check('pay_check_' . $userId, 20, MINUTE) === false) {
            if ($wantsJson) {
                return $this->response->setStatusCode(429)->setJSON([
                    'paid'      => false,
                    'message'   => 'Terlalu sering memeriksa status. Tunggu beberapa detik.',
                    'csrf_hash' => csrf_hash(),
                ]);
            }
            return redirect()->to('/upgrade')->with('error', 'Terlalu sering memeriksa status. Tunggu beberapa detik.');
        }

        $orderModel = new PaymentOrderModel();
        $order      = $orderModel->where('order_code', trim($orderCode))->where('user_id', $userId)->first();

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
            log_message('error', 'Midtrans checkStatus failed for {order}: {msg}', [
                'order' => $order['order_code'],
                'msg'   => $e->getMessage(),
            ]);
            if ($wantsJson) {
                return $this->response->setStatusCode(422)->setJSON([
                    'paid'      => false,
                    'status'    => $order['status'],
                    'message'   => 'Gagal memeriksa status pembayaran ke gateway. Silakan coba beberapa saat lagi.',
                    'csrf_hash' => csrf_hash(),
                ]);
            }
            return redirect()->to('/upgrade')->with('error', 'Gagal memeriksa status pembayaran ke gateway. Silakan coba beberapa saat lagi.');
        }
    }

    public function submitOrder(): RedirectResponse
    {
        $userId    = (int) session()->get('user_id');
        $userModel = new UserModel();

        if ($userModel->hasPremiumAccess($userId)) {
            return redirect()->to('/upgrade')->with('info', 'Akun Anda sudah berstatus Premium aktif.');
        }

        $settingsSvc = new PaymentSettingsService();
        $settings    = $settingsSvc->getSettings();
        if (($settings['gateway_mode'] ?? 'manual') !== 'manual') {
            return redirect()->to('/upgrade')->with('error', 'Mode pembayaran aktif saat ini adalah Midtrans otomatis.');
        }

        $rules = [
            'payment_method' => 'required|max_length[80]',
            'notes'          => 'permit_empty|max_length[500]',
            'payment_proof'  => 'uploaded[payment_proof]|ext_in[payment_proof,jpg,jpeg,png,pdf]|mime_in[payment_proof,image/jpeg,image/jpg,image/png,application/pdf]|max_size[payment_proof,4096]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $file      = $this->request->getFile('payment_proof');
        $proofName = null;
        $uploadDir = WRITEPATH . 'uploads/payments';

        if ($file !== null && $file->isValid() && ! $file->hasMoved()) {
            if (! is_dir($uploadDir)) {
                mkdir($uploadDir, 0775, true);
            }
            $proofName = $file->getRandomName();
            if (! $file->move($uploadDir, $proofName)) {
                return redirect()->back()->withInput()->with('error', 'Gagal menyimpan file bukti pembayaran.');
            }
        }

        if ($proofName === null) {
            return redirect()->back()->withInput()->with('error', 'File bukti pembayaran tidak valid.');
        }

        $plan30dPrice   = max(0, (int) ($settings['plan_30d_price'] ?? 0));
        $reqPlan        = strtolower(trim((string) ($this->request->getPost('plan_type') ?? session()->get('upgrade_plan_type') ?? 'lifetime')));
        $selectedPlan   = ($plan30dPrice > 0 && $reqPlan === '30d') ? '30d' : 'lifetime';
        $planDays       = $selectedPlan === '30d' ? 30 : null;
        $basePrice      = $selectedPlan === '30d' ? $plan30dPrice : (int) $settings['price'];

        $uniqueCode     = (int) (session()->get('upgrade_unique_code') ?: random_int(101, 899));
        $pricing        = $this->resolveSessionVoucherPricing($basePrice, $userId);
        $finalAmount    = $pricing['final_price'] + $uniqueCode;
        $voucherRow     = $pricing['voucher'];
        $voucherCode    = $voucherRow !== null ? (string) $voucherRow['code'] : null;
        $discountAmount = $pricing['discount_amount'];
        $referrerId     = ($voucherRow !== null && ! empty($voucherRow['referrer_user_id'])) ? (int) $voucherRow['referrer_user_id'] : null;
        $commPercent    = ($voucherRow !== null && $referrerId !== null) ? max(0, min(50, (int) ($voucherRow['commission_percent'] ?? 0))) : 0;
        $refCommission  = $commPercent > 0 ? (int) floor(($pricing['final_price'] * $commPercent) / 100) : 0;

        $orderModel = new PaymentOrderModel();
        $orderCode  = 'CPNS-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));

        $insertedId = $orderModel->insert([
            'user_id'             => $userId,
            'order_code'          => $orderCode,
            'amount'              => $finalAmount,
            'plan_type'           => $selectedPlan,
            'plan_days'           => $planDays,
            'voucher_code'        => $voucherCode,
            'discount_amount'     => $discountAmount,
            'referrer_user_id'    => $referrerId,
            'referral_commission' => $refCommission,
            'payment_method'      => trim((string) $this->request->getPost('payment_method')),
            'payment_proof'       => $proofName,
            'notes'               => trim((string) $this->request->getPost('notes')),
            'status'              => 'pending',
        ], true);

        if (! $insertedId) {
            @unlink($uploadDir . '/' . $proofName);
            return redirect()->back()->withInput()->with('error', 'Gagal mencatat pengajuan pembayaran. Silakan coba lagi.');
        }

        session()->remove('upgrade_unique_code');
        session()->remove('upgrade_voucher_code');
        session()->remove('upgrade_plan_type');

        return redirect()->to('/upgrade')->with('success', "Konfirmasi pembayaran {$orderCode} (Rp" . number_format($finalAmount, 0, ',', '.') . ") berhasil dikirim. Menunggu verifikasi Admin.");
    }

    public function invoice(string $orderCode): string
    {
        $userId     = (int) session()->get('user_id');
        $userRole   = (string) session()->get('user_role');
        $orderModel = new PaymentOrderModel();
        $order      = $orderModel->where('order_code', trim($orderCode))->first();

        if ($order === null || ((int) $order['user_id'] !== $userId && $userRole !== 'admin')) {
            throw PageNotFoundException::forPageNotFound('Invoice pembayaran tidak ditemukan.');
        }

        $owner = (new UserModel())->findPublicProfileById((int) $order['user_id']);

        return view('upgrade/invoice', [
            'title' => 'Invoice #' . $order['order_code'],
            'order' => $order,
            'owner' => $owner,
        ]);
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
