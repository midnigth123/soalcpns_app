<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\UserModel;
use App\Services\AnalyticsService;
use App\Services\EmailSettingsService;
use CodeIgniter\HTTP\RedirectResponse;

class UserController extends BaseController
{
    public function index(): string
    {
        $userModel = new UserModel();
        $search    = trim((string) ($this->request->getGet('q') ?? ''));

        $userModel->orderBy('id', 'DESC');
        if ($search !== '') {
            $userModel->groupStart()
                ->like('name', $search)
                ->orLike('email', $search)
                ->orLike('target_instansi', $search)
                ->groupEnd();
        }

        $users = $userModel->paginate(50);

        return view('admin/users/index', [
            'title'         => 'Kelola Pengguna',
            'users'         => $users,
            'pager'         => $userModel->pager,
            'search'        => $search,
            'emailSettings' => (new EmailSettingsService())->getMaskedSettings(),
        ]);
    }

    public function saveEmailSettings(): RedirectResponse
    {
        $rules = [
            'smtp_host'   => 'required|max_length[120]',
            'smtp_port'   => 'required|is_natural_no_zero|less_than_equal_to[65535]',
            'smtp_crypto' => 'permit_empty|in_list[tls,ssl]',
            'smtp_user'   => 'required|valid_email|max_length[150]',
            'smtp_pass'   => 'permit_empty|max_length[120]',
            'from_name'   => 'required|max_length[80]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $emailSvc = new EmailSettingsService();
        $current  = $emailSvc->getSettings();

        // Hilangkan spasi pada App Password Gmail 16 karakter jika ditempel dengan spasi
        $rawPass  = preg_replace('/\s+/', '', (string) ($this->request->getPost('smtp_pass') ?? ''));
        $smtpPass = $rawPass !== '' ? $rawPass : (string) ($current['smtp_pass'] ?? '');
        if ($smtpPass === '') {
            return redirect()->back()->withInput()->with('error', 'Masukkan App Password Gmail (16 karakter) terlebih dahulu.');
        }

        $smtpUser = strtolower(trim((string) $this->request->getPost('smtp_user')));
        $saved    = $emailSvc->saveSettings([
            'smtp_host'   => trim((string) $this->request->getPost('smtp_host')),
            'smtp_port'   => (int) $this->request->getPost('smtp_port'),
            'smtp_crypto' => (string) ($this->request->getPost('smtp_crypto') ?? 'tls'),
            'smtp_user'   => $smtpUser,
            'smtp_pass'   => $smtpPass,
            'from_email'  => $smtpUser,
            'from_name'   => trim((string) $this->request->getPost('from_name')),
        ]);

        if (! $saved) {
            return redirect()->back()->with('error', 'Gagal menyimpan pengaturan Gmail SMTP ke server.');
        }

        if ($this->request->getPost('send_test') === '1') {
            $mailerCfg = $emailSvc->getEffectiveMailerConfig();
            if ($mailerCfg !== null) {
                $sessionEmail = trim((string) (session()->get('user_email') ?? ''));
                $isDummyEmail = $sessionEmail === '' || (bool) preg_match('/\.(test|local|localhost|example|invalid)$/i', $sessionEmail);
                $targetTest   = $isDummyEmail ? $smtpUser : $sessionEmail;
                $mailer     = \Config\Services::email($mailerCfg, false);
                $mailer->setFrom((string) $mailerCfg['fromEmail'], (string) $mailerCfg['fromName']);
                $mailer->setTo($targetTest);
                $mailer->setSubject('Tes Koneksi Gmail SMTP - CAT CPNS');
                $mailer->setMessage("Halo,\n\nKonfigurasi Gmail SMTP aplikasi CAT CPNS Anda berhasil terhubung dan siap mengirim email reset kata sandi.");

                if (! $mailer->send(false)) {
                    $debugText = (string) $mailer->printDebugger(['headers']);
                    log_message('error', 'Test Gmail SMTP failed: {debug}', ['debug' => $debugText]);

                    if (str_contains($debugText, '535') || stripos($debugText, 'BadCredentials') !== false || stripos($debugText, 'Username and Password not accepted') !== false) {
                        return redirect()->to('/admin/users')->with(
                            'error',
                            'Koneksi ke smtp.gmail.com berhasil, tetapi Google menolak username/password (Error 535 BadCredentials). Pastikan yang diisi adalah App Password Gmail 16 huruf milik ' . $smtpUser . ', bukan kata sandi login Gmail biasa.'
                        );
                    }

                    return redirect()->to('/admin/users')->with('error', 'Pengaturan tersimpan, tetapi pengiriman email uji coba ke ' . $targetTest . ' gagal. Periksa App Password Gmail dan koneksi port 587/465.');
                }

                return redirect()->to('/admin/users')->with('success', 'Pengaturan Gmail SMTP tersimpan & email uji coba berhasil dikirim ke ' . $targetTest . '!');
            }
        }

        return redirect()->to('/admin/users')->with('success', 'Pengaturan Gmail SMTP untuk reset kata sandi berhasil disimpan.');
    }

    public function toggleActive(int $id): RedirectResponse
    {
        if ($id === (int) session()->get('user_id')) {
            return redirect()->back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }

        $userModel = new UserModel();
        $user      = $userModel->find($id);
        if ($user === null) {
            return redirect()->back()->with('error', 'Pengguna tidak ditemukan.');
        }

        $newStatus = (int) $user['is_active'] === 1 ? 0 : 1;
        $userModel->update($id, ['is_active' => $newStatus]);

        return redirect()->to('/admin/users')->with('success', 'Status pengguna berhasil diperbarui.');
    }

    public function togglePremium(int $id): RedirectResponse
    {
        $userModel = new UserModel();
        $user      = $userModel->find($id);
        if ($user === null) {
            return redirect()->back()->with('error', 'Pengguna tidak ditemukan.');
        }

        if (($user['role'] ?? 'peserta') === 'admin') {
            return redirect()->back()->with('error', 'Akun Administrator selalu memiliki akses penuh.');
        }

        $currentlyPremium = $userModel->hasPremiumAccess($id);
        $newPremium       = $currentlyPremium ? 0 : 1;
        $userModel->update($id, [
            'is_premium'    => $newPremium,
            'premium_until' => null,
        ]);
        AnalyticsService::invalidateUserCache($id);

        return redirect()->to('/admin/users')->with('success', $newPremium === 1 ? 'Akses Premium diaktifkan untuk peserta.' : 'Akses Premium peserta dicabut.');
    }

    public function update(int $id): RedirectResponse
    {
        $userModel = new UserModel();
        $user      = $userModel->find($id);
        if ($user === null) {
            return redirect()->back()->with('error', 'Pengguna tidak ditemukan.');
        }

        $rules = [
            'name'            => 'required|min_length[3]|max_length[120]',
            'email'           => "required|valid_email|max_length[150]|is_unique[users.email,id,{$id}]",
            'target_instansi' => 'permit_empty|max_length[150]',
            'role'            => 'required|in_list[admin,peserta]',
            'new_password'    => 'permit_empty|min_length[6]|max_length[100]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('edit_user_id', $id)->with('errors', $this->validator->getErrors());
        }

        $currentAdminId = (int) session()->get('user_id');
        $isSelf         = ($id === $currentAdminId);
        $email          = strtolower(trim((string) $this->request->getPost('email')));
        $duplicateEmail = $userModel->where('email', $email)->where('id !=', $id)->first();
        if ($duplicateEmail !== null) {
            return redirect()->back()->withInput()->with('edit_user_id', $id)->with('error', 'Alamat email sudah digunakan oleh pengguna lain.');
        }

        $requestedRole   = (string) $this->request->getPost('role');
        $requestedActive = $this->request->getPost('is_active') ? 1 : 0;
        $requestedPrem   = $this->request->getPost('is_premium') ? 1 : 0;

        if ($isSelf) {
            if ($requestedRole !== 'admin') {
                return redirect()->back()->with('error', 'Anda tidak dapat menurunkan role akun Anda sendiri.');
            }
            if ($requestedActive !== 1) {
                return redirect()->back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
            }
        }

        $name           = trim((string) $this->request->getPost('name'));
        $targetInstansi = trim((string) ($this->request->getPost('target_instansi') ?? ''));
        $newPassword    = (string) ($this->request->getPost('new_password') ?? '');

        $updateData = [
            'name'            => $name,
            'email'           => $email,
            'target_instansi' => $targetInstansi,
            'role'            => $requestedRole,
            'is_active'       => $requestedActive,
            'is_premium'      => $requestedRole === 'admin' ? 1 : $requestedPrem,
            'premium_until'   => null,
        ];

        if ($newPassword !== '') {
            $updateData['password_hash'] = password_hash($newPassword, PASSWORD_DEFAULT);
        }

        if (! $userModel->update($id, $updateData)) {
            return redirect()->back()->withInput()->with('edit_user_id', $id)->with('error', 'Gagal memperbarui data pengguna.');
        }
        AnalyticsService::invalidateUserCache($id);

        if ($isSelf) {
            session()->set([
                'user_name'  => $name,
                'user_email' => $email,
                'user_role'  => $requestedRole,
            ]);
            if ($newPassword !== '') {
                session()->regenerate(true);
                session()->set('login_at', time());
            }
        } elseif ($newPassword !== '') {
            // Tandai waktu penggantian sandi agar sesi lama pengguna otomatis diminta login ulang
            cache()->save('user_pw_changed_' . $id, time(), 43200);
        }

        return redirect()->to('/admin/users')->with('success', 'Data pengguna "' . $name . '" berhasil diperbarui.');
    }
}
