<?php

namespace App\Controllers;

use App\Models\CategoryModel;
use App\Models\ExamAttemptModel;
use App\Models\MaterialModel;
use App\Models\MaterialProgressModel;
use App\Models\PaymentOrderModel;
use App\Models\QuestionModel;
use App\Models\TryoutPackageModel;
use App\Models\UserModel;
use App\Services\AnalyticsService;
use App\Services\ExamScoringService;
use App\Services\PaymentSettingsService;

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
        $examSvc       = new ExamScoringService();

        $user       = $userModel->findPublicProfileById($userId);
        $hasPremium = $userModel->isUserPremium($user);
        $categories = $categoryModel->getAllOrdered();

        // Tutup otomatis sesi in_progress yang sudah lewat waktu server sebelum merangkum dashboard
        $activeSessions       = [];
        $inProgressByPackage  = [];
        foreach ($attemptModel->getActiveInProgressByUser($userId) as $att) {
            $remaining = $examSvc->getRemainingSeconds($att);
            if ($remaining <= 0) {
                $examSvc->finalizeAttempt((int) $att['id'], 'expired');
                continue;
            }
            $att['remaining_seconds'] = $remaining;
            $activeSessions[]         = $att;
            if (! isset($inProgressByPackage[(int) $att['tryout_package_id']])) {
                $inProgressByPackage[(int) $att['tryout_package_id']] = $att;
            }
        }

        // Hitung progres materi terbit secara ringan tanpa memuat kolom HTML content
        $publishedByCat = $materialModel->getPublishedCountsByCategory();
        $completedByCat = $progressModel->getPublishedCompletedCountsByCategory($userId);

        $totalMaterials     = 0;
        $completedCount     = 0;
        $materialStatsByCat = [];
        foreach ($categories as $cat) {
            $cId   = (int) $cat['id'];
            $tot   = $publishedByCat[$cId] ?? 0;
            $done  = min($tot, $completedByCat[$cId] ?? 0);
            $totalMaterials += $tot;
            $completedCount += $done;
            $materialStatsByCat[] = [
                'code'      => $cat['code'],
                'name'      => $cat['name'],
                'slug'      => $cat['slug'],
                'total'     => $tot,
                'completed' => $done,
            ];
        }

        $recentAttempts = $attemptModel->getHistoryByUser($userId, 5, 'tryout_akbar', true);
        $rawPackages    = $packageModel->getActivePackages('tryout_akbar');
        $activePackages = [];
        $premiumCount   = 0;
        foreach ($rawPackages as $pkg) {
            if (($pkg['access_level'] ?? 'free') === 'premium') {
                $premiumCount++;
            }
            $pkg['schedule']  = $packageModel->getScheduleState($pkg);
            $activePackages[] = $pkg;
        }

        $analytics    = $analyticsSvc->getUserDashboardAnalytics($userId, $hasPremium);
        $pendingOrder = ! $hasPremium ? (new PaymentOrderModel())->getLatestPendingByUser($userId) : null;
        $payPrice     = ! $hasPremium ? (int) ((new PaymentSettingsService())->getSettings()['price'] ?? 49000) : 0;

        $tiuCatId = 0;
        foreach ($categories as $catRow) {
            if (strtoupper((string) ($catRow['code'] ?? '')) === 'TIU') {
                $tiuCatId = (int) $catRow['id'];
                break;
            }
        }
        $nextAction = $analyticsSvc->getAdaptiveNextAction(
            $analytics,
            $activePackages,
            $activeSessions,
            $hasPremium,
            $tiuCatId,
            $categories
        );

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
            'title'               => 'Dashboard - Simulasi CAT CPNS',
            'user'                => $user,
            'hasPremium'          => $hasPremium,
            'categories'          => $categories,
            'totalMaterials'      => $totalMaterials,
            'completedCount'      => $completedCount,
            'materialStatsByCat'  => $materialStatsByCat,
            'activePackages'      => $activePackages,
            'inProgressByPackage' => $inProgressByPackage,
            'activeSession'       => $activeSessions[0] ?? null,
            'activeSessions'      => $activeSessions,
            'nextAction'          => $nextAction,
            'recentAttempts'      => $recentAttempts,
            'analytics'           => $analytics,
            'pendingOrder'        => $pendingOrder,
            'premiumCount'        => $premiumCount,
            'upgradePrice'        => $payPrice,
            'adminStats'          => $adminStats,
        ]);
    }
}

