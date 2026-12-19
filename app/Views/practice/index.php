<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h3 class="fw-bold mb-1">Latihan Soal Per Sub-Materi</h3>
        <p class="text-muted mb-0">
            <?php if ($hasPremium): ?>
                Pilih paket latihan materi TWK, TIU, atau TKP untuk dikerjakan langsung dengan simulasi CAT, timer, dan pembahasan lengkap.
            <?php else: ?>
                Akun <strong>Gratis</strong> dapat mencoba latihan gratis yang tersedia. Upgrade ke Premium untuk membuka seluruh bank soal latihan TWK, TIU, &amp; TKP.
            <?php endif; ?>
        </p>
    </div>
    <?php if (! $hasPremium): ?>
        <a href="<?= site_url('upgrade') ?>" class="btn btn-warning fw-bold btn-sm">
            <i class="bi bi-gem me-1"></i> Upgrade ke Premium
        </a>
    <?php endif; ?>
</div>

<!-- Pintasan Bank Kesalahan & Bookmark Soal -->
<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card card-hover border-danger-subtle h-100">
            <div class="card-body p-3 p-lg-4 d-flex justify-content-between align-items-center gap-3">
                <div>
                    <div class="fw-bold text-dark"><i class="bi bi-arrow-repeat text-danger me-1"></i> Bank Kesalahan (Ulangi Soal Salah)</div>
                    <div class="small text-muted">
                        <?= esc($wrongCount ?? 0) ?> soal yang pernah salah atau belum optimal siap dilatih ulang.
                    </div>
                </div>
                <a href="<?= site_url('latihan/review?mode=wrong') ?>" class="btn btn-sm btn-outline-danger flex-shrink-0">
                    Mulai Review &rarr;
                </a>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card card-hover border-warning-subtle h-100">
            <div class="card-body p-3 p-lg-4 d-flex justify-content-between align-items-center gap-3">
                <div>
                    <div class="fw-bold text-dark"><i class="bi bi-bookmark-star-fill text-warning me-1"></i> Soal Tersimpan (Bookmark)</div>
                    <div class="small text-muted">
                        <?= esc($bookmarkCount ?? 0) ?> soal sulit yang Anda tandai untuk diulang kembali.
                    </div>
                </div>
                <a href="<?= site_url('latihan/review?mode=bookmark') ?>" class="btn btn-sm btn-outline-warning text-dark flex-shrink-0">
                    Buka Bookmark &rarr;
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Filter Kategori Cepat -->
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
    <div class="d-flex flex-wrap gap-2" id="practiceCatFilter">
        <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 filter-cat-btn active" data-cat="ALL">Semua Paket (<?= count($packages) ?>)</button>
        <?php foreach (['TWK', 'TIU', 'TKP'] as $catCode): ?>
            <?php $catCount = count(array_filter($packages, static fn (array $p): bool => strtoupper((string) ($p['category_code'] ?? '')) === $catCode)); ?>
            <?php if ($catCount > 0): ?>
                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 filter-cat-btn" data-cat="<?= esc($catCode) ?>">
                    <?= esc($catCode) ?> (<?= $catCount ?>)
                </button>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
</div>

<!-- Daftar Paket Latihan Sub-Materi (CAT Mode seperti Try Out) -->
<?php if ($packages === []): ?>
    <div class="card mb-5">
        <div class="card-body p-5 text-center text-muted">
            <i class="bi bi-journal-text fs-1 d-block mb-2 opacity-50"></i>
            Belum ada paket latihan sub-materi yang tersedia saat ini.
        </div>
    </div>
<?php else: ?>
<div class="row g-3 mb-5" id="practicePackagesGrid">
    <?php foreach ($packages as $pkg): ?>
        <?php
        $composition  = json_decode((string) ($pkg['composition_rules'] ?? ''), true);
        $active       = $inProgressByPackage[(int) $pkg['id']] ?? null;
        $isPremiumPkg = (($pkg['access_level'] ?? 'free') === 'premium');
        $isLocked     = $isPremiumPkg && ! $hasPremium;
        $catCode      = strtoupper((string) ($pkg['category_code'] ?? 'UMUM'));
        ?>
        <div class="col-md-6 practice-pkg-item" data-cat="<?= esc($catCode) ?>">
            <div class="card card-hover h-100 <?= $isLocked ? 'border-warning-subtle' : '' ?>">
                <div class="card-body p-4 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-center mb-3 gap-2">
                        <div class="d-flex gap-2 align-items-center flex-wrap">
                            <span class="badge rounded-pill bg-info-subtle text-info-emphasis px-3 py-2">
                                Latihan <?= esc($catCode) ?>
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
                        </div>
                        <span class="small text-muted fw-medium">
                            <i class="bi bi-clock me-1"></i><?= esc($pkg['duration_minutes']) ?> Menit &bull; <?= esc($pkg['total_questions']) ?> Soal
                        </span>
                    </div>

                    <h5 class="fw-bold mb-2"><?= esc($pkg['title']) ?></h5>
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
                        <?php else: ?>
                            <form action="<?= site_url('exam/start/' . $pkg['id']) ?>" method="post" class="flex-grow-1"
                                  <?php if ($active === null): ?>
                                      data-confirm="Waktu pengerjaan <?= esc($pkg['duration_minutes']) ?> menit akan berjalan dengan mode CAT dan jawaban tersimpan otomatis."
                                      data-confirm-title="Mulai <?= esc($pkg['title']) ?>?"
                                      data-confirm-btn="Ya, Mulai Latihan"
                                      data-confirm-variant="primary"
                                      data-confirm-icon="bi-lightning-charge-fill"
                                  <?php endif; ?>>
                                <?= csrf_field() ?>
                                <?php if ($active !== null): ?>
                                    <button type="submit" class="btn btn-warning w-100 fw-semibold">
                                        <i class="bi bi-play-fill me-1"></i> Lanjutkan Sesi Berjalan
                                    </button>
                                <?php else: ?>
                                    <button type="submit" class="btn btn-primary w-100 fw-semibold">
                                        <i class="bi bi-pencil-square me-1"></i> Mulai Latihan CAT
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
<?php endif; ?>

<!-- Riwayat Pengerjaan Latihan Sub-Materi -->
<h5 class="fw-bold mb-3">Riwayat Pengerjaan Latihan Anda</h5>
<div class="card mb-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Paket Latihan</th>
                    <th>Waktu Mulai</th>
                    <th>Status</th>
                    <th>TWK</th>
                    <th>TIU</th>
                    <th>TKP</th>
                    <th>Total</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($history === []): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">Belum ada riwayat pengerjaan latihan sub-materi.</td></tr>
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

<!-- Mode Tambahan: Latihan Acak Cepat Per Topik -->
<?php if ($subCategories !== []): ?>
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <span class="fw-bold">Latihan Acak Cepat per Sub-Topik</span>
            <span class="text-muted small ms-2">(Mode kuis instan 5&ndash;20 soal acak tanpa timer)</span>
        </div>
        <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#quickRandomDrillCollapse" aria-expanded="false">
            <i class="bi bi-sliders me-1"></i> Atur Sesi Acak
        </button>
    </div>
    <div class="collapse" id="quickRandomDrillCollapse">
        <div class="card-body p-4">
            <form action="<?= site_url('latihan/sesi') ?>" method="get" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-secondary">Kategori</label>
                    <select name="category_id" class="form-select">
                        <?php if ($hasPremium): ?>
                            <option value="">Semua Kategori (Campuran)</option>
                        <?php endif; ?>
                        <?php foreach ($categories as $cat): ?>
                            <?php
                            $isTiu    = strtoupper((string) $cat['code']) === 'TIU';
                            $disabled = ! $hasPremium && ! $isTiu;
                            ?>
                            <option value="<?= esc($cat['id']) ?>" <?= $disabled ? 'disabled' : '' ?> <?= (! $hasPremium && $isTiu) ? 'selected' : '' ?>>
                                <?= esc($cat['code']) ?> - <?= esc($cat['name']) ?><?= $disabled ? ' (Premium)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-secondary">Sub-Materi (Opsional)</label>
                    <select name="sub_category" class="form-select">
                        <option value="">Semua Sub-Materi <?= $hasPremium ? '' : 'TIU' ?></option>
                        <?php foreach ($subCategories as $sc): ?>
                            <?php if (! empty($sc['sub_category']) && ($hasPremium || strtoupper((string) $sc['category_code']) === 'TIU')): ?>
                                <option value="<?= esc($sc['sub_category']) ?>">
                                    [<?= esc($sc['category_code']) ?>] <?= esc($sc['sub_category']) ?> (<?= esc($sc['total_questions']) ?> soal)
                                </option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold text-secondary">Jumlah Soal</label>
                    <select name="limit" class="form-select">
                        <option value="5" selected>5 Soal</option>
                        <?php if ($hasPremium): ?>
                            <option value="10">10 Soal</option>
                            <option value="20">20 Soal</option>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-play-fill me-1"></i> Mulai Acak
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const btns = document.querySelectorAll('.filter-cat-btn');
    const items = document.querySelectorAll('.practice-pkg-item');
    if (!btns.length) return;

    btns.forEach((btn) => {
        btn.addEventListener('click', () => {
            const cat = btn.dataset.cat || 'ALL';
            btns.forEach((b) => {
                b.classList.remove('btn-primary', 'active');
                b.classList.add('btn-outline-primary');
            });
            btn.classList.remove('btn-outline-primary');
            btn.classList.add('btn-primary', 'active');

            items.forEach((card) => {
                const show = cat === 'ALL' || card.dataset.cat === cat;
                card.classList.toggle('d-none', !show);
            });
        });
    });
});
</script>
<?= $this->endSection() ?>
