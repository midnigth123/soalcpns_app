<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$kpis          = $analytics['kpis'];
$trendChart    = $analytics['trendChart'];
$subTopics     = $analytics['subTopicStats'];
$latestAttempt = $analytics['latestAttempt'];
?>

<!-- Hero Welcome Card -->
<div class="card hero-cpns mb-4 text-white">
    <div class="card-body p-4 p-lg-5 d-flex flex-wrap justify-content-between align-items-center gap-4">
        <div style="max-width: 640px;">
            <span class="badge rounded-pill text-white border border-white border-opacity-25 px-3 py-2 mb-3" style="background: rgba(255, 255, 255, 0.16);">
                <i class="bi bi-stars text-warning me-1"></i> Persiapan Seleksi Kompetensi Dasar (SKD)
            </span>
            <h2 class="fw-bold mb-2">Selamat Datang, <?= esc($user['name'] ?? session()->get('user_name')) ?>!</h2>
            <p class="mb-4 text-white-50">
                <?php if (! empty($user['target_instansi'])): ?>
                    Target Instansi: <strong class="text-white"><?= esc($user['target_instansi']) ?></strong> &bull;
                <?php endif; ?>
                Pantau progres belajar, analisis topik terlemah, dan tingkatkan skor CAT Anda menuju passing grade.
            </p>
            <div class="d-flex gap-2 flex-wrap">
                <a href="<?= site_url('tryout') ?>" class="btn btn-warning fw-bold px-4 py-2">
                    <i class="bi bi-play-circle-fill me-1"></i> Mulai Try Out CAT
                </a>
                <a href="<?= site_url('latihan') ?>" class="btn btn-outline-light px-3 py-2">
                    <i class="bi bi-lightning-charge me-1"></i> Latihan Sub-Materi
                </a>
            </div>
        </div>

        <div class="d-flex gap-3 flex-wrap w-100 w-lg-auto">
            <div class="hero-stat-glass text-center flex-fill" style="min-width: 120px;">
                <div class="small text-white-50">Skor Tertinggi</div>
                <div class="fs-2 fw-bold font-mono-timer text-warning"><?= esc($kpis['highest_total']) ?></div>
                <div style="font-size: 0.72rem;" class="text-white-50">Dari <?= esc($kpis['total_attempts']) ?>x Try Out</div>
            </div>
            <div class="hero-stat-glass text-center flex-fill" style="min-width: 120px;">
                <div class="small text-white-50">Lulus PG</div>
                <div class="fs-2 fw-bold font-mono-timer"><?= esc($kpis['pass_rate']) ?>%</div>
                <div style="font-size: 0.72rem;" class="text-white-50"><?= esc($kpis['passed_count']) ?>x Memenuhi PG</div>
            </div>
        </div>
    </div>
</div>

<!-- 4 KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card card-hover h-100">
            <div class="card-body p-3 p-lg-4 d-flex align-items-center gap-3">
                <div class="stat-icon-box" style="background: rgba(79,70,229,0.12); color: #4f46e5;">
                    <i class="bi bi-check2-circle"></i>
                </div>
                <div>
                    <div class="text-muted small fw-medium">Try Out Selesai</div>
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
                    <div class="text-muted small fw-medium">Rata-rata Skor</div>
                    <div class="fs-4 fw-bold lh-sm my-1"><?= esc($kpis['avg_total']) ?></div>
                    <div class="small text-muted">Tertinggi: <strong class="text-dark"><?= esc($kpis['highest_total']) ?></strong></div>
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
                    <i class="bi bi-lightning-fill"></i>
                </div>
                <div>
                    <div class="text-muted small fw-medium">Latihan Terjawab</div>
                    <div class="fs-4 fw-bold lh-sm my-1"><?= esc($kpis['practice_count']) ?></div>
                    <a href="<?= site_url('latihan') ?>" class="small text-decoration-none fw-semibold">Asah topik &rarr;</a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Grafik Tren Skor + Passing Grade & Progres Materi -->
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="fw-bold mb-0">Grafik Perkembangan Skor SKD</h6>
                    <small class="text-muted">Perbandingan TWK, TIU, dan TKP dari riwayat try out selesai</small>
                </div>
                <a href="<?= site_url('ranking') ?>" class="btn btn-sm btn-outline-primary">Ranking &amp; Statistik</a>
            </div>
            <div class="card-body p-4">
                <?php if ($trendChart['labels'] === []): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-bar-chart fs-1 d-block mb-2 opacity-50"></i>
                        Belum ada data grafik. Selesaikan minimal 1 paket Try Out untuk melihat tren skor Anda.
                    </div>
                <?php else: ?>
                    <div style="position: relative; height: 260px;">
                        <canvas id="scoreTrendChart"></canvas>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header">
                <h6 class="fw-bold mb-0">Target Passing Grade &amp; Materi</h6>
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
                    <?php foreach ($categories as $cat): ?>
                        <?php
                        $code     = strtoupper((string) $cat['code']);
                        $pg       = (int) $cat['passing_grade'];
                        $avgVal   = (float) ($avgByCode[$code] ?? 0);
                        $maxScale = $maxTargets[$code] ?? 200;
                        $pct      = min(100, (int) round(($avgVal / max(1, $maxScale)) * 100));
                        $isMet    = $avgVal >= $pg && $kpis['total_attempts'] > 0;
                        ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="fw-semibold"><?= esc($code) ?> <span class="text-muted">(PG: <?= esc($pg) ?>)</span></span>
                                <span class="fw-bold <?= $isMet ? 'text-success' : 'text-dark' ?>">Rata-rata: <?= esc($avgVal) ?></span>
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

<!-- Analisis Sub-Materi + Paket Try Out Siap Dikerjakan -->
<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="fw-bold mb-0">Analisis Kekuatan &amp; Kelemahan Sub-Materi</h6>
                    <small class="text-muted">Urutan topik dari akurasi terendah ke tertinggi</small>
                </div>
                <a href="<?= site_url('latihan') ?>" class="btn btn-sm btn-outline-primary">Latihan Topik</a>
            </div>
            <div class="card-body p-4">
                <?php if ($subTopics === []): ?>
                    <p class="text-muted text-center py-4 mb-0">Kerjakan Try Out atau Latihan Soal untuk melihat analisis topik terlemah Anda.</p>
                <?php else: ?>
                    <?php foreach (array_slice($subTopics, 0, 6) as $st): ?>
                        <?php
                        $pct      = (int) $st['accuracy_pct'];
                        $barColor = $pct >= 75 ? 'success' : ($pct >= 50 ? 'warning' : 'danger');
                        ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between small mb-1">
                                <span>
                                    <span class="badge bg-light text-dark border me-1"><?= esc($st['category_code']) ?></span>
                                    <strong><?= esc($st['sub_category']) ?></strong>
                                    <span class="text-muted">(<?= esc($st['attempts_count']) ?> soal)</span>
                                </span>
                                <span class="fw-bold text-<?= $barColor ?>"><?= $pct ?>%</span>
                            </div>
                            <div class="progress rounded-pill" style="height: 7px;">
                                <div class="progress-bar rounded-pill bg-<?= $barColor ?>" style="width: <?= $pct ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0">Paket Try Out Tersedia</h6>
                <a href="<?= site_url('tryout') ?>" class="btn btn-sm btn-outline-primary">Semua Paket</a>
            </div>
            <div class="list-group list-group-flush">
                <?php foreach (array_slice($activePackages, 0, 4) as $pkg): ?>
                    <?php
                    $isPremPkg = (($pkg['access_level'] ?? 'free') === 'premium');
                    $isLocked  = $isPremPkg && ! $hasPremium;
                    ?>
                    <div class="list-group-item d-flex justify-content-between align-items-center py-3 px-4 border-light">
                        <div class="me-3">
                            <div class="fw-semibold text-dark">
                                <?= esc($pkg['title']) ?>
                                <?php if ($isPremPkg): ?>
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle ms-1">
                                        <i class="bi bi-<?= $isLocked ? 'lock-fill' : 'gem' ?> me-1"></i>Premium
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-success-subtle text-success-emphasis ms-1">Gratis</span>
                                <?php endif; ?>
                            </div>
                            <small class="text-muted">
                                <i class="bi bi-clock me-1"></i><?= esc($pkg['duration_minutes']) ?> menit &bull; <?= esc($pkg['total_questions']) ?> soal
                            </small>
                        </div>
                        <?php if ($isLocked): ?>
                            <a href="<?= site_url('upgrade') ?>" class="btn btn-sm btn-warning px-3 fw-semibold">Buka</a>
                        <?php else: ?>
                            <form action="<?= site_url('exam/start/' . $pkg['id']) ?>" method="post" class="m-0">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-primary px-3">Mulai</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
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
        <h6 class="fw-bold mb-0">Riwayat Try Out Terbaru</h6>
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
                    <tr><td colspan="8" class="text-center text-muted py-4">Belum ada riwayat simulasi try out.</td></tr>
                <?php else: ?>
                    <?php foreach ($recentAttempts as $attempt): ?>
                        <tr>
                            <td class="fw-semibold"><?= esc($attempt['package_title']) ?></td>
                            <td>
                                <span class="badge rounded-pill bg-<?= $attempt['status'] === 'in_progress' ? 'warning-subtle text-warning-emphasis' : 'secondary-subtle text-secondary-emphasis' ?>">
                                    <?= esc($attempt['status']) ?>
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
<?php if ($trendChart['labels'] !== []): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const ctx = document.getElementById('scoreTrendChart');
    if (!ctx) return;

    new Chart(ctx, {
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
});
</script>
<?php endif; ?>
<?= $this->endSection() ?>
