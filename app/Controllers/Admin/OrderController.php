<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\PaymentOrderModel;
use App\Models\UserModel;
use App\Models\VoucherModel;
use App\Services\AnalyticsService;
use App\Services\PaymentSettingsService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\I18n\Time;
use Config\Database;

class OrderController extends BaseController
{
    public function index(): string
    {
        $orderModel  = new PaymentOrderModel();
        $settingsSvc = new PaymentSettingsService();
        $search      = trim((string) ($this->request->getGet('q') ?? ''));

        return view('admin/orders/index', [
            'title'       => 'Verifikasi Pembayaran & Akses Premium',
            'orders'      => $orderModel->getPaginatedWithUser($search !== '' ? $search : null, 50),
            'ordersPager' => $orderModel->pager,
            'orderSearch' => $search,
            'settings'    => $settingsSvc->getSettings(),
            'vouchers'    => (new VoucherModel())->orderBy('id', 'DESC')->findAll(),
        ]);
    }

    public function storeVoucher(): RedirectResponse
    {
        $rules = [
            'code'           => 'required|alpha_dash|min_length[3]|max_length[40]',
            'discount_type'  => 'required|in_list[percent,fixed]',
            'discount_value' => 'required|is_natural_no_zero',
            'max_discount'   => 'permit_empty|is_natural',
            'max_uses'       => 'permit_empty|is_natural_no_zero',
            'description'    => 'permit_empty|max_length[160]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $code         = strtoupper(trim((string) $this->request->getPost('code')));
        $discountType = (string) $this->request->getPost('discount_type');
        $discountVal  = (int) $this->request->getPost('discount_value');
        if ($discountType === 'percent' && $discountVal > 95) {
            return redirect()->back()->withInput()->with('error', 'Diskon persentase maksimal 95%.');
        }

        $voucherModel = new VoucherModel();
        if ($voucherModel->findByCode($code) !== null) {
            return redirect()->back()->withInput()->with('error', 'Kode voucher "' . $code . '" sudah digunakan.');
        }

        $validUntilRaw = trim((string) ($this->request->getPost('valid_until') ?? ''));
        $validUntil    = null;
        if ($validUntilRaw !== '') {
            try {
                $validUntil = Time::parse($validUntilRaw, 'Asia/Jakarta')->toDateTimeString();
            } catch (\Throwable $e) {
                return redirect()->back()->withInput()->with('error', 'Format tanggal kedaluwarsa voucher tidak valid.');
            }
        }

        $rawMaxDisc = trim((string) ($this->request->getPost('max_discount') ?? ''));
        $rawMaxUses = trim((string) ($this->request->getPost('max_uses') ?? ''));

        $voucherModel->insert([
            'code'           => $code,
            'description'    => trim((string) ($this->request->getPost('description') ?? '')),
            'discount_type'  => $discountType,
            'discount_value' => $discountVal,
            'max_discount'   => $rawMaxDisc !== '' ? max(0, (int) $rawMaxDisc) : null,
            'max_uses'       => $rawMaxUses !== '' ? max(1, (int) $rawMaxUses) : null,
            'used_count'     => 0,
            'valid_until'    => $validUntil,
            'is_active'      => 1,
        ]);

        return redirect()->to('/admin/orders')->with('success', 'Kode voucher "' . $code . '" berhasil ditambahkan.');
    }

    public function toggleVoucher(int $id): RedirectResponse
    {
        $voucherModel = new VoucherModel();
        $voucher      = $voucherModel->find($id);
        if ($voucher === null) {
            return redirect()->back()->with('error', 'Voucher tidak ditemukan.');
        }

        $voucherModel->update($id, ['is_active' => (int) $voucher['is_active'] === 1 ? 0 : 1]);
        return redirect()->to('/admin/orders')->with('success', 'Status voucher "' . $voucher['code'] . '" diperbarui.');
    }

    public function deleteVoucher(int $id): RedirectResponse
    {
        $voucherModel = new VoucherModel();
        $voucher      = $voucherModel->find($id);
        if ($voucher === null) {
            return redirect()->back()->with('error', 'Voucher tidak ditemukan.');
        }

        $voucherModel->delete($id);
        return redirect()->to('/admin/orders')->with('success', 'Voucher "' . $voucher['code'] . '" dihapus.');
    }

    public function saveSettings(): RedirectResponse
    {
        $rules = [
            'gateway_mode'         => 'required|in_list[midtrans,manual]',
            'price'                => 'required|is_natural_no_zero',
            'plan_30d_price'       => 'permit_empty|is_natural',
            'midtrans_client_key'  => 'permit_empty|max_length[120]',
            'midtrans_server_key'  => 'permit_empty|max_length[120]',
            'ewallet_number'       => 'permit_empty|max_length[40]',
            'ewallet_name'         => 'permit_empty|max_length[120]',
            'ewallet_channels'     => 'permit_empty|max_length[120]',
            'bank_info'            => 'permit_empty|max_length[300]',
            'external_payment_url' => 'permit_empty|valid_url_strict|max_length[255]',
            'qris_file'            => 'permit_empty|uploaded[qris_file]|ext_in[qris_file,jpg,jpeg,png,webp]|mime_in[qris_file,image/jpeg,image/jpg,image/png,image/webp]|max_size[qris_file,4096]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $settingsSvc     = new PaymentSettingsService();
        $current         = $settingsSvc->getSettings();
        $oldQris         = $current['qris_image'] ?? null;
        $qrisName        = $oldQris;
        $newQrisUploaded = false;
        $uploadDir       = WRITEPATH . 'uploads/payments';

        $file = $this->request->getFile('qris_file');
        if ($file !== null && $file->isValid() && ! $file->hasMoved()) {
            if (! is_dir($uploadDir)) {
                mkdir($uploadDir, 0775, true);
            }
            $newQrisName = 'qris_' . $file->getRandomName();
            if (! $file->move($uploadDir, $newQrisName)) {
                return redirect()->back()->withInput()->with('error', 'Gagal mengunggah gambar QRIS.');
            }
            $qrisName        = $newQrisName;
            $newQrisUploaded = true;
        }

        $clientKeyInput     = trim((string) ($this->request->getPost('midtrans_client_key') ?? ''));
        $serverKeyInput     = trim((string) ($this->request->getPost('midtrans_server_key') ?? ''));
        $isProd             = $this->request->getPost('midtrans_is_production') ? true : false;
        $effectiveServerKey = $serverKeyInput !== '' ? $serverKeyInput : (string) ($current['midtrans_server_key'] ?? '');

        if ($serverKeyInput !== '' && ! preg_match('/^(SB-)?Mid-server-/i', $serverKeyInput)) {
            return redirect()->back()->withInput()->with(
                'error',
                'Format Midtrans Server Key tidak valid (harus diawali Mid-server- atau SB-Mid-server-). Pastikan kolom Server Key tidak terisi otomatis oleh password browser.'
            );
        }

        if ((string) $this->request->getPost('gateway_mode') === 'midtrans' && $clientKeyInput !== '' && $effectiveServerKey !== '') {
            if (! preg_match('/^(SB-)?Mid-server-/i', $effectiveServerKey)) {
                return redirect()->back()->withInput()->with(
                    'error',
                    'Server Key yang tersimpan sebelumnya tidak valid. Silakan tempel ulang Midtrans Server Key asli Anda.'
                );
            }
            $clientIsSandbox = stripos($clientKeyInput, 'SB-') === 0;
            $serverIsSandbox = stripos($effectiveServerKey, 'SB-') === 0;
            if ($clientIsSandbox !== $serverIsSandbox || $clientIsSandbox === $isProd) {
                return redirect()->back()->withInput()->with(
                    'error',
                    'Mode Production dan awalan Client Key / Server Key Midtrans tidak cocok (Sandbox diawali SB-Mid-, sedangkan Production diawali Mid- tanpa SB-).'
                );
            }
        }

        $saved = $settingsSvc->saveSettings([
            'gateway_mode'           => (string) $this->request->getPost('gateway_mode'),
            'midtrans_is_production' => $isProd,
            'midtrans_client_key'    => $clientKeyInput,
            'midtrans_server_key'    => $effectiveServerKey,
            'price'                  => (int) $this->request->getPost('price'),
            'plan_30d_price'         => max(0, (int) ($this->request->getPost('plan_30d_price') ?? 0)),
            'ewallet_number'         => trim((string) ($this->request->getPost('ewallet_number') ?? $current['ewallet_number'])),
            'ewallet_name'           => trim((string) ($this->request->getPost('ewallet_name') ?? $current['ewallet_name'])),
            'ewallet_channels'       => trim((string) ($this->request->getPost('ewallet_channels') ?? $current['ewallet_channels'])),
            'bank_info'              => trim((string) ($this->request->getPost('bank_info') ?? '')),
            'external_payment_url'   => trim((string) ($this->request->getPost('external_payment_url') ?? '')),
            'qris_image'             => $qrisName,
        ]);

        if (! $saved) {
            if ($newQrisUploaded && is_string($qrisName)) {
                $failedPath = $uploadDir . '/' . basename($qrisName);
                if (is_file($failedPath)) {
                    @unlink($failedPath);
                }
            }
            return redirect()->back()->withInput()->with('error', 'Gagal menyimpan pengaturan pembayaran ke penyimpanan server.');
        }

        if ($newQrisUploaded && ! empty($oldQris) && basename((string) $oldQris) !== basename((string) $qrisName)) {
            $oldPath = $uploadDir . '/' . basename((string) $oldQris);
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
        }

        return redirect()->to('/admin/orders')->with('success', 'Pengaturan Payment Gateway & metode pembayaran berhasil disimpan.');
    }

    public function approve(int $id): RedirectResponse
    {
        $orderModel = new PaymentOrderModel();
        $userModel  = new UserModel();
        $db         = Database::connect();
        $now        = Time::now('Asia/Jakarta')->toDateTimeString();

        $db->transStart();
        $order = $this->findLockedOrder($db, $orderModel, $id);

        if ($order === null) {
            $db->transComplete();
            return redirect()->back()->with('error', 'Data pesanan tidak ditemukan.');
        }

        if (($order['status'] ?? '') !== 'pending') {
            $db->transComplete();
            return redirect()->back()->with('error', 'Hanya pesanan berstatus pending yang dapat disetujui.');
        }

        $orderModel->update($id, [
            'status'      => 'approved',
            'verified_by' => (int) session()->get('user_id'),
            'verified_at' => $now,
        ]);

        $targetUser   = $userModel->find((int) $order['user_id']);
        $planDays     = (($order['plan_type'] ?? 'lifetime') === '30d')
            ? max(1, (int) ($order['plan_days'] ?? 30))
            : null;
        $premiumUntil = $userModel->computeExtendedPremiumUntil($targetUser, $planDays);

        $userModel->update((int) $order['user_id'], [
            'is_premium'    => 1,
            'premium_until' => $premiumUntil,
        ]);

        if (! empty($order['voucher_code'])) {
            (new VoucherModel())->incrementUsageByCode((string) $order['voucher_code']);
        }

        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->back()->with('error', 'Gagal memproses persetujuan pembayaran.');
        }

        AnalyticsService::invalidateUserCache((int) $order['user_id']);

        return redirect()->to('/admin/orders')->with('success', 'Pembayaran disetujui dan akun peserta kini berstatus Premium.');
    }

    public function reject(int $id): RedirectResponse
    {
        $orderModel = new PaymentOrderModel();
        $db         = Database::connect();

        $db->transStart();
        $order = $this->findLockedOrder($db, $orderModel, $id);

        if ($order === null) {
            $db->transComplete();
            return redirect()->back()->with('error', 'Data pesanan tidak ditemukan.');
        }

        if (($order['status'] ?? '') !== 'pending') {
            $db->transComplete();
            return redirect()->back()->with('error', 'Hanya pesanan berstatus pending yang dapat ditolak.');
        }

        $orderModel->update($id, [
            'status'      => 'rejected',
            'verified_by' => (int) session()->get('user_id'),
            'verified_at' => Time::now('Asia/Jakarta')->toDateTimeString(),
        ]);

        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->back()->with('error', 'Gagal memproses penolakan pembayaran.');
        }

        return redirect()->to('/admin/orders')->with('info', 'Pengajuan pembayaran ditolak.');
    }

    private function findLockedOrder(\CodeIgniter\Database\BaseConnection $db, PaymentOrderModel $orderModel, int $id): ?array
    {
        if ($db->DBDriver === 'MySQLi') {
            $row = $db->query(
                'SELECT * FROM ' . $db->prefixTable('payment_orders') . ' WHERE id = ? FOR UPDATE',
                [$id]
            )->getRowArray();

            return is_array($row) ? $row : null;
        }

        return $orderModel->find($id);
    }

    public function viewProof(int $id): ResponseInterface
    {
        $orderModel = new PaymentOrderModel();
        $order      = $orderModel->find($id);

        if ($order === null || empty($order['payment_proof'])) {
            throw PageNotFoundException::forPageNotFound('Bukti pembayaran tidak ditemukan.');
        }

        $safeName = basename((string) $order['payment_proof']);
        $path     = WRITEPATH . 'uploads/payments/' . $safeName;
        if (! is_file($path)) {
            throw PageNotFoundException::forPageNotFound('File bukti pembayaran tidak ditemukan di server.');
        }

        return $this->response->download($path, null)->inline();
    }
}
