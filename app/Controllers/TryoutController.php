<?php

namespace App\Controllers;

use App\Models\CategoryModel;
use App\Models\ExamAttemptModel;
use App\Models\TryoutPackageModel;
use App\Models\UserModel;

class TryoutController extends BaseController
{
    public function index(): string
    {
        $userId = (int) session()->get('user_id');

        $packageModel  = new TryoutPackageModel();
        $attemptModel  = new ExamAttemptModel();
        $categoryModel = new CategoryModel();
        $userModel     = new UserModel();

        $rawPackages = $packageModel->getActivePackages('tryout_akbar');
        $packages    = [];
        foreach ($rawPackages as $pkg) {
            $pkg['schedule'] = $packageModel->getScheduleState($pkg);
            $packages[]      = $pkg;
        }
        $allHistory = $attemptModel->getHistoryByUser($userId);
        $hasPremium = $userModel->hasPremiumAccess($userId);

        // Cek apakah ada sesi in_progress & filter riwayat khusus paket Try Out SKD
        $history             = [];
        $inProgressByPackage = [];
        foreach ($allHistory as $attempt) {
            if (($attempt['package_type'] ?? 'tryout_akbar') === 'tryout_akbar') {
                $history[] = $attempt;
                if ($attempt['status'] === 'in_progress') {
                    $inProgressByPackage[(int) $attempt['tryout_package_id']] = $attempt;
                }
            }
        }

        return view('tryout/index', [
            'title'               => 'Paket Simulasi & Try Out CAT CPNS',
            'packages'            => $packages,
            'categories'          => $categoryModel->getAllOrdered(),
            'history'             => $history,
            'inProgressByPackage' => $inProgressByPackage,
            'hasPremium'          => $hasPremium,
        ]);
    }
}
