<?php

namespace App\Controllers;

use App\Models\CategoryModel;
use App\Models\MaterialModel;
use App\Models\QuestionModel;
use App\Models\TryoutPackageModel;
use App\Models\UserModel;
use App\Services\PaymentSettingsService;

class HomeController extends BaseController
{
    public function index(): string
    {
        $categoryModel = new CategoryModel();
        $questionModel = new QuestionModel();
        $materialModel = new MaterialModel();
        $packageModel  = new TryoutPackageModel();
        $userModel     = new UserModel();
        $settingsSvc   = new PaymentSettingsService();

        $categories   = $categoryModel->getAllOrdered();
        $packages     = $packageModel->getActivePackages();
        $paySettings  = $settingsSvc->getSettings();

        $stats = [
            'questions' => $questionModel->where('is_active', 1)->countAllResults(),
            'materials' => $materialModel->where('status', 'published')->countAllResults(),
            'packages'  => count($packages),
            'users'     => $userModel->where('role', 'peserta')->countAllResults(),
        ];

        return view('home/landing', [
            'title'       => 'CAT CPNS - Platform Simulasi & Try Out SKD CPNS',
            'categories'  => $categories,
            'packages'    => $packages,
            'stats'       => $stats,
            'price'       => (int) ($paySettings['price'] ?? 49000),
            'isLoggedIn'  => session()->has('user_id'),
        ]);
    }
}
