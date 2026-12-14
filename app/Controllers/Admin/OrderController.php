<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\PaymentOrderModel;
use App\Models\UserModel;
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

        return view('admin/orders/index', [
            'title'    => 'Verifikasi Pembayaran & Akses Premium',
            'orders'   => $orderModel->getAllWithUser(),
            'settings' => $settingsSvc->getSettings(),
        ]);
    }

    public function saveSettings(): RedirectResponse
    {
        $rules = [
            'gateway_mode'         => 'required|in_list[midtrans,manual]',
            'price'                => 'required|is_natural_no_zero',
            'midtrans_client_key'  => 'permit_empty|max_length[120]',
            'midtrans_server_key'  => 'permit_empty|max_length[120]',
            'ewallet_number'       => 'permit_empty|max_length[40]',
            'ewallet_name'         => 'permit_empty|max_length[120]',
            'ewallet_channels'     => 'permit_empty|max_length[120]',
            'bank_info'            => 'permit_empty|max_length[300]',
            'external_payment_url' => 'permit_empty|valid_url_strict|max_length[255]',
            'qris_file'            => 'permit_empty|uploaded[qris_file]|ext_in[qris_file,jpg,jpeg,png,webp]|max_size[qris_file,4096]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $settingsSvc = new PaymentSettingsService();
        $current     = $settingsSvc->getSettings();
        $qrisName    = $current['qris_image'] ?? null;

        $file = $this->request->getFile('qris_file');
        if ($file !== null && $file->isValid() && ! $file->hasMoved()) {
            $uploadDir = WRITEPATH . 'uploads/payments';
            if (! is_dir($uploadDir)) {
                mkdir($uploadDir, 0775, true);
            }
            $qrisName = 'qris_' . $file->getRandomName();
            $file->move($uploadDir, $qrisName);
        }

        $serverKeyInput = trim((string) ($this->request->getPost('midtrans_server_key') ?? ''));

        $settingsSvc->saveSettings([
            'gateway_mode'           => (string) $this->request->getPost('gateway_mode'),
            'midtrans_is_production' => $this->request->getPost('midtrans_is_production') ? true : false,
            'midtrans_client_key'    => trim((string) ($this->request->getPost('midtrans_client_key') ?? '')),
            'midtrans_server_key'    => $serverKeyInput !== '' ? $serverKeyInput : (string) ($current['midtrans_server_key'] ?? ''),
            'price'                  => (int) $this->request->getPost('price'),
            'ewallet_number'         => trim((string) ($this->request->getPost('ewallet_number') ?? $current['ewallet_number'])),
            'ewallet_name'           => trim((string) ($this->request->getPost('ewallet_name') ?? $current['ewallet_name'])),
            'ewallet_channels'       => trim((string) ($this->request->getPost('ewallet_channels') ?? $current['ewallet_channels'])),
            'bank_info'              => trim((string) ($this->request->getPost('bank_info') ?? '')),
            'external_payment_url'   => trim((string) ($this->request->getPost('external_payment_url') ?? '')),
            'qris_image'             => $qrisName,
        ]);

        return redirect()->to('/admin/orders')->with('success', 'Pengaturan Payment Gateway & metode pembayaran berhasil disimpan.');
    }

    public function approve(int $id): RedirectResponse
    {
        $orderModel = new PaymentOrderModel();
        $userModel  = new UserModel();
        $order      = $orderModel->find($id);

        if ($order === null) {
            return redirect()->back()->with('error', 'Data pesanan tidak ditemukan.');
        }

        $db  = Database::connect();
        $now = Time::now('Asia/Jakarta')->toDateTimeString();

        $db->transStart();

        $orderModel->update($id, [
            'status'      => 'approved',
            'verified_by' => (int) session()->get('user_id'),
            'verified_at' => $now,
        ]);

        $userModel->update((int) $order['user_id'], [
            'is_premium' => 1,
        ]);

        $db->transComplete();

        return redirect()->to('/admin/orders')->with('success', 'Pembayaran disetujui dan akun peserta kini berstatus Premium.');
    }

    public function reject(int $id): RedirectResponse
    {
        $orderModel = new PaymentOrderModel();
        $order      = $orderModel->find($id);

        if ($order === null) {
            return redirect()->back()->with('error', 'Data pesanan tidak ditemukan.');
        }

        $orderModel->update($id, [
            'status'      => 'rejected',
            'verified_by' => (int) session()->get('user_id'),
            'verified_at' => Time::now('Asia/Jakarta')->toDateTimeString(),
        ]);

        return redirect()->to('/admin/orders')->with('info', 'Pengajuan pembayaran ditolak.');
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
