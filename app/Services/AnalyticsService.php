<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\I18n\Time;
use Config\Database;

class AnalyticsService
{
    private BaseConnection $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public static function invalidateUserCache(int $userId): void
    {
        if ($userId > 0) {
            cache()->delete('dash_analytics_v2_' . $userId);
            cache()->delete('dash_analytics_v3_' . $userId . '_p');
            cache()->delete('dash_analytics_v3_' . $userId . '_f');
        }
    }

    public static function invalidatePackageRankCache(int $packageId): void
    {
        if ($packageId > 0) {
            cache()->delete('pkg_rank_board_' . $packageId);
        }
    }

    /**
     * Kumpulan statistik lengkap untuk dashboard & halaman statistik SKD peserta.
     */
    public function getUserDashboardAnalytics(int $userId, bool $hasPremium = true): array
    {
        $cacheKey = 'dash_analytics_v3_' . $userId . '_' . ($hasPremium ? 'p' : 'f');
        $cached   = cache($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        // Hitung KPI & tren khusus paket Try Out SKD lengkap agar latihan per kategori tidak menarik turun rata-rata SKD
        $kpiRow = $this->db->table('exam_attempts ea')
            ->select('COUNT(*) AS total_attempts, COALESCE(SUM(ea.is_passed), 0) AS passed_count, COALESCE(AVG(ea.total_score), 0) AS avg_total, COALESCE(AVG(ea.twk_score), 0) AS avg_twk, COALESCE(AVG(ea.tiu_score), 0) AS avg_tiu, COALESCE(AVG(ea.tkp_score), 0) AS avg_tkp, COALESCE(MAX(ea.total_score), 0) AS highest_total')
            ->join('tryout_packages tp', 'tp.id = ea.tryout_package_id')
            ->where('ea.user_id', $userId)
            ->where('tp.package_type', 'tryout_akbar')
            ->whereIn('ea.status', ['completed', 'expired'])
            ->get()
            ->getRowArray();

        $totalFinished = (int) ($kpiRow['total_attempts'] ?? 0);
        $passedCount   = (int) ($kpiRow['passed_count'] ?? 0);

        $recentFinished = $this->db->table('exam_attempts ea')
            ->select('ea.id, ea.tryout_package_id, ea.twk_score, ea.tiu_score, ea.tkp_score, ea.total_score, ea.is_passed, ea.submitted_at, tp.title AS package_title')
            ->join('tryout_packages tp', 'tp.id = ea.tryout_package_id')
            ->where('ea.user_id', $userId)
            ->where('tp.package_type', 'tryout_akbar')
            ->whereIn('ea.status', ['completed', 'expired'])
            ->orderBy('ea.submitted_at', 'DESC')
            ->limit(12)
            ->get()
            ->getResultArray();

        $latestAttempt   = $recentFinished[0] ?? null;
        $orderedForChart = array_reverse($recentFinished);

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

        $latestRank = null;
        if ($latestAttempt !== null) {
            $latestRank = $this->getPackageRankSummary((int) $latestAttempt['tryout_package_id'], $userId);
            $latestRank['package_id']    = (int) $latestAttempt['tryout_package_id'];
            $latestRank['package_title'] = (string) $latestAttempt['package_title'];
        }

        $onlyCategoryId = null;
        if (! $hasPremium) {
            $tiuRow         = $this->db->table('categories')->select('id')->where('code', 'TIU')->get()->getRowArray();
            $onlyCategoryId = $tiuRow !== null ? (int) $tiuRow['id'] : 0;
        }

        $dailyProgress    = $this->getDailyLearningStats($userId);
        $wrongCount       = $this->getWrongQuestionCount($userId, $onlyCategoryId);
        $wrongTotalCount  = $onlyCategoryId !== null ? $this->getWrongQuestionCount($userId, null) : $wrongCount;
        $bookmarkCount    = 0;
        $bookmarkTotalCnt = 0;
        if ($this->db->tableExists('question_bookmarks')) {
            $bmModel          = new \App\Models\QuestionBookmarkModel();
            $bookmarkCount    = $bmModel->getBookmarkedCountForUser($userId, $onlyCategoryId);
            $bookmarkTotalCnt = $onlyCategoryId !== null ? $bmModel->getBookmarkedCountForUser($userId, null) : $bookmarkCount;
        }

        $timeSummary = $this->getRecentAttemptPacingSummary($userId);

        $payload = [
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
            'latestRank'    => $latestRank,
            'dailyProgress' => $dailyProgress,
            'timeSummary'   => $timeSummary,
            'reviewCounts'  => [
                'wrong_count'          => $wrongCount,
                'wrong_total_count'    => $wrongTotalCount,
                'bookmark_count'       => $bookmarkCount,
                'bookmark_total_count' => $bookmarkTotalCnt,
                'is_tiu_filtered'      => $onlyCategoryId !== null,
            ],
            'trendChart'    => [
                'labels' => $trendLabels,
                'twk'    => $trendTwk,
                'tiu'    => $trendTiu,
                'tkp'    => $trendTkp,
                'total'  => $trendTotal,
            ],
            'subTopicStats' => $subTopicStats,
        ];

        cache()->save($cacheKey, $payload, 60);

        return $payload;
    }

    /**
     * Hitung progres target soal harian (default 15 soal/hari) dan streak hari beruntun.
     *
     * @return array{today_questions: int, daily_target: int, target_pct: int, streak_days: int, active_today: bool}
     */
    public function getDailyLearningStats(int $userId, int $dailyTarget = 15): array
    {
        $nowJakarta = Time::now('Asia/Jakarta');
        $todayStr   = $nowJakarta->toDateString();
        $sinceStr   = $nowJakarta->subDays(60)->toDateString() . ' 00:00:00';

        $practiceRows = $this->db->table('practice_logs')
            ->select('DATE(created_at) AS active_date, COUNT(*) AS total')
            ->where('user_id', $userId)
            ->where('created_at >=', $sinceStr)
            ->groupBy('DATE(created_at)')
            ->get()
            ->getResultArray();

        $examRows = $this->db->table('exam_attempts ea')
            ->select('DATE(ea.submitted_at) AS active_date, COUNT(exa.id) AS total')
            ->join('exam_answers exa', 'exa.exam_attempt_id = ea.id AND exa.selected_option_id IS NOT NULL', 'left')
            ->where('ea.user_id', $userId)
            ->whereIn('ea.status', ['completed', 'expired'])
            ->where('ea.submitted_at >=', $sinceStr)
            ->groupBy('DATE(ea.submitted_at)')
            ->get()
            ->getResultArray();

        $materialRows = $this->db->table('material_progress')
            ->select('DATE(completed_at) AS active_date')
            ->where('user_id', $userId)
            ->where('is_completed', 1)
            ->where('completed_at >=', $sinceStr)
            ->groupBy('DATE(completed_at)')
            ->get()
            ->getResultArray();

        $activeDates    = [];
        $todayQuestions = 0;

        foreach ($practiceRows as $row) {
            $d = (string) ($row['active_date'] ?? '');
            if ($d !== '') {
                $activeDates[$d] = true;
                if ($d === $todayStr) {
                    $todayQuestions += (int) $row['total'];
                }
            }
        }

        foreach ($examRows as $row) {
            $d = (string) ($row['active_date'] ?? '');
            if ($d !== '') {
                $activeDates[$d] = true;
                if ($d === $todayStr) {
                    $todayQuestions += (int) $row['total'];
                }
            }
        }

        foreach ($materialRows as $row) {
            $d = (string) ($row['active_date'] ?? '');
            if ($d !== '') {
                $activeDates[$d] = true;
            }
        }

        $activeToday = isset($activeDates[$todayStr]);
        $cursor      = $activeToday ? $nowJakarta : $nowJakarta->subDays(1);
        $streakDays  = 0;

        for ($i = 0; $i < 60; $i++) {
            $checkDate = $cursor->subDays($i)->toDateString();
            if (! isset($activeDates[$checkDate])) {
                break;
            }
            $streakDays++;
        }

        return [
            'today_questions' => $todayQuestions,
            'daily_target'    => $dailyTarget,
            'target_pct'      => min(100, (int) round(($todayQuestions / max(1, $dailyTarget)) * 100)),
            'streak_days'     => $streakDays,
            'active_today'    => $activeToday,
        ];
    }

    /**
     * Hitung jumlah soal unik yang pernah salah dijawab / skor TKP belum maksimal (< 5).
     */
    public function getWrongQuestionCount(int $userId, ?int $onlyCategoryId = null): int
    {
        $examBuilder = $this->db->table('exam_answers exa')
            ->select('DISTINCT exa.question_id', false)
            ->join('exam_attempts ea', 'ea.id = exa.exam_attempt_id')
            ->join('questions q', 'q.id = exa.question_id')
            ->where('ea.user_id', $userId)
            ->whereIn('ea.status', ['completed', 'expired'])
            ->where('exa.selected_option_id IS NOT NULL', null, false)
            ->where('q.is_active', 1)
            ->groupStart()
                ->groupStart()
                    ->where('q.scoring_type', 'scale')
                    ->where('exa.score_earned <', 5)
                ->groupEnd()
                ->orGroupStart()
                    ->where('q.scoring_type !=', 'scale')
                    ->where('exa.score_earned <=', 0)
                ->groupEnd()
            ->groupEnd();

        $practiceBuilder = $this->db->table('practice_logs pl')
            ->select('DISTINCT pl.question_id', false)
            ->join('questions q', 'q.id = pl.question_id')
            ->where('pl.user_id', $userId)
            ->where('q.is_active', 1)
            ->groupStart()
                ->groupStart()
                    ->where('q.scoring_type', 'scale')
                    ->where('pl.score_earned <', 5)
                ->groupEnd()
                ->orGroupStart()
                    ->where('q.scoring_type !=', 'scale')
                    ->where('pl.is_correct', 0)
                ->groupEnd()
            ->groupEnd();

        if ($onlyCategoryId !== null && $onlyCategoryId > 0) {
            $examBuilder->where('q.category_id', $onlyCategoryId);
            $practiceBuilder->where('q.category_id', $onlyCategoryId);
        }

        $examIds     = $examBuilder->get()->getResultArray();
        $practiceIds = $practiceBuilder->get()->getResultArray();

        $unique = [];
        foreach (array_merge($examIds, $practiceIds) as $row) {
            $unique[(int) $row['question_id']] = true;
        }

        return count($unique);
    }

    /**
     * Hitung persentase ketepatan / skor rata-rata per sub-materi.
     */
    public function getSubTopicPerformance(int $userId): array
    {
        $examRows = $this->db->table('exam_answers exa')
            ->select("c.id AS category_id, c.code AS category_code, COALESCE(NULLIF(q.sub_category, ''), 'Umum') AS sub_category, COUNT(*) AS attempts_count, SUM(exa.score_earned) AS total_earned, SUM(CASE WHEN q.scoring_type = 'scale' THEN 5 ELSE q.correct_score END) AS max_possible")
            ->join('exam_attempts ea', 'ea.id = exa.exam_attempt_id')
            ->join('questions q', 'q.id = exa.question_id')
            ->join('categories c', 'c.id = q.category_id')
            ->where('ea.user_id', $userId)
            ->whereIn('ea.status', ['completed', 'expired'])
            ->where('exa.selected_option_id IS NOT NULL', null, false)
            ->groupBy('c.id, c.code, sub_category')
            ->get()
            ->getResultArray();

        $practiceRows = $this->db->table('practice_logs pl')
            ->select("c.id AS category_id, c.code AS category_code, COALESCE(NULLIF(q.sub_category, ''), 'Umum') AS sub_category, COUNT(*) AS attempts_count, SUM(pl.score_earned) AS total_earned, SUM(CASE WHEN q.scoring_type = 'scale' THEN 5 ELSE q.correct_score END) AS max_possible")
            ->join('questions q', 'q.id = pl.question_id')
            ->join('categories c', 'c.id = q.category_id')
            ->where('pl.user_id', $userId)
            ->groupBy('c.id, c.code, sub_category')
            ->get()
            ->getResultArray();

        $merged = [];
        foreach (array_merge($examRows, $practiceRows) as $row) {
            $key = $row['category_code'] . '|' . $row['sub_category'];
            if (! isset($merged[$key])) {
                $merged[$key] = [
                    'category_id'    => (int) $row['category_id'],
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
        $safeLimit = max(1, min(200, $limit));
        $eaTable   = $this->db->prefixTable('exam_attempts');
        $uTable    = $this->db->prefixTable('users');

        $sql = "
            SELECT id, user_id, user_name, target_instansi, twk_score, tiu_score, tkp_score, total_score, is_passed, started_at, submitted_at, duration_seconds
            FROM (
                SELECT
                    ea.id,
                    ea.user_id,
                    u.name AS user_name,
                    u.target_instansi,
                    ea.twk_score,
                    ea.tiu_score,
                    ea.tkp_score,
                    ea.total_score,
                    ea.is_passed,
                    ea.started_at,
                    ea.submitted_at,
                    COALESCE(TIMESTAMPDIFF(SECOND, ea.started_at, ea.submitted_at), 9999999) AS duration_seconds,
                    ROW_NUMBER() OVER (
                        PARTITION BY ea.user_id
                        ORDER BY ea.is_passed DESC,
                                 ea.total_score DESC,
                                 ea.tkp_score DESC,
                                 ea.tiu_score DESC,
                                 ea.twk_score DESC,
                                 COALESCE(TIMESTAMPDIFF(SECOND, ea.started_at, ea.submitted_at), 9999999) ASC,
                                 ea.id ASC
                    ) AS rn
                FROM {$eaTable} ea
                INNER JOIN {$uTable} u ON u.id = ea.user_id
                WHERE ea.tryout_package_id = ?
                  AND ea.status IN ('completed', 'expired')
            ) ranked
            WHERE rn = 1
            ORDER BY is_passed DESC,
                     total_score DESC,
                     tkp_score DESC,
                     tiu_score DESC,
                     twk_score DESC,
                     duration_seconds ASC,
                     id ASC
            LIMIT ?
        ";

        return $this->db->query($sql, [$packageId, $safeLimit])->getResultArray();
    }

    /**
     * Hitung total peserta unik selesai & peringkat aktual user pada suatu paket (memanfaatkan cache per paket).
     *
     * @return array{my_rank: ?int, total_participants: int}
     */
    public function getPackageRankSummary(int $packageId, int $userId): array
    {
        $boardKey = 'pkg_rank_board_' . $packageId;
        $board    = cache($boardKey);

        if (! is_array($board)) {
            $eaTable = $this->db->prefixTable('exam_attempts');
            $sql     = "
                SELECT
                    user_id,
                    ROW_NUMBER() OVER (
                        ORDER BY is_passed DESC,
                                 total_score DESC,
                                 tkp_score DESC,
                                 tiu_score DESC,
                                 twk_score DESC,
                                 duration_seconds ASC,
                                 id ASC
                    ) AS rank_pos
                FROM (
                    SELECT
                        ea.id,
                        ea.user_id,
                        ea.is_passed,
                        ea.total_score,
                        ea.tkp_score,
                        ea.tiu_score,
                        ea.twk_score,
                        COALESCE(TIMESTAMPDIFF(SECOND, ea.started_at, ea.submitted_at), 9999999) AS duration_seconds,
                        ROW_NUMBER() OVER (
                            PARTITION BY ea.user_id
                            ORDER BY ea.is_passed DESC,
                                     ea.total_score DESC,
                                     ea.tkp_score DESC,
                                     ea.tiu_score DESC,
                                     ea.twk_score DESC,
                                     COALESCE(TIMESTAMPDIFF(SECOND, ea.started_at, ea.submitted_at), 9999999) ASC,
                                     ea.id ASC
                        ) AS rn
                    FROM {$eaTable} ea
                    WHERE ea.tryout_package_id = ?
                      AND ea.status IN ('completed', 'expired')
                ) best_per_user
                WHERE rn = 1
            ";

            $rows  = $this->db->query($sql, [$packageId])->getResultArray();
            $ranks = [];
            foreach ($rows as $row) {
                $ranks[(int) $row['user_id']] = (int) $row['rank_pos'];
            }

            $board = [
                'ranks'              => $ranks,
                'total_participants' => count($ranks),
            ];
            cache()->save($boardKey, $board, 60);
        }

        $ranks = $board['ranks'] ?? [];

        return [
            'my_rank'            => isset($ranks[$userId]) ? (int) $ranks[$userId] : null,
            'total_participants' => (int) ($board['total_participants'] ?? 0),
        ];
    }

    /**
     * Ringkasan kecepatan pengerjaan pada Try Out SKD terakhir (detik/soal).
     *
     * @return array{duration_seconds: int, answered_count: int, avg_seconds_per_q: int}
     */
    public function getRecentAttemptPacingSummary(int $userId): array
    {
        $row = $this->db->table('exam_attempts ea')
            ->select('ea.id, COALESCE(TIMESTAMPDIFF(SECOND, ea.started_at, ea.submitted_at), 0) AS duration_seconds')
            ->join('tryout_packages tp', 'tp.id = ea.tryout_package_id')
            ->where('ea.user_id', $userId)
            ->where('tp.package_type', 'tryout_akbar')
            ->whereIn('ea.status', ['completed', 'expired'])
            ->orderBy('ea.submitted_at', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        if ($row === null) {
            return ['duration_seconds' => 0, 'answered_count' => 0, 'avg_seconds_per_q' => 0];
        }

        $dur = max(0, (int) ($row['duration_seconds'] ?? 0));
        $ansCount = (int) $this->db->table('exam_answers')
            ->where('exam_attempt_id', (int) $row['id'])
            ->where('selected_option_id IS NOT NULL', null, false)
            ->countAllResults();

        return [
            'duration_seconds'  => $dur,
            'answered_count'    => $ansCount,
            'avg_seconds_per_q' => $ansCount > 0 ? (int) round($dur / $ansCount) : 0,
        ];
    }

    /**
     * Analisis manajemen waktu per subtes CAT (TWK/TIU/TKP) berdasarkan urutan timestamp answered_at.
     *
     * @return array{total_duration_sec: int, answered_count: int, avg_sec_per_q: int, by_category: array<string, array{answered: int, total_sec: int, avg_sec: int}>}
     */
    public function getAttemptTimeAnalysis(int $attemptId): array
    {
        $attempt = $this->db->table('exam_attempts')
            ->select('started_at, submitted_at')
            ->where('id', $attemptId)
            ->get()
            ->getRowArray();

        $totalDur = 0;
        if ($attempt !== null && ! empty($attempt['started_at']) && ! empty($attempt['submitted_at'])) {
            $totalDur = max(0, strtotime((string) $attempt['submitted_at']) - strtotime((string) $attempt['started_at']));
        }

        $rows = $this->db->table('exam_answers exa')
            ->select('c.code AS category_code, exa.answered_at')
            ->join('questions q', 'q.id = exa.question_id')
            ->join('categories c', 'c.id = q.category_id')
            ->where('exa.exam_attempt_id', $attemptId)
            ->where('exa.answered_at IS NOT NULL', null, false)
            ->orderBy('exa.answered_at', 'ASC')
            ->orderBy('exa.id', 'ASC')
            ->get()
            ->getResultArray();

        $byCat = [];
        foreach (['TWK', 'TIU', 'TKP'] as $code) {
            $byCat[$code] = ['answered' => 0, 'total_sec' => 0, 'avg_sec' => 0];
        }

        $prevTs = ! empty($attempt['started_at']) ? strtotime((string) $attempt['started_at']) : null;
        foreach ($rows as $row) {
            $code = strtoupper((string) ($row['category_code'] ?? ''));
            if (! isset($byCat[$code])) {
                $byCat[$code] = ['answered' => 0, 'total_sec' => 0, 'avg_sec' => 0];
            }

            $ts    = strtotime((string) $row['answered_at']);
            $delta = ($prevTs !== null && $ts >= $prevTs) ? min(300, max(1, $ts - $prevTs)) : 30;
            $prevTs = $ts;

            $byCat[$code]['answered']++;
            $byCat[$code]['total_sec'] += $delta;
        }

        foreach ($byCat as $code => &$stat) {
            if ($stat['answered'] > 0) {
                $stat['avg_sec'] = (int) round($stat['total_sec'] / $stat['answered']);
            }
        }
        unset($stat);

        $ansCount = count($rows);

        return [
            'total_duration_sec' => $totalDur,
            'answered_count'     => $ansCount,
            'avg_sec_per_q'      => $ansCount > 0 && $totalDur > 0 ? (int) round($totalDur / $ansCount) : 0,
            'by_category'        => $byCat,
        ];
    }

    /**
     * Rekomendasi langkah belajar adaptif berbasis progres, skor passing grade, & sub-materi terlemah.
     *
     * @return array{badge: string, title: string, description: string, cta_label: string, cta_url: string, variant: string}
     */
    public function getAdaptiveNextAction(
        array $analytics,
        array $activePackages,
        array $activeSessions,
        bool $hasPremium,
        int $tiuCatId,
        array $categories
    ): array {
        if ($activeSessions !== []) {
            $first = $activeSessions[0];
            return [
                'badge'       => 'Prioritas Sesi Aktif',
                'title'       => 'Lanjutkan Simulasi ' . (string) $first['package_title'],
                'description' => 'Timer ujian sedang berjalan di server. Selesaikan sesi ini agar skor dan pembahasan langsung terekam.',
                'cta_label'   => 'Lanjutkan Sekarang',
                'cta_url'     => site_url('exam/take/' . $first['id']),
                'variant'     => 'warning',
            ];
        }

        $kpis      = $analytics['kpis'] ?? [];
        $subTopics = $analytics['subTopicStats'] ?? [];
        $totalAtt  = (int) ($kpis['total_attempts'] ?? 0);

        if ($totalAtt === 0) {
            foreach ($activePackages as $pkg) {
                $isFree = ($pkg['access_level'] ?? 'free') === 'free';
                $isOpen = ($pkg['schedule']['status'] ?? 'open') === 'open';
                if ($isOpen && ($hasPremium || $isFree)) {
                    return [
                        'badge'       => 'Pemetaan Skor Awal',
                        'title'       => 'Coba ' . (string) $pkg['title'] . ' sebagai Baseline',
                        'description' => 'Anda belum memiliki rekam skor Try Out SKD lengkap. Kerjakan 1 simulasi penuh untuk memetakan posisi TWK, TIU, dan TKP Anda.',
                        'cta_label'   => 'Buka Paket Try Out',
                        'cta_url'     => site_url('tryout'),
                        'variant'     => 'primary',
                    ];
                }
            }
        }

        // Cek subtes dengan jarak terjauh di bawah Passing Grade
        $gapWorstCode = null;
        $gapWorstDiff = 0.0;
        $avgMap       = ['TWK' => (float) ($kpis['avg_twk'] ?? 0), 'TIU' => (float) ($kpis['avg_tiu'] ?? 0), 'TKP' => (float) ($kpis['avg_tkp'] ?? 0)];
        foreach ($categories as $cat) {
            $code = strtoupper((string) $cat['code']);
            $diff = ($avgMap[$code] ?? 0) - (int) $cat['passing_grade'];
            if ($diff < 0 && ($gapWorstCode === null || $diff < $gapWorstDiff)) {
                $gapWorstCode = $code;
                $gapWorstDiff = $diff;
            }
        }

        if ($subTopics !== []) {
            $weakest  = $subTopics[0];
            $pct      = (int) ($weakest['accuracy_pct'] ?? 0);
            $catId    = (int) ($weakest['category_id'] ?? 0);
            $catCode  = (string) ($weakest['category_code'] ?? '');
            $subName  = (string) ($weakest['sub_category'] ?? 'Umum');
            $canTrain = $hasPremium || $catId === $tiuCatId;

            if ($pct < 70 || $gapWorstCode !== null) {
                $pgNote = $gapWorstCode !== null
                    ? "Rata-rata {$gapWorstCode} Anda masih " . abs(round($gapWorstDiff, 1)) . ' poin di bawah ambang batas BKN. '
                    : '';

                return [
                    'badge'       => 'Fokus Kelemahan (' . $pct . '% Akurasi)',
                    'title'       => "Latih Topik {$catCode}: {$subName}",
                    'description' => $pgNote . "Perkuat penguasaan {$subName} lewat sesi latihan singkat 10 soal dengan pembahasan instan.",
                    'cta_label'   => $canTrain ? 'Latih Topik Ini' : 'Buka Akses Premium',
                    'cta_url'     => $canTrain
                        ? site_url('latihan/sesi?category_id=' . $catId . '&sub_category=' . urlencode($subName) . '&limit=10')
                        : site_url('upgrade'),
                    'variant'     => $canTrain ? 'info' : 'warning',
                ];
            }
        }

        $wrongCnt = (int) ($analytics['reviewCounts']['wrong_count'] ?? 0);
        if ($wrongCnt > 0) {
            return [
                'badge'       => 'Penguatan Memori',
                'title'       => "Tuntaskan {$wrongCnt} Soal di Bank Kesalahan",
                'description' => 'Rata-rata subtes Anda sudah kompetitif. Mengulang soal yang pernah salah adalah cara tercepat mengunci skor di atas PG.',
                'cta_label'   => 'Ulangi Soal Salah',
                'cta_url'     => site_url('latihan/review?mode=wrong'),
                'variant'     => 'danger',
            ];
        }

        return [
            'badge'       => 'Siap Simulasi Lanjutan',
            'title'       => 'Pertahankan Konsistensi Target Harian',
            'description' => 'Performa Anda solid! Ambil paket Try Out baru atau tinjau kembali histori pembahasan lintas simulasi.',
            'cta_label'   => 'Jelajahi Try Out',
            'cta_url'     => site_url('tryout'),
            'variant'     => 'success',
        ];
    }
}
