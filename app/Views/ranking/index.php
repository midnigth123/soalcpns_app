<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h3 class="fw-bold mb-1">Papan Peringkat &amp; Statistik SKD</h3>
        <p class="text-muted mb-0">Bandingkan skor terbaik Anda dengan peserta lain berdasarkan urutan pemeringkatan BKN.</p>
    </div>
    <form method="get" class="d-flex gap-2">
        <select name="package_id" class="form-select shadow-sm" onchange="this.form.submit()">
            <?php foreach ($packages as $pkg): ?>
                <option value="<?= esc($pkg['id']) ?>" <?= $selectedPackageId === (int) $pkg['id'] ? 'selected' : '' ?>>
                    <?= esc($pkg['title']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </form>
</div>

<!-- Ringkasan Posisi Peserta -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card card-hover h-100">
            <div class="card-body p-4 d-flex align-items-center gap-3">
                <div class="stat-icon-box" style="background: rgba(79,70,229,0.12); color: #4f46e5;">
                    <i class="bi bi-award-fill"></i>
                </div>
                <div>
                    <div class="text-muted small">Peringkat Anda di Paket Ini</div>
                    <h2 class="fw-bold text-primary mb-0 font-mono-timer"><?= $myRank !== null ? '#' . esc($myRank) : '-' ?></h2>
                    <small class="text-muted">Dari <?= esc($totalParticipants ?? count($leaderboard)) ?> peserta selesai</small>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card card-hover h-100">
            <div class="card-body p-4 d-flex align-items-center gap-3">
                <div class="stat-icon-box" style="background: rgba(14,165,233,0.12); color: #0284c7;">
                    <i class="bi bi-calculator-fill"></i>
                </div>
                <div>
                    <div class="text-muted small">Rata-rata Skor Anda</div>
                    <h2 class="fw-bold mb-0 font-mono-timer"><?= esc($analytics['kpis']['avg_total']) ?></h2>
                    <small class="text-muted">TWK <?= esc($analytics['kpis']['avg_twk']) ?> &bull; TIU <?= esc($analytics['kpis']['avg_tiu']) ?> &bull; TKP <?= esc($analytics['kpis']['avg_tkp']) ?></small>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card card-hover h-100">
            <div class="card-body p-4 d-flex align-items-center gap-3">
                <div class="stat-icon-box" style="background: rgba(16,185,129,0.12); color: #059669;">
                    <i class="bi bi-graph-up"></i>
                </div>
                <div>
                    <div class="text-muted small">Skor Tertinggi Anda</div>
                    <h2 class="fw-bold text-success mb-0 font-mono-timer"><?= esc($analytics['kpis']['highest_total']) ?></h2>
                    <small class="text-muted">Kelulusan PG: <?= esc($analytics['kpis']['pass_rate']) ?>%</small>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Tabel Leaderboard -->
<div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span class="fw-bold">
            <i class="bi bi-trophy-fill text-warning me-2"></i>
            Leaderboard: <?= esc($selectedPackage['title'] ?? '-') ?>
        </span>
        <span class="small text-muted">Urutan: Lulus PG &rarr; Total &rarr; TKP &rarr; TIU &rarr; TWK</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th style="width: 75px;">Rank</th>
                    <th>Peserta</th>
                    <th>Instansi Tujuan</th>
                    <th>TWK</th>
                    <th>TIU</th>
                    <th>TKP</th>
                    <th>Total</th>
                    <th>Durasi</th>
                    <th>Status PG</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($leaderboard === []): ?>
                    <tr><td colspan="9" class="text-center text-muted py-4">Belum ada peserta yang menyelesaikan paket ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($leaderboard as $idx => $row): ?>
                        <?php
                        $isMe  = ((int) $row['user_id'] === $currentUserId);
                        $dur   = max(0, (int) ($row['duration_seconds'] ?? 0));
                        $mins  = intdiv($dur, 60);
                        $secs  = $dur % 60;
                        ?>
                        <tr class="<?= $isMe ? 'table-primary' : '' ?>">
                            <td class="fw-bold">
                                <?php if ($idx === 0): ?>
                                    <span class="badge rounded-pill bg-warning text-dark px-2">#1</span>
                                <?php elseif ($idx === 1): ?>
                                    <span class="badge rounded-pill bg-secondary px-2">#2</span>
                                <?php elseif ($idx === 2): ?>
                                    <span class="badge rounded-pill bg-danger-subtle text-danger-emphasis px-2">#3</span>
                                <?php else: ?>
                                    #<?= $idx + 1 ?>
                                <?php endif; ?>
                            </td>
                            <td class="fw-semibold">
                                <?= esc($row['user_name']) ?>
                                <?php if ($isMe): ?>
                                    <span class="badge bg-primary ms-1">Anda</span>
                                <?php endif; ?>
                            </td>
                            <td class="small text-muted"><?= esc($row['target_instansi'] ?: '-') ?></td>
                            <td><?= esc($row['twk_score']) ?></td>
                            <td><?= esc($row['tiu_score']) ?></td>
                            <td><?= esc($row['tkp_score']) ?></td>
                            <td class="fw-bold text-primary"><?= esc($row['total_score']) ?></td>
                            <td class="small text-muted"><?= sprintf('%02dm %02ds', $mins, $secs) ?></td>
                            <td>
                                <?php if ((int) $row['is_passed'] === 1): ?>
                                    <span class="badge rounded-pill bg-success-subtle text-success-emphasis">Lulus PG</span>
                                <?php else: ?>
                                    <span class="badge rounded-pill bg-danger-subtle text-danger-emphasis">Tidak Lulus</span>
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
