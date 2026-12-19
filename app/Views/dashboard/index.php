<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$kpis          = $analytics['kpis'];
$trendChart    = $analytics['trendChart'];
$subTopics     = $analytics['subTopicStats'];
$latestAttempt = $analytics['latestAttempt'];
$latestRank    = $analytics['latestRank'] ?? null;
$dailyProgress  = $analytics['dailyProgress'] ?? ['today_questions' => 0, 'daily_target' => 15, 'target_pct' => 0, 'streak_days' => 0, 'active_today' => false];
$reviewCounts   = $analytics['reviewCounts'] ?? ['wrong_count' => 0, 'wrong_total_count' => 0, 'bookmark_count' => 0, 'bookmark_total_count' => 0, 'is_tiu_filtered' => false];
$timeSummary    = $analytics['timeSummary'] ?? ['duration_seconds' => 0, 'answered_count' => 0, 'avg_seconds_per_q' => 0];
$extraActiveCnt = isset($activeSessions) ? max(0, count($activeSessions) - 1) : 0;

$tiuCatId = 0;
foreach ($categories as $catRow) {
    if (strtoupper((string) ($catRow['code'] ?? '')) === 'TIU') {
        $tiuCatId = (int) $catRow['id'];
        break;
    }
}

$statusLabelMap = [
    'in_progress' => ['text' => 'Sedang Berlangsung', 'class' => 'bg-warning-subtle text-warning-emphasis'],
    'completed'   => ['text' => 'Selesai', 'class' => 'bg-success-subtle text-success-emphasis'],
    'expired'     => ['text' => 'Waktu Habis', 'class' => 'bg-secondary-subtle text-secondary-emphasis'],
];
?>

<!-- Banner Sesi Ujian Sedang Berlangsung -->
<?php if ($activeSession !== null): ?>
<div class="alert alert-warning border-0 shadow-sm rounded-4 d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 p-3 p-lg-4" data-no-autohide="1">
    <div class="d-flex align-items-center gap-3">
        <div class="rounded-3 bg-warning text-dark d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px;">
            <i class="bi bi-stopwatch-fill fs-5"></i>
        </div>
        <div>
            <div class="fw-bold text-dark">Sesi Ujian Sedang Berlangsung: <?= esc($activeSession['package_title']) ?></div>
            <div class="small text-dark opacity-75">
                Sisa waktu server:
                <strong class="font-mono-timer" id="dashActiveCountdown" data-remaining="<?= (int) $activeSession['remaining_seconds'] ?>">--:--:--</strong>
                &bull; Jawaban Anda tersimpan otomatis.
                <?php if ($extraActiveCnt > 0): ?>
                    <span class="badge bg-dark text-warning ms-1">+<?= esc($extraActiveCnt) ?> sesi aktif lain</span>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <a href="<?= site_url('exam/take/' . $activeSession['id']) ?>" class="btn btn-dark fw-semibold px-4">
        <i class="bi bi-play-fill me-1"></i> Lanjutkan Simulasi
    </a>
</div>
<?php endif; ?>

<!-- Pengingat Transaksi Pending (Untuk Akun Free yang Pernah Checkout) -->
<?php if (! $hasPremium && $pendingOrder !== null): ?>
<div class="alert alert-info border-0 shadow-sm rounded-4 d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 p-3 p-lg-4" data-no-autohide="1">
    <div class="d-flex align-items-center gap-3">
        <div class="rounded-3 bg-primary text-white d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px;">
            <i class="bi bi-credit-card-2-front-fill fs-5"></i>
        </div>
        <div>
            <div class="fw-bold text-dark">Pembayaran Premium Menunggu Penyelesaian (#<?= esc($pendingOrder['order_code']) ?>)</div>
            <div class="small text-muted">
                Nominal tagihan: <strong class="text-dark">Rp<?= number_format((int) $pendingOrder['amount'], 0, ',', '.') ?></strong>
                <?php if (! empty($pendingOrder['voucher_code'])): ?>
                    (Voucher <?= esc($pendingOrder['voucher_code']) ?> diterapkan)
                <?php endif; ?>
                &bull; Selesaikan pembayaran atau cek status untuk mengaktifkan akses Lifetime.
            </div>
        </div>
    </div>
    <a href="<?= site_url('upgrade') ?>" class="btn btn-primary fw-semibold px-4">
        Selesaikan Pembayaran &rarr;
    </a>
</div>
<?php endif; ?>

<!-- Hero Welcome Card -->
<div class="card hero-cpns mb-4 text-white">
    <div class="card-body p-4 p-lg-5 d-flex flex-wrap justify-content-between align-items-center gap-4">
        <div style="max-width: 640px;">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                <span class="badge rounded-pill text-white border border-white border-opacity-25 px-3 py-2" style="background: rgba(255, 255, 255, 0.16);">
                    <i class="bi bi-stars text-warning me-1"></i> Persiapan SKD CPNS
                </span>
                <?php if ($hasPremium): ?>
                    <span class="badge rounded-pill bg-warning text-dark px-3 py-2 fw-bold">
                        <i class="bi bi-patch-check-fill me-1"></i> Akun Premium Lifetime
                    </span>
                <?php else: ?>
                    <a href="<?= site_url('upgrade') ?>" class="badge rounded-pill bg-white text-dark text-decoration-none px-3 py-2 fw-semibold">
                        <i class="bi bi-gem text-warning me-1"></i> Akun Gratis &bull; Upgrade Lifetime &rarr;
                    </a>
                <?php endif; ?>
            </div>
            <h2 class="fw-bold mb-2">Selamat Datang, <?= esc($user['name'] ?? session()->get('user_name')) ?>!</h2>
            <p class="mb-4 text-white-50">
                <?php if (! empty($user['target_instansi'])): ?>
                    Target Instansi: <strong class="text-white"><?= esc($user['target_instansi']) ?></strong> &bull;
                <?php endif; ?>
                Pantau progres belajar, analisis topik terlemah, dan tingkatkan skor CAT Anda menuju ambang batas BKN.
            </p>
            <div class="d-flex gap-2 flex-wrap">
                <a href="<?= site_url('tryout') ?>" class="btn btn-warning fw-bold px-4 py-2">
                    <i class="bi bi-play-circle-fill me-1"></i> Mulai Try Out CAT
                </a>
                <a href="<?= site_url('latihan') ?>" class="btn btn-outline-light px-3 py-2">
                    <i class="bi bi-lightning-charge me-1"></i> Latihan Sub-Materi
                </a>
                <a href="<?= site_url('upgrade#riwayat') ?>" class="btn btn-outline-light px-3 py-2">
                    <i class="bi bi-receipt me-1"></i> Riwayat Transaksi
                </a>
            </div>
        </div>

        <div class="d-flex gap-3 flex-wrap hero-stat-group">
            <div class="hero-stat-glass text-center flex-fill p-3 rounded-4" style="min-width: 130px;">
                <div class="small text-white-50">Skor Tertinggi</div>
                <div class="fs-2 fw-bold font-mono-timer text-warning"><?= esc($kpis['highest_total']) ?></div>
                <div style="font-size: 0.72rem;" class="text-white-50">Dari <?= esc($kpis['total_attempts']) ?>x Try Out SKD</div>
            </div>
            <div class="hero-stat-glass text-center flex-fill p-3 rounded-4" style="min-width: 130px;">
                <div class="small text-white-50">Lulus PG</div>
                <div class="fs-2 fw-bold font-mono-timer"><?= esc($kpis['pass_rate']) ?>%</div>
                <div style="font-size: 0.72rem;" class="text-white-50"><?= esc($kpis['passed_count']) ?>x Memenuhi PG</div>
            </div>
        </div>
    </div>
</div>

<!-- Rekomendasi Adaptif: Langkah Berikutnya -->
<?php if (! empty($nextAction)): ?>
<div class="card border-0 shadow-sm mb-4" style="border-left: 4px solid var(--cpns-primary) !important;">
    <div class="card-body p-3 p-lg-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <span class="badge bg-<?= esc($nextAction['variant']) ?>-subtle text-<?= esc($nextAction['variant']) ?>-emphasis rounded-pill mb-1">
                <i class="bi bi-compass-fill me-1"></i><?= esc($nextAction['badge']) ?>
            </span>
            <div class="fw-bold text-dark fs-6"><?= esc($nextAction['title']) ?></div>
            <div class="small text-muted"><?= esc($nextAction['description']) ?></div>
        </div>
        <a href="<?= esc($nextAction['cta_url']) ?>" class="btn btn-<?= esc($nextAction['variant']) === 'warning' ? 'warning fw-bold' : 'primary fw-semibold' ?> px-4 flex-shrink-0">
            <?= esc($nextAction['cta_label']) ?> &rarr;
        </a>
    </div>
</div>
<?php endif; ?>

<!-- 4 KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card card-hover h-100">
            <div class="card-body p-3 p-lg-4 d-flex align-items-center gap-3">
                <div class="stat-icon-box" style="background: rgba(79,70,229,0.12); color: #4f46e5;">
                    <i class="bi bi-check2-circle"></i>
                </div>
                <div>
                    <div class="text-muted small fw-medium">Try Out SKD Selesai</div>
                    <div class="fs-4 fw-bold lh-sm my-1"><?= esc($kpis['total_attempts']) ?>x</div>
                    <div class="small text-success fw-medium"><?= esc($kpis['passed_count']) ?>x Lulus PG (<?= esc($kpis['pass_rate']) ?>%)</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card card-hover h-100">
            <div class="card-body p-3 p-lg-4 d-flex align-items-center gap-3">
                <div class="stat-icon-box" style="background: rgba(16,185,129,0.12); color: #059669;">
                    <i class="bi bi-graph-up-arrow"></i>
                </div>
                <div>
                    <div class="text-muted small fw-medium">Rata-rata Skor SKD</div>
                    <div class="fs-4 fw-bold lh-sm my-1"><?= esc($kpis['avg_total']) ?></div>
                    <?php if ($latestRank !== null && $latestRank['my_rank'] !== null): ?>
                        <a href="<?= site_url('ranking?package_id=' . $latestRank['package_id']) ?>" class="small text-decoration-none fw-semibold">
                            Peringkat #<?= esc($latestRank['my_rank']) ?> / <?= esc($latestRank['total_participants']) ?> &rarr;
                        </a>
                        <?php if (($timeSummary['avg_seconds_per_q'] ?? 0) > 0): ?>
                            <div class="text-muted" style="font-size: 0.74rem;">Pace terakhir: <?= esc($timeSummary['avg_seconds_per_q']) ?> dtk/soal</div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="small text-muted">Tertinggi: <strong class="text-dark"><?= esc($kpis['highest_total']) ?></strong></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card card-hover h-100">
            <div class="card-body p-3 p-lg-4 d-flex align-items-center gap-3">
                <div class="stat-icon-box" style="background: rgba(14,165,233,0.12); color: #0284c7;">
                    <i class="bi bi-book-half"></i>
                </div>
                <div>
                    <div class="text-muted small fw-medium">Materi Selesai</div>
                    <div class="fs-4 fw-bold lh-sm my-1"><?= esc($completedCount) ?> / <?= esc($totalMaterials) ?></div>
                    <a href="<?= site_url('materi') ?>" class="small text-decoration-none fw-semibold">Buka modul &rarr;</a>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card card-hover h-100">
            <div class="card-body p-3 p-lg-4 d-flex align-items-center gap-3">
                <div class="stat-icon-box" style="background: rgba(245,158,11,0.14); color: #d97706;">
                    <i class="bi bi-fire"></i>
                </div>
                <div class="w-100">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-muted small fw-medium">Target Harian</span>
                        <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill"><?= esc($dailyProgress['streak_days']) ?> hr streak</span>
                    </div>
                    <div class="fs-5 fw-bold lh-sm my-1"><?= esc($dailyProgress['today_questions']) ?> / <?= esc($dailyProgress['daily_target']) ?> <span class="fs-6 fw-normal text-muted">soal</span></div>
                    <div class="progress rounded-pill" style="height: 5px;">
                        <div class="progress-bar bg-warning rounded-pill" style="width: <?= (int) $dailyProgress['target_pct'] ?>%"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Grafik Tren Skor + Passing Grade BKN & Progres Materi -->
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h6 class="fw-bold mb-0">Grafik Perkembangan Skor SKD</h6>
                    <small class="text-muted">Perbandingan TWK, TIU, dan TKP dari riwayat Try Out SKD lengkap selesai</small>
                </div>
                <a href="<?= site_url('ranking') ?>" class="btn btn-sm btn-outline-primary">Ranking &amp; Statistik</a>
            </div>
            <div class="card-body p-4">
                <?php if ($trendChart['labels'] === []): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-bar-chart fs-1 d-block mb-2 opacity-50"></i>
                        Belum ada data grafik. Selesaikan minimal 1 paket Try Out SKD untuk melihat tren skor Anda.
                    </div>
                <?php else: ?>
                    <div style="position: relative; height: 260px;">
                        <canvas id="scoreTrendChart"></canvas>
                        <div id="scoreTrendFallback" class="d-none text-center py-5 text-muted small">
                            <i class="bi bi-wifi-off fs-3 d-block mb-2"></i>
                            Grafik tidak dapat dimuat saat ini. Periksa koneksi internet untuk memuat pustaka grafik.
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header">
                <h6 class="fw-bold mb-0">Ambang Batas BKN &amp; Materi</h6>
            </div>
            <div class="card-body p-4 d-flex flex-column justify-content-between">
                <div>
                    <?php
                    $avgByCode = [
                        'TWK' => $kpis['avg_twk'],
                        'TIU' => $kpis['avg_tiu'],
                        'TKP' => $kpis['avg_tkp'],
                    ];
                    $maxTargets = ['TWK' => 150, 'TIU' => 175, 'TKP' => 225];
                    ?>
                    <?php if ($kpis['total_attempts'] > 0): ?>
                        <div style="position: relative; height: 185px;" class="mb-3">
                            <canvas id="skdRadarChart"></canvas>
                        </div>
                    <?php endif; ?>
                    <?php foreach ($categories as $cat): ?>
                        <?php
                        $code     = strtoupper((string) $cat['code']);
                        $pg       = (int) $cat['passing_grade'];
                        $avgVal   = (float) ($avgByCode[$code] ?? 0);
                        $maxScale = $maxTargets[$code] ?? 200;
                        $pct      = min(100, (int) round(($avgVal / max(1, $maxScale)) * 100));
                        $isMet    = $avgVal >= $pg && $kpis['total_attempts'] > 0;
                        $delta    = round($avgVal - $pg, 1);
                        ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between small mb-1 align-items-center">
                                <span class="fw-semibold"><?= esc($code) ?> <span class="text-muted">(PG: <?= esc($pg) ?>)</span></span>
                                <span class="fw-bold <?= $isMet ? 'text-success' : 'text-dark' ?>">
                                    <?= esc($avgVal) ?>
                                    <?php if ($kpis['total_attempts'] > 0): ?>
                                        <span class="badge ms-1 <?= $delta >= 0 ? 'bg-success-subtle text-success-emphasis' : 'bg-danger-subtle text-danger-emphasis' ?>">
                                            <?= $delta >= 0 ? '+' . $delta : $delta ?>
                                        </span>
                                    <?php endif; ?>
                                </span>
                            </div>
                            <div class="progress rounded-pill" style="height: 8px;">
                                <div class="progress-bar rounded-pill bg-<?= $isMet ? 'success' : 'primary' ?>" style="width: <?= $pct ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <hr class="my-3">
                <div>
                    <div class="fw-bold small text-uppercase text-muted mb-2" style="letter-spacing:0.05em;">Progres Baca Materi</div>
                    <?php foreach ($materialStatsByCat as $ms): ?>
                        <?php $mPct = $ms['total'] > 0 ? (int) round(($ms['completed'] / $ms['total']) * 100) : 0; ?>
                        <div class="d-flex justify-content-between align-items-center small mb-2">
                            <a href="<?= site_url('materi?kategori=' . urlencode($ms['slug'])) ?>" class="text-decoration-none fw-semibold text-dark">
                                <span class="badge bg-light text-primary border me-1"><?= esc($ms['code']) ?></span>
                            </a>
                            <span class="text-muted"><?= esc($ms['completed']) ?>/<?= esc($ms['total']) ?> selesai <strong class="text-dark">(<?= $mPct ?>%)</strong></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Fokus Belajar (Sub-Materi Terlemah + Bank Kesalahan) & Paket Try Out Tersedia -->
<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card h-100 d-flex flex-column">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h6 class="fw-bold mb-0">Fokus Belajar &amp; Kelemahan Sub-Materi</h6>
                    <small class="text-muted">Latih langsung topik dengan akurasi terendah</small>
                </div>
                <a href="<?= site_url('latihan') ?>" class="btn btn-sm btn-outline-primary">Semua Latihan</a>
            </div>
            <div class="card-body p-4 flex-grow-1">
                <?php if ($subTopics === []): ?>
                    <p class="text-muted text-center py-4 mb-0">Kerjakan Try Out atau Latihan Soal untuk melihat analisis topik terlemah Anda.</p>
                <?php else: ?>
                    <?php foreach (array_slice($subTopics, 0, 5) as $st): ?>
                        <?php
                        $pct      = (int) $st['accuracy_pct'];
                        $barColor = $pct >= 75 ? 'success' : ($pct >= 50 ? 'warning' : 'danger');
                        $canTrain = $hasPremium || ((int) ($st['category_id'] ?? 0) === $tiuCatId);
                        $trainUrl = $canTrain
                            ? site_url('latihan/sesi?category_id=' . (int) $st['category_id'] . '&sub_category=' . urlencode((string) $st['sub_category']) . '&limit=10')
                            : site_url('upgrade');
                        ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center small mb-1 gap-2">
                                <span class="text-truncate">
                                    <span class="badge bg-light text-dark border me-1"><?= esc($st['category_code']) ?></span>
                                    <strong><?= esc($st['sub_category']) ?></strong>
                                    <span class="text-muted">(<?= esc($st['attempts_count']) ?>)</span>
                                </span>
                                <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                    <span class="fw-bold text-<?= $barColor ?>"><?= $pct ?>%</span>
                                    <a href="<?= esc($trainUrl) ?>" class="btn btn-xs btn-outline-<?= $canTrain ? 'primary' : 'warning' ?> py-0 px-2" style="font-size: 0.72rem;">
                                        <?= $canTrain ? 'Latih' : '<i class="bi bi-lock-fill"></i> Buka' ?>
                                    </a>
                                </div>
                            </div>
                            <div class="progress rounded-pill" style="height: 7px;">
                                <div class="progress-bar rounded-pill bg-<?= $barColor ?>" style="width: <?= $pct ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <div class="card-footer bg-light border-top d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 px-4">
                <a href="<?= site_url('latihan/review?mode=wrong') ?>" class="btn btn-sm btn-outline-danger flex-fill" title="<?= ! empty($reviewCounts['is_tiu_filtered']) ? 'Akun gratis memfilter review khusus soal TIU' : 'Ulangi seluruh soal salah' ?>">
                    <i class="bi bi-arrow-repeat me-1"></i> Soal Salah (<?= esc($reviewCounts['wrong_count']) ?>)<?= ! empty($reviewCounts['is_tiu_filtered']) ? ' TIU' : '' ?>
                </a>
                <a href="<?= site_url('latihan/review?mode=bookmark') ?>" class="btn btn-sm btn-outline-warning text-dark flex-fill">
                    <i class="bi bi-bookmark-star-fill me-1"></i> Tersimpan (<?= esc($reviewCounts['bookmark_count']) ?>)
                </a>
                <a href="<?= site_url('latihan/review?mode=history') ?>" class="btn btn-sm btn-outline-primary flex-fill">
                    <i class="bi bi-clock-history me-1"></i> Histori Pembahasan
                </a>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100 d-flex flex-column">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0">Paket Try Out Tersedia</h6>
                <a href="<?= site_url('tryout') ?>" class="btn btn-sm btn-outline-primary">Semua Paket</a>
            </div>
            <div class="list-group list-group-flush flex-grow-1">
                <?php if ($activePackages === []): ?>
                    <div class="text-center text-muted py-5 px-4">
                        <i class="bi bi-collection fs-2 d-block mb-2 opacity-50"></i>
                        Belum ada paket Try Out aktif saat ini.
                    </div>
                <?php else: ?>
                    <?php foreach (array_slice($activePackages, 0, 4) as $pkg): ?>
                        <?php
                        $isPremPkg = (($pkg['access_level'] ?? 'free') === 'premium');
                        $isLocked  = $isPremPkg && ! $hasPremium;
                        $inProg    = $inProgressByPackage[(int) $pkg['id']] ?? null;
                        $sched     = $pkg['schedule'] ?? ['status' => 'open'];
                        ?>
                        <div class="list-group-item d-flex justify-content-between align-items-center py-3 px-4 border-light gap-2">
                            <div class="me-2 min-width-0">
                                <div class="fw-semibold text-dark d-flex flex-wrap align-items-center gap-1">
                                    <span><?= esc($pkg['title']) ?></span>
                                    <?php if ($isPremPkg): ?>
                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                            <i class="bi bi-<?= $isLocked ? 'lock-fill' : 'gem' ?> me-1"></i>Premium
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-success-subtle text-success-emphasis">Gratis</span>
                                    <?php endif; ?>
                                    <?php if ($sched['status'] === 'upcoming'): ?>
                                        <span class="badge bg-info-subtle text-info-emphasis">
                                            <i class="bi bi-calendar-event me-1"></i><?= esc(date('d M H:i', strtotime((string) $sched['starts_at']))) ?> WIB
                                        </span>
                                    <?php elseif ($sched['status'] === 'ended'): ?>
                                        <span class="badge bg-secondary-subtle text-secondary-emphasis">Event Selesai</span>
                                    <?php endif; ?>
                                </div>
                                <small class="text-muted">
                                    <i class="bi bi-clock me-1"></i><?= esc($pkg['duration_minutes']) ?> menit &bull; <?= esc($pkg['total_questions']) ?> soal
                                </small>
                            </div>
                            <div class="flex-shrink-0">
                                <?php if ($isLocked): ?>
                                    <a href="<?= site_url('upgrade') ?>" class="btn btn-sm btn-warning px-3 fw-semibold">Buka</a>
                                <?php elseif ($inProg !== null): ?>
                                    <a href="<?= site_url('exam/take/' . $inProg['id']) ?>" class="btn btn-sm btn-warning px-3 fw-semibold">Lanjutkan</a>
                                <?php elseif ($sched['status'] !== 'open'): ?>
                                    <button type="button" class="btn btn-sm btn-light border px-3" disabled>
                                        <?= $sched['status'] === 'upcoming' ? 'Terjadwal' : 'Ditutup' ?>
                                    </button>
                                <?php else: ?>
                                    <form action="<?= site_url('exam/start/' . $pkg['id']) ?>" method="post" class="m-0"
                                          data-confirm="Timer simulasi <?= esc($pkg['duration_minutes']) ?> menit akan langsung berjalan setelah dimulai. Lanjutkan?"
                                          data-confirm-title="Mulai <?= esc($pkg['title']) ?>?"
                                          data-confirm-btn="Ya, Mulai"
                                          data-confirm-icon="bi-stopwatch-fill">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-primary px-3">Mulai</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <?php if (! $hasPremium): ?>
                <div class="card-footer border-top d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 px-4" style="background: #f0fdfa;">
                    <small class="text-dark">
                        <i class="bi bi-gem text-warning me-1"></i>
                        Buka <strong><?= esc($premiumCount) ?>+ Paket Premium</strong> sekali bayar <strong>Rp<?= number_format($upgradePrice, 0, ',', '.') ?></strong> (Lifetime)
                    </small>
                    <a href="<?= site_url('upgrade') ?>" class="btn btn-sm btn-warning fw-bold">Upgrade Sekarang</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($adminStats !== null): ?>
<div class="card mb-4">
    <div class="card-header fw-bold">Statistik Sistem (Administrator)</div>
    <div class="card-body p-4">
        <div class="row text-center g-3">
            <div class="col-6 col-md-2"><div class="p-3 bg-light rounded-3"><div class="fs-4 fw-bold text-primary"><?= esc($adminStats['total_users']) ?></div><div class="small text-muted">Peserta</div></div></div>
            <div class="col-6 col-md-2"><div class="p-3 bg-light rounded-3"><div class="fs-4 fw-bold text-primary"><?= esc($adminStats['total_materials']) ?></div><div class="small text-muted">Materi</div></div></div>
            <div class="col-6 col-md-3"><div class="p-3 bg-light rounded-3"><div class="fs-4 fw-bold text-primary"><?= esc($adminStats['total_questions']) ?></div><div class="small text-muted">Soal Aktif</div></div></div>
            <div class="col-6 col-md-2"><div class="p-3 bg-light rounded-3"><div class="fs-4 fw-bold text-primary"><?= esc($adminStats['total_packages']) ?></div><div class="small text-muted">Paket Try Out</div></div></div>
            <div class="col-12 col-md-3"><div class="p-3 bg-light rounded-3"><div class="fs-4 fw-bold text-primary"><?= esc($adminStats['total_attempts']) ?></div><div class="small text-muted">Total Pengerjaan</div></div></div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Riwayat Terbaru -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0">Riwayat Try Out SKD Terbaru</h6>
        <a href="<?= site_url('tryout') ?>" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Paket</th>
                    <th>Status</th>
                    <th>TWK</th>
                    <th>TIU</th>
                    <th>TKP</th>
                    <th>Total</th>
                    <th>Kelulusan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($recentAttempts === []): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">Belum ada riwayat simulasi Try Out SKD.</td></tr>
                <?php else: ?>
                    <?php foreach ($recentAttempts as $attempt): ?>
                        <?php $stMeta = $statusLabelMap[$attempt['status']] ?? ['text' => $attempt['status'], 'class' => 'bg-secondary-subtle text-secondary-emphasis']; ?>
                        <tr>
                            <td class="fw-semibold"><?= esc($attempt['package_title']) ?></td>
                            <td>
                                <span class="badge rounded-pill <?= esc($stMeta['class']) ?>">
                                    <?= esc($stMeta['text']) ?>
                                </span>
                            </td>
                            <td><?= esc($attempt['twk_score']) ?></td>
                            <td><?= esc($attempt['tiu_score']) ?></td>
                            <td><?= esc($attempt['tkp_score']) ?></td>
                            <td class="fw-bold text-primary"><?= esc($attempt['total_score']) ?></td>
                            <td>
                                <?php if ($attempt['status'] === 'in_progress'): ?>
                                    <span class="text-muted small">-</span>
                                <?php elseif ((int) $attempt['is_passed'] === 1): ?>
                                    <span class="badge rounded-pill bg-success-subtle text-success-emphasis">Lulus PG</span>
                                <?php else: ?>
                                    <span class="badge rounded-pill bg-danger-subtle text-danger-emphasis">Belum Lulus</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($attempt['status'] === 'in_progress'): ?>
                                    <a href="<?= site_url('exam/take/' . $attempt['id']) ?>" class="btn btn-sm btn-warning">Lanjutkan</a>
                                <?php else: ?>
                                    <a href="<?= site_url('exam/' . $attempt['id'] . '/result') ?>" class="btn btn-sm btn-outline-primary">Hasil &amp; Pembahasan</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<?php if ($trendChart['labels'] !== [] || ($kpis['total_attempts'] ?? 0) > 0): ?>
<script src="<?= base_url('assets/js/chart.umd.min.js') ?>"></script>
<?php endif; ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const countdownEl = document.getElementById('dashActiveCountdown');
    if (countdownEl) {
        let secs = Math.max(0, parseInt(countdownEl.dataset.remaining || '0', 10));
        const renderTimer = () => {
            const h = String(Math.floor(secs / 3600)).padStart(2, '0');
            const m = String(Math.floor((secs % 3600) / 60)).padStart(2, '0');
            const s = String(secs % 60).padStart(2, '0');
            countdownEl.textContent = `${h}:${m}:${s}`;
        };
        renderTimer();
        if (window._cpnsDashCountdownTimer) {
            clearInterval(window._cpnsDashCountdownTimer);
        }
        window._cpnsDashCountdownTimer = setInterval(() => {
            if (!countdownEl.isConnected) {
                clearInterval(window._cpnsDashCountdownTimer);
                return;
            }
            if (secs > 0) {
                secs--;
                renderTimer();
            }
        }, 1000);
    }

    const ctx = document.getElementById('scoreTrendChart');
    if (!ctx) return;

    if (typeof Chart === 'undefined') {
        ctx.classList.add('d-none');
        document.getElementById('scoreTrendFallback')?.classList.remove('d-none');
        return;
    }

    if (window._cpnsTrendChart && typeof window._cpnsTrendChart.destroy === 'function') {
        window._cpnsTrendChart.destroy();
    }

    window._cpnsTrendChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($trendChart['labels'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
            datasets: [
                {
                    label: 'TWK',
                    data: <?= json_encode($trendChart['twk'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    backgroundColor: '#0d9488',
                    borderRadius: 8,
                    borderSkipped: false,
                    barPercentage: 0.7,
                    categoryPercentage: 0.6
                },
                {
                    label: 'TIU',
                    data: <?= json_encode($trendChart['tiu'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    backgroundColor: '#3b82f6',
                    borderRadius: 8,
                    borderSkipped: false,
                    barPercentage: 0.7,
                    categoryPercentage: 0.6
                },
                {
                    label: 'TKP',
                    data: <?= json_encode($trendChart['tkp'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    backgroundColor: '#f59e0b',
                    borderRadius: 8,
                    borderSkipped: false,
                    barPercentage: 0.7,
                    categoryPercentage: 0.6
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'top', labels: { usePointStyle: true, padding: 18 } }
            },
            scales: {
                x: { grid: { display: false } },
                y: { beginAtZero: true, grid: { borderDash: [4, 4], color: 'rgba(15, 23, 42, 0.06)' } }
            }
        }
    });

    const radarCtx = document.getElementById('skdRadarChart');
    if (radarCtx && typeof Chart !== 'undefined') {
        if (window._cpnsRadarChart && typeof window._cpnsRadarChart.destroy === 'function') {
            window._cpnsRadarChart.destroy();
        }
        const avgTwkPct = Math.min(100, Math.round((<?= json_encode((float) $kpis['avg_twk']) ?> / 150) * 100));
        const avgTiuPct = Math.min(100, Math.round((<?= json_encode((float) $kpis['avg_tiu']) ?> / 175) * 100));
        const avgTkpPct = Math.min(100, Math.round((<?= json_encode((float) $kpis['avg_tkp']) ?> / 225) * 100));
        window._cpnsRadarChart = new Chart(radarCtx, {
            type: 'radar',
            data: {
                labels: ['TWK (% Maks)', 'TIU (% Maks)', 'TKP (% Maks)'],
                datasets: [
                    {
                        label: 'Rata-rata Anda',
                        data: [avgTwkPct, avgTiuPct, avgTkpPct],
                        backgroundColor: 'rgba(13, 148, 136, 0.20)',
                        borderColor: '#0d9488',
                        pointBackgroundColor: '#0d9488',
                        borderWidth: 2
                    },
                    {
                        label: 'Ambang Batas BKN',
                        data: [43, 46, 74],
                        backgroundColor: 'rgba(245, 158, 11, 0.12)',
                        borderColor: '#f59e0b',
                        borderDash: [4, 4],
                        pointBackgroundColor: '#f59e0b',
                        borderWidth: 1.5
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } }
                },
                scales: {
                    r: {
                        min: 0,
                        max: 100,
                        ticks: { display: false, stepSize: 25 },
                        pointLabels: { font: { size: 11, weight: '600' } }
                    }
                }
            }
        });
    }
});
</script>
<?= $this->endSection() ?>
