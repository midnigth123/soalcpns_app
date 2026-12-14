<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;

class UserController extends BaseController
{
    public function index(): string
    {
        $userModel = new UserModel();
        $users     = $userModel->orderBy('id', 'DESC')->findAll();

        return view('admin/users/index', [
            'title' => 'Kelola Pengguna',
            'users' => $users,
        ]);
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

        $newPremium = (int) ($user['is_premium'] ?? 0) === 1 ? 0 : 1;
        $userModel->update($id, ['is_premium' => $newPremium]);

        return redirect()->to('/admin/users')->with('success', $newPremium === 1 ? 'Akses Premium diaktifkan untuk peserta.' : 'Akses Premium peserta dicabut.');
    }
}
