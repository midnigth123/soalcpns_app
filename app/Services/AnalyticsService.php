<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Config\Database;

class AnalyticsService
{
    private BaseConnection $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    /**
     * Kumpulan statistik lengkap untuk dashboard & halaman statistik SKD peserta.
     */
    public function getUserDashboardAnalytics(int $userId): array
    {
        $kpiRow = $this->db->table('exam_attempts')
            ->select('COUNT(*) AS total_attempts, COALESCE(SUM(is_passed), 0) AS passed_count, COALESCE(AVG(total_score), 0) AS avg_total, COALESCE(AVG(twk_score), 0) AS avg_twk, COALESCE(AVG(tiu_score), 0) AS avg_tiu, COALESCE(AVG(tkp_score), 0) AS avg_tkp, COALESCE(MAX(total_score), 0) AS highest_total')
            ->where('user_id', $userId)
            ->whereIn('status', ['completed', 'expired'])
            ->get()
            ->getRowArray();

        $totalFinished = (int) ($kpiRow['total_attempts'] ?? 0);
        $passedCount   = (int) ($kpiRow['passed_count'] ?? 0);

        $recentFinished = $this->db->table('exam_attempts ea')
            ->select('ea.id, ea.twk_score, ea.tiu_score, ea.tkp_score, ea.total_score, ea.is_passed, ea.submitted_at, tp.title AS package_title')
            ->join('tryout_packages tp', 'tp.id = ea.tryout_package_id')
            ->where('ea.user_id', $userId)
            ->whereIn('ea.status', ['completed', 'expired'])
            ->orderBy('ea.submitted_at', 'DESC')
            ->limit(12)
            ->get()
            ->getResultArray();

        $latestAttempt    = $recentFinished[0] ?? null;
        $orderedForChart  = array_reverse($recentFinished);

        $trendLabels = [];
        $trendTwk    = [];
        $trendTiu    = [];
        $trendTkp    = [];
        $trendTotal  = [];

        $startIdx = max(1, $totalFinished - count($orderedForChart) + 1);
        foreach ($orderedForChart as $offset => $att) {
            $trendLabels[] = '#' . ($startIdx + $offset) . ' ' . mb_strimwidth((string) $att['package_title'], 0, 18, '..');
            $trendTwk[]    = (int) $att['twk_score'];
            $trendTiu[]    = (int) $att['tiu_score'];
            $trendTkp[]    = (int) $att['tkp_score'];
            $trendTotal[]  = (int) $att['total_score'];
        }

        // Analisis akurasi per sub-materi (gabungan try out selesai + latihan soal)
        $subTopicStats = $this->getSubTopicPerformance($userId);

        // Hitung jumlah latihan soal dikerjakan
        $practiceCount = $this->db->table('practice_logs')
            ->where('user_id', $userId)
            ->countAllResults();

        return [
            'kpis' => [
                'total_attempts' => $totalFinished,
                'passed_count'   => $passedCount,
                'pass_rate'      => $totalFinished > 0 ? round(($passedCount / $totalFinished) * 100) : 0,
                'avg_total'      => $totalFinished > 0 ? round((float) $kpiRow['avg_total'], 1) : 0,
                'avg_twk'        => $totalFinished > 0 ? round((float) $kpiRow['avg_twk'], 1) : 0,
                'avg_tiu'        => $totalFinished > 0 ? round((float) $kpiRow['avg_tiu'], 1) : 0,
                'avg_tkp'        => $totalFinished > 0 ? round((float) $kpiRow['avg_tkp'], 1) : 0,
                'highest_total'  => (int) ($kpiRow['highest_total'] ?? 0),
                'practice_count' => $practiceCount,
            ],
            'latestAttempt' => $latestAttempt,
            'trendChart'    => [
                'labels' => $trendLabels,
                'twk'    => $trendTwk,
                'tiu'    => $trendTiu,
                'tkp'    => $trendTkp,
                'total'  => $trendTotal,
            ],
            'subTopicStats' => $subTopicStats,
        ];
    }

    /**
     * Hitung persentase ketepatan / skor rata-rata per sub-materi.
     */
    public function getSubTopicPerformance(int $userId): array
    {
        $examRows = $this->db->table('exam_answers exa')
            ->select("c.code AS category_code, COALESCE(NULLIF(q.sub_category, ''), 'Umum') AS sub_category, COUNT(*) AS attempts_count, SUM(exa.score_earned) AS total_earned, SUM(CASE WHEN q.scoring_type = 'scale' THEN 5 ELSE q.correct_score END) AS max_possible")
            ->join('exam_attempts ea', 'ea.id = exa.exam_attempt_id')
            ->join('questions q', 'q.id = exa.question_id')
            ->join('categories c', 'c.id = q.category_id')
            ->where('ea.user_id', $userId)
            ->whereIn('ea.status', ['completed', 'expired'])
            ->where('exa.selected_option_id IS NOT NULL', null, false)
            ->groupBy('c.code, sub_category')
            ->get()
            ->getResultArray();

        $practiceRows = $this->db->table('practice_logs pl')
            ->select("c.code AS category_code, COALESCE(NULLIF(q.sub_category, ''), 'Umum') AS sub_category, COUNT(*) AS attempts_count, SUM(pl.score_earned) AS total_earned, SUM(CASE WHEN q.scoring_type = 'scale' THEN 5 ELSE q.correct_score END) AS max_possible")
            ->join('questions q', 'q.id = pl.question_id')
            ->join('categories c', 'c.id = q.category_id')
            ->where('pl.user_id', $userId)
            ->groupBy('c.code, sub_category')
            ->get()
            ->getResultArray();

        $merged = [];
        foreach (array_merge($examRows, $practiceRows) as $row) {
            $key = $row['category_code'] . '|' . $row['sub_category'];
            if (! isset($merged[$key])) {
                $merged[$key] = [
                    'category_code'  => $row['category_code'],
                    'sub_category'   => $row['sub_category'],
                    'attempts_count' => 0,
                    'total_earned'   => 0,
                    'max_possible'   => 0,
                ];
            }
            $merged[$key]['attempts_count'] += (int) $row['attempts_count'];
            $merged[$key]['total_earned']   += (int) $row['total_earned'];
            $merged[$key]['max_possible']   += (int) $row['max_possible'];
        }

        $result = [];
        foreach ($merged as $item) {
            $pct = $item['max_possible'] > 0
                ? (int) round(($item['total_earned'] / $item['max_possible']) * 100)
                : 0;
            $item['accuracy_pct'] = $pct;
            $result[]             = $item;
        }

        usort($result, static fn (array $a, array $b): int => $a['accuracy_pct'] <=> $b['accuracy_pct']);

        return $result;
    }

    /**
     * Papan peringkat nasional per paket try out (skor terbaik per peserta).
     */
    public function getPackageLeaderboard(int $packageId, int $limit = 50): array
    {
        $rows = $this->db->table('exam_attempts ea')
            ->select('ea.id, ea.user_id, u.name AS user_name, u.target_instansi, ea.twk_score, ea.tiu_score, ea.tkp_score, ea.total_score, ea.is_passed, ea.started_at, ea.submitted_at, TIMESTAMPDIFF(SECOND, ea.started_at, ea.submitted_at) AS duration_seconds')
            ->join('users u', 'u.id = ea.user_id')
            ->where('ea.tryout_package_id', $packageId)
            ->whereIn('ea.status', ['completed', 'expired'])
            ->orderBy('ea.is_passed', 'DESC')
            ->orderBy('ea.total_score', 'DESC')
            ->orderBy('ea.tkp_score', 'DESC')
            ->orderBy('ea.tiu_score', 'DESC')
            ->orderBy('ea.twk_score', 'DESC')
            ->orderBy('duration_seconds', 'ASC')
            ->get()
            ->getResultArray();

        // Ambil 1 skor terbaik per peserta agar papan peringkat adil
        $bestPerUser = [];
        foreach ($rows as $row) {
            $uId = (int) $row['user_id'];
            if (! isset($bestPerUser[$uId])) {
                $bestPerUser[$uId] = $row;
            }
        }

        return array_slice(array_values($bestPerUser), 0, $limit);
    }
}
