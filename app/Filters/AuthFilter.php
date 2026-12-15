<?php

namespace App\Filters;

use App\Models\UserModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (! session()->has('user_id')) {
            if ($request->isAJAX()) {
                return service('response')
                    ->setStatusCode(401)
                    ->setJSON([
                        'status'  => 'error',
                        'message' => 'Sesi login telah berakhir. Silakan login kembali.',
                    ]);
            }

            return redirect()->to('/login')->with('error', 'Silakan login terlebih dahulu.');
        }

        $userId = (int) session()->get('user_id');
        $user   = (new UserModel())->select('id, role, is_active')->find($userId);

        if ($user === null || (int) $user['is_active'] !== 1) {
            session()->destroy();

            if ($request->isAJAX()) {
                return service('response')
                    ->setStatusCode(401)
                    ->setJSON([
                        'status'  => 'error',
                        'message' => 'Akun Anda tidak aktif. Silakan hubungi administrator.',
                    ]);
            }

            return redirect()->to('/login')->with('error', 'Akun Anda tidak aktif atau telah dinonaktifkan.');
        }

        if (session()->get('user_role') !== $user['role']) {
            session()->set('user_role', $user['role']);
        }

        // Putuskan sesi lama jika kata sandi akun ini baru saja diganti oleh Administrator
        $pwChangedAt = cache('user_pw_changed_' . $userId);
        if (is_numeric($pwChangedAt) && (int) (session()->get('login_at') ?? 0) < (int) $pwChangedAt) {
            session()->destroy();

            if ($request->isAJAX()) {
                return service('response')
                    ->setStatusCode(401)
                    ->setJSON([
                        'status'  => 'error',
                        'message' => 'Kata sandi akun telah diperbarui. Silakan login kembali.',
                    ]);
            }

            return redirect()->to('/login')->with('error', 'Kata sandi akun telah diperbarui oleh Administrator. Silakan masuk kembali.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
