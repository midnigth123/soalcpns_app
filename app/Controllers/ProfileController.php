<?php

namespace App\Controllers;

use App\Models\UserModel;
use App\Models\VoucherModel;
use CodeIgniter\HTTP\RedirectResponse;

class ProfileController extends BaseController
{
    public function index(): string
    {
        $userId       = (int) session()->get('user_id');
        $userModel    = new UserModel();
        $voucherModel = new VoucherModel();
        $user         = $userModel->findPublicProfileById($userId);
        $hasPremium   = $userModel->isUserPremium($user);
        $referral     = $voucherModel->where('referrer_user_id', $userId)->orderBy('id', 'ASC')->first();
        $refStats     = $voucherModel->getReferralStatsForUser($userId);

        return view('profile/index', [
            'title'      => 'Profil Peserta',
            'user'       => $user,
            'hasPremium' => $hasPremium,
            'referral'   => $referral,
            'refStats'   => $refStats,
        ]);
    }

    public function generateReferral(): RedirectResponse
    {
        $userId       = (int) session()->get('user_id');
        $user         = (new UserModel())->findPublicProfileById($userId);
        $voucherModel = new VoucherModel();

        $voucher = $voucherModel->getOrCreateReferralForUser($userId, (string) ($user['name'] ?? ''));
        if ($voucher === null) {
            return redirect()->to('/profile')->with('error', 'Gagal membuat kode referral pribadi.');
        }

        return redirect()->to('/profile')->with('success', 'Kode referral Anda (' . $voucher['code'] . ') siap dibagikan!');
    }

    public function updateProfile(): RedirectResponse
    {
        $rules = [
            'name'            => 'required|min_length[3]|max_length[120]',
            'target_instansi' => 'permit_empty|max_length[150]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $userId    = (int) session()->get('user_id');
        $userModel = new UserModel();
        $newName   = trim((string) $this->request->getPost('name'));

        $userModel->update($userId, [
            'name'            => $newName,
            'target_instansi' => trim((string) $this->request->getPost('target_instansi')),
        ]);

        session()->set('user_name', $newName);

        return redirect()->to('/profile')->with('success', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(): RedirectResponse
    {
        $rules = [
            'current_password' => 'required',
            'new_password'     => 'required|min_length[6]',
            'confirm_password' => 'required|matches[new_password]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $userId    = (int) session()->get('user_id');
        $userModel = new UserModel();
        $user      = $userModel->find($userId);

        if ($user === null || ! password_verify((string) $this->request->getPost('current_password'), $user['password_hash'])) {
            return redirect()->back()->with('error', 'Kata sandi saat ini tidak sesuai.');
        }

        $updated = $userModel->update($userId, [
            'password_hash' => password_hash((string) $this->request->getPost('new_password'), PASSWORD_DEFAULT),
        ]);

        if (! $updated) {
            return redirect()->back()->with('error', 'Gagal memperbarui kata sandi.');
        }

        session()->regenerate(true);

        return redirect()->to('/profile')->with('success', 'Kata sandi berhasil diubah.');
    }
}
