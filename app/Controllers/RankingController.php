<?php

namespace App\Controllers;

use App\Models\CategoryModel;
use App\Models\TryoutPackageModel;
use App\Services\AnalyticsService;

class RankingController extends BaseController
{
    public function index(): string
    {
        $userId       = (int) session()->get('user_id');
        $packageModel = new TryoutPackageModel();
        $categoryModel = new CategoryModel();
        $analyticsSvc = new AnalyticsService();

        $packages = $packageModel->getActivePackages('tryout_akbar');
        $selectedPackageId = (int) ($this->request->getGet('package_id') ?? 0);

        if ($selectedPackageId === 0 && $packages !== []) {
            $selectedPackageId = (int) $packages[0]['id'];
        }

        $selectedPackage = null;
        foreach ($packages as $pkg) {
            if ((int) $pkg['id'] === $selectedPackageId) {
                $selectedPackage = $pkg;
                break;
            }
        }

        if ($selectedPackage === null && $selectedPackageId > 0) {
            $extraPkg = $packageModel->select('tryout_packages.*, categories.code AS category_code, categories.name AS category_name')
                ->join('categories', 'categories.id = tryout_packages.category_id', 'left')
                ->where('tryout_packages.is_active', 1)
                ->find($selectedPackageId);
            if ($extraPkg !== null) {
                $selectedPackage = $extraPkg;
                array_unshift($packages, $extraPkg);
            }
        }

        $leaderboard = $selectedPackage !== null
            ? $analyticsSvc->getPackageLeaderboard($selectedPackageId)
            : [];

        $rankSummary = $selectedPackage !== null
            ? $analyticsSvc->getPackageRankSummary($selectedPackageId, $userId)
            : ['my_rank' => null, 'total_participants' => 0];

        return view('ranking/index', [
            'title'             => 'Ranking & Statistik SKD CPNS',
            'packages'          => $packages,
            'selectedPackage'   => $selectedPackage,
            'selectedPackageId' => $selectedPackageId,
            'leaderboard'       => $leaderboard,
            'myRank'            => $rankSummary['my_rank'],
            'totalParticipants' => $rankSummary['total_participants'],
            'currentUserId'     => $userId,
            'analytics'         => $analyticsSvc->getUserDashboardAnalytics($userId),
            'categories'        => $categoryModel->getAllOrdered(),
        ]);
    }
}
