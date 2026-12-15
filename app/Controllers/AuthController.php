<?php

namespace App\Controllers;

use App\Models\UserModel;
use App\Services\EmailSettingsService;
use CodeIgniter\HTTP\RedirectResponse;

class AuthController extends BaseController
{
    public function redirectHome(): RedirectResponse
    {
        if (session()->has('user_id')) {
            return redirect()->to('/dashboard');
        }

        return redirect()->to('/login');
    }

    public function login(): string|RedirectResponse
    {
        if (session()->has('user_id')) {
            return redirect()->to('/dashboard');
        }

        return view('auth/login', [
            'title' => 'Masuk - Simulasi CAT CPNS',
        ]);
    }

    public function attemptLogin(): RedirectResponse
    {
        $rules = [
            'email'    => 'required|valid_email',
            'password' => 'required|min_length[6]',
        ];
        $messages = [
            'email' => [
                'required'    => 'Alamat email wajib diisi.',
                'valid_email' => 'Format alamat email tidak valid.',
            ],
            'password' => [
                'required'   => 'Kata sandi wajib diisi.',
                'min_length' => 'Kata sandi minimal 6 karakter.',
            ],
        ];

        if (! $this->validate($rules, $messages)) {
            return redirect()->to('/login')->withInput()->with('errors', $this->validator->getErrors());
        }

        $email    = trim((string) $this->request->getPost('email'));
        $password = (string) $this->request->getPost('password');

        $throttler   = \Config\Services::throttler();
        $throttleKey = 'login_' . md5($this->request->getIPAddress() . '|' . strtolower($email));
        if ($throttler->check($throttleKey, 10, MINUTE) === false) {
            return redirect()->to('/login')->withInput()->with('error', 'Terlalu banyak percobaan masuk. Silakan coba lagi dalam 1 menit.');
        }

        $userModel = new UserModel();
        $user      = $userModel->findActiveByEmail($email);

        if ($user === null || ! password_verify($password, $user['password_hash'])) {
            return redirect()->to('/login')->withInput()->with('error', 'Email atau kata sandi tidak sesuai.');
        }

        session()->regenerate();
        session()->set([
            'user_id'    => (int) $user['id'],
            'user_name'  => $user['name'],
            'user_email' => $user['email'],
            'user_role'  => $user['role'],
            'login_at'   => time(),
        ]);

        return redirect()->to('/dashboard')->with('success', 'Selamat datang, ' . $user['name'] . '!');
    }

    public function register(): string|RedirectResponse
    {
        if (session()->has('user_id')) {
            return redirect()->to('/dashboard');
        }

        return view('auth/register', [
            'title' => 'Daftar Peserta - Simulasi CAT CPNS',
        ]);
    }

    public function attemptRegister(): RedirectResponse
    {
        $throttler   = \Config\Services::throttler();
        $throttleKey = 'register_' . md5($this->request->getIPAddress());
        if ($throttler->check($throttleKey, 10, 300) === false) {
            return redirect()->to('/register')->withInput()->with('error', 'Terlalu banyak percobaan pendaftaran dari alamat IP Anda. Silakan coba lagi beberapa menit lagi.');
        }

        $rules = [
            'name'             => 'required|min_length[3]|max_length[120]',
            'email'            => 'required|valid_email|is_unique[users.email]',
            'password'         => 'required|min_length[6]',
            'password_confirm' => 'required|matches[password]',
        ];
        $messages = [
            'name' => [
                'required'   => 'Nama lengkap wajib diisi.',
                'min_length' => 'Nama lengkap minimal 3 karakter.',
                'max_length' => 'Nama lengkap maksimal 120 karakter.',
            ],
            'email' => [
                'required'    => 'Alamat email wajib diisi.',
                'valid_email' => 'Format alamat email tidak valid.',
                'is_unique'   => 'Email ini sudah terdaftar. Silakan masuk atau gunakan email lain.',
            ],
            'password' => [
                'required'   => 'Kata sandi wajib diisi.',
                'min_length' => 'Kata sandi minimal 6 karakter.',
            ],
            'password_confirm' => [
                'required' => 'Konfirmasi kata sandi wajib diisi.',
                'matches'  => 'Konfirmasi kata sandi tidak sama.',
            ],
        ];

        if (! $this->validate($rules, $messages)) {
            return redirect()->to('/register')->withInput()->with('errors', $this->validator->getErrors());
        }

        $userModel  = new UserModel();
        $insertedId = $userModel->insert([
            'name'          => trim((string) $this->request->getPost('name')),
            'email'         => strtolower(trim((string) $this->request->getPost('email'))),
            'password_hash' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'role'          => 'peserta',
            'is_active'     => 1,
        ], true);

        if (! $insertedId) {
            return redirect()->to('/register')->withInput()->with('error', 'Gagal mendaftarkan akun. Silakan coba lagi.');
        }

        return redirect()->to('/login')->with('success', 'Registrasi berhasil. Silakan login untuk mulai belajar dan try out.');
    }

    public function logout(): RedirectResponse
    {
        session()->destroy();

        return redirect()->to('/login')->with('success', 'Anda telah keluar dari sistem.');
    }

    public function forgotPassword(): string|RedirectResponse
    {
        if (session()->has('user_id')) {
            return redirect()->to('/dashboard');
        }

        return view('auth/forgot_password', [
            'title'          => 'Lupa Kata Sandi - Simulasi CAT CPNS',
            'smtpConfigured' => $this->isSmtpConfigured(),
        ]);
    }

    public function sendResetLink(): RedirectResponse
    {
        $throttler   = \Config\Services::throttler();
        $throttleKey = 'forgot_' . md5($this->request->getIPAddress());
        if ($throttler->check($throttleKey, 5, 300) === false) {
            return redirect()->back()->with('error', 'Terlalu banyak permintaan reset sandi. Silakan tunggu beberapa menit lagi.');
        }

        if (! $this->isSmtpConfigured()) {
            return redirect()->back()->with('info', 'Layanan email reset kata sandi otomatis belum aktif. Silakan hubungi Administrator dengan menyertakan email terdaftar Anda.');
        }

        if (! $this->validate(['email' => 'required|valid_email'])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $mailerCfg = (new EmailSettingsService())->getEffectiveMailerConfig();
        if ($mailerCfg === null) {
            return redirect()->back()->with('info', 'Layanan email reset kata sandi otomatis belum aktif. Silakan hubungi Administrator dengan menyertakan email terdaftar Anda.');
        }

        $email     = strtolower(trim((string) $this->request->getPost('email')));
        $userModel = new UserModel();
        $user      = $userModel->findActiveByEmail($email);

        if ($user !== null) {
            $token     = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $token);
            cache()->save('pw_reset_' . $tokenHash, [
                'user_id' => (int) $user['id'],
                'email'   => $user['email'],
            ], 900);

            $resetUrl = site_url('reset-password/' . $token);
            $mailer   = \Config\Services::email($mailerCfg, false);
            $mailer->setFrom((string) $mailerCfg['fromEmail'], (string) $mailerCfg['fromName']);
            $mailer->setTo($user['email']);
            $mailer->setSubject('Reset Kata Sandi Akun CAT CPNS');
            $mailer->setMessage(
                "Halo {$user['name']},\n\n"
                . "Kami menerima permintaan reset kata sandi untuk akun CAT CPNS Anda.\n"
                . "Buka tautan berikut (berlaku 15 menit):\n{$resetUrl}\n\n"
                . "Abaikan email ini jika Anda tidak meminta perubahan kata sandi."
            );

            if (! $mailer->send(false)) {
                cache()->delete('pw_reset_' . $tokenHash);
                log_message('error', 'Password reset email failed to send for user_id={id}: {debug}', [
                    'id'    => $user['id'],
                    'debug' => $mailer->printDebugger(['headers']),
                ]);

                return redirect()->to('/forgot-password')->with(
                    'error',
                    'Server gagal mengirim email reset kata sandi (konfigurasi/App Password Gmail ditolak). Silakan hubungi Administrator.'
                );
            }
        }

        return redirect()->to('/forgot-password')->with(
            'success',
            'Jika email terdaftar dan aktif, tautan reset kata sandi telah dikirim ke kotak masuk Anda (berlaku 15 menit).'
        );
    }

    public function resetPasswordForm(string $token): string|RedirectResponse
    {
        if (session()->has('user_id')) {
            return redirect()->to('/dashboard');
        }

        if ($this->getValidResetPayload($token) === null) {
            return redirect()->to('/forgot-password')->with('error', 'Tautan reset kata sandi tidak valid atau sudah kedaluwarsa.');
        }

        return view('auth/reset_password', [
            'title' => 'Buat Kata Sandi Baru - Simulasi CAT CPNS',
            'token' => $token,
        ]);
    }

    public function processResetPassword(string $token): RedirectResponse
    {
        $payload = $this->getValidResetPayload($token);
        if ($payload === null) {
            return redirect()->to('/forgot-password')->with('error', 'Tautan reset kata sandi tidak valid atau sudah kedaluwarsa.');
        }

        $rules = [
            'password'         => 'required|min_length[6]|max_length[100]',
            'password_confirm' => 'required|matches[password]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $userId    = (int) $payload['user_id'];
        $userModel = new UserModel();
        $updated   = $userModel->update($userId, [
            'password_hash' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
        ]);

        if (! $updated) {
            return redirect()->back()->with('error', 'Gagal memperbarui kata sandi. Silakan coba lagi.');
        }

        cache()->delete('pw_reset_' . hash('sha256', $token));
        cache()->save('user_pw_changed_' . $userId, time(), 43200);

        return redirect()->to('/login')->with('success', 'Kata sandi berhasil diperbarui. Silakan masuk dengan kata sandi baru Anda.');
    }

    private function isSmtpConfigured(): bool
    {
        return (new EmailSettingsService())->isConfigured();
    }

    private function getValidResetPayload(string $token): ?array
    {
        if (! ctype_xdigit($token) || strlen($token) !== 64) {
            return null;
        }

        $payload = cache('pw_reset_' . hash('sha256', $token));
        if (! is_array($payload) || empty($payload['user_id'])) {
            return null;
        }

        return $payload;
    }
}
