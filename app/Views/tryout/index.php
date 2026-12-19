<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h3 class="fw-bold mb-1">Simulasi &amp; Try Out CAT CPNS</h3>
        <p class="text-muted mb-0">
            <?php if ($hasPremium): ?>
                Akun Anda berstatus <strong>Premium</strong> &mdash; seluruh paket Try Out SKD terbuka penuh.
            <?php else: ?>
                Akun <strong>Gratis</strong> dapat mengakses latihan khusus TIU. Upgrade ke Premium untuk membuka seluruh Try Out SKD lengkap.
            <?php endif; ?>
        </p>
    </div>
    <?php if (! $hasPremium): ?>
        <a href="<?= site_url('upgrade') ?>" class="btn btn-warning fw-bold">
            <i class="bi bi-gem me-1"></i> Upgrade ke Premium
        </a>
    <?php endif; ?>
</div>

<div class="row g-3 mb-5">
    <?php foreach ($packages as $pkg): ?>
        <?php
        $composition  = json_decode((string) ($pkg['composition_rules'] ?? ''), true);
        $active       = $inProgressByPackage[(int) $pkg['id']] ?? null;
        $isPremiumPkg = (($pkg['access_level'] ?? 'free') === 'premium');
        $isLocked     = $isPremiumPkg && ! $hasPremium;
        $sched        = $pkg['schedule'] ?? ['status' => 'open'];
        ?>
        <div class="col-md-6">
            <div class="card card-hover h-100 <?= $isLocked ? 'border-warning-subtle' : '' ?>">
                <div class="card-body p-4 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-center mb-3 gap-2">
                        <div class="d-flex gap-2 align-items-center flex-wrap">
                            <span class="badge rounded-pill bg-<?= $pkg['package_type'] === 'tryout_akbar' ? 'primary-subtle text-primary-emphasis' : 'info-subtle text-info-emphasis' ?> px-3 py-2">
                                <?= $pkg['package_type'] === 'tryout_akbar' ? 'Try Out SKD Lengkap' : 'Latihan ' . esc($pkg['category_code'] ?? '') ?>
                            </span>
                            <?php if ($isPremiumPkg): ?>
                                <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle px-3 py-2">
                                    <i class="bi bi-<?= $isLocked ? 'lock-fill' : 'gem' ?> me-1"></i> PREMIUM
                                </span>
                            <?php else: ?>
                                <span class="badge rounded-pill bg-success-subtle text-success-emphasis px-3 py-2">
                                    GRATIS
                                </span>
                            <?php endif; ?>
                            <?php if ($sched['status'] === 'upcoming'): ?>
                                <span class="badge rounded-pill bg-info-subtle text-info-emphasis px-3 py-2">
                                    <i class="bi bi-calendar-event me-1"></i> Dibuka <?= esc(date('d M H:i', strtotime((string) $sched['starts_at']))) ?> WIB
                                </span>
                            <?php elseif ($sched['status'] === 'ended'): ?>
                                <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis px-3 py-2">
                                    Event Selesai
                                </span>
                            <?php endif; ?>
                        </div>
                        <span class="small text-muted fw-medium">
                            <i class="bi bi-clock me-1"></i><?= esc($pkg['duration_minutes']) ?> Menit &bull; <?= esc($pkg['total_questions']) ?> Soal
                        </span>
                    </div>

                    <h5 class="fw-bold mb-2">
                        <?= esc($pkg['title']) ?>
                        <?php if (! empty($pkg['is_featured'])): ?>
                            <span class="badge bg-warning text-dark ms-1">Unggulan</span>
                        <?php endif; ?>
                    </h5>
                    <p class="text-muted small flex-grow-1 mb-3"><?= esc($pkg['description']) ?></p>

                    <?php if (is_array($composition)): ?>
                        <div class="mb-3 d-flex gap-2 flex-wrap">
                            <?php foreach ($composition as $code => $count): ?>
                                <?php if ((int) $count > 0): ?>
                                    <span class="badge bg-light text-dark border rounded-pill px-3 py-1"><?= esc($code) ?>: <?= esc($count) ?> soal</span>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="d-flex gap-2 pt-2">
                        <?php if ($isLocked): ?>
                            <a href="<?= site_url('upgrade') ?>" class="btn btn-warning w-100 fw-bold">
                                <i class="bi bi-lock-fill me-1"></i> Terkunci &mdash; Buka Akses Premium
                            </a>
                        <?php elseif ($active === null && $sched['status'] !== 'open'): ?>
                            <button type="button" class="btn btn-light border w-100 fw-semibold" disabled>
                                <i class="bi bi-calendar-x me-1"></i>
                                <?= $sched['status'] === 'upcoming' ? 'Dibuka ' . esc(date('d M Y H:i', strtotime((string) $sched['starts_at']))) . ' WIB' : 'Jadwal Event Berakhir' ?>
                            </button>
                        <?php else: ?>
                            <form action="<?= site_url('exam/start/' . $pkg['id']) ?>" method="post" class="flex-grow-1"
                                  <?php if ($active === null): ?>
                                      data-confirm="Waktu pengerjaan <?= esc($pkg['duration_minutes']) ?> menit akan langsung berjalan dan jawaban tersimpan otomatis."
                                      data-confirm-title="Mulai <?= esc($pkg['title']) ?>?"
                                      data-confirm-btn="Ya, Mulai Simulasi"
                                      data-confirm-variant="primary"
                                      data-confirm-icon="bi-stopwatch-fill"
                                  <?php endif; ?>>
                                <?= csrf_field() ?>
                                <?php if ($active !== null): ?>
                                    <button type="submit" class="btn btn-warning w-100 fw-semibold">
                                        <i class="bi bi-play-fill me-1"></i> Lanjutkan Sesi Berjalan
                                    </button>
                                <?php else: ?>
                                    <button type="submit" class="btn btn-primary w-100 fw-semibold">
                                        <i class="bi bi-pencil-square me-1"></i> Mulai Simulasi CAT
                                    </button>
                                <?php endif; ?>
                            </form>
                        <?php endif; ?>
                        <a href="<?= site_url('ranking?package_id=' . $pkg['id']) ?>" class="btn btn-light border" title="Lihat Peringkat Paket">
                            <i class="bi bi-trophy text-warning"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<h5 class="fw-bold mb-3">Riwayat Pengerjaan Anda</h5>
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Paket</th>
                    <th>Waktu Mulai</th>
                    <th>Status</th>
                    <th>TWK</th>
                    <th>TIU</th>
                    <th>TKP</th>
                    <th>Total</th>
                    <th>Hasil</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($history === []): ?>
                    <tr><td colspan="9" class="text-center text-muted py-4">Belum ada riwayat try out.</td></tr>
                <?php else: ?>
                    <?php foreach ($history as $item): ?>
                        <tr>
                            <td class="fw-semibold"><?= esc($item['package_title']) ?></td>
                            <td class="small text-muted"><?= esc($item['started_at']) ?></td>
                            <td>
                                <span class="badge rounded-pill bg-<?= $item['status'] === 'in_progress' ? 'warning-subtle text-warning-emphasis' : 'secondary-subtle text-secondary-emphasis' ?>">
                                    <?= esc($item['status']) ?>
                                </span>
                            </td>
                            <td><?= esc($item['twk_score']) ?></td>
                            <td><?= esc($item['tiu_score']) ?></td>
                            <td><?= esc($item['tkp_score']) ?></td>
                            <td class="fw-bold text-primary"><?= esc($item['total_score']) ?></td>
                            <td>
                                <?php if ($item['status'] === 'in_progress'): ?>
                                    <span class="text-muted small">-</span>
                                <?php elseif ((int) $item['is_passed'] === 1): ?>
                                    <span class="badge rounded-pill bg-success-subtle text-success-emphasis">Lulus PG</span>
                                <?php else: ?>
                                    <span class="badge rounded-pill bg-danger-subtle text-danger-emphasis">Tidak Lulus PG</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($item['status'] === 'in_progress'): ?>
                                    <a href="<?= site_url('exam/take/' . $item['id']) ?>" class="btn btn-sm btn-warning">Lanjutkan</a>
                                <?php else: ?>
                                    <a href="<?= site_url('exam/' . $item['id'] . '/result') ?>" class="btn btn-sm btn-outline-primary">Pembahasan</a>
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
