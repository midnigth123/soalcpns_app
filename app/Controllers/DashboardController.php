<?php

namespace App\Controllers;

use App\Models\CategoryModel;
use App\Models\ExamAttemptModel;
use App\Models\MaterialModel;
use App\Models\MaterialProgressModel;
use App\Models\QuestionModel;
use App\Models\TryoutPackageModel;
use App\Models\UserModel;
use App\Services\AnalyticsService;

class DashboardController extends BaseController
{
    public function index(): string
    {
        $userId = (int) session()->get('user_id');
        $role   = (string) session()->get('user_role');

        $categoryModel = new CategoryModel();
        $materialModel = new MaterialModel();
        $packageModel  = new TryoutPackageModel();
        $attemptModel  = new ExamAttemptModel();
        $progressModel = new MaterialProgressModel();
        $questionModel = new QuestionModel();
        $userModel     = new UserModel();
        $analyticsSvc  = new AnalyticsService();

        $user           = $userModel->find($userId);
        $hasPremium     = $userModel->hasPremiumAccess($userId);
        $categories     = $categoryModel->getAllOrdered();
        $materials      = $materialModel->getPublishedWithCategory();
        $completedMap   = $progressModel->getCompletedMapForUser($userId);
        $recentAttempts = $attemptModel->getHistoryByUser($userId);
        $activePackages = $packageModel->getActivePackages('tryout_akbar');
        $analytics      = $analyticsSvc->getUserDashboardAnalytics($userId);

        // Hitung progres materi per kategori
        $materialStatsByCat = [];
        foreach ($categories as $cat) {
            $materialStatsByCat[(int) $cat['id']] = [
                'code'      => $cat['code'],
                'name'      => $cat['name'],
                'slug'      => $cat['slug'],
                'total'     => 0,
                'completed' => 0,
            ];
        }
        foreach ($materials as $mat) {
            $cId = (int) $mat['category_id'];
            if (isset($materialStatsByCat[$cId])) {
                $materialStatsByCat[$cId]['total']++;
                if (isset($completedMap[(int) $mat['id']])) {
                    $materialStatsByCat[$cId]['completed']++;
                }
            }
        }

        $adminStats = null;
        if ($role === 'admin') {
            $adminStats = [
                'total_questions' => $questionModel->where('is_active', 1)->countAllResults(),
                'total_materials' => $materialModel->countAllResults(),
                'total_packages'  => $packageModel->countAllResults(),
                'total_attempts'  => $attemptModel->countAllResults(),
                'total_users'     => $userModel->where('role', 'peserta')->countAllResults(),
            ];
        }

        return view('dashboard/index', [
            'title'              => 'Dashboard - Simulasi CAT CPNS',
            'user'               => $user,
            'hasPremium'         => $hasPremium,
            'categories'         => $categories,
            'totalMaterials'     => count($materials),
            'completedCount'     => count($completedMap),
            'materialStatsByCat' => array_values($materialStatsByCat),
            'activePackages'     => $activePackages,
            'recentAttempts'     => array_slice($recentAttempts, 0, 5),
            'analytics'          => $analytics,
            'adminStats'         => $adminStats,
        ]);
    }
}
