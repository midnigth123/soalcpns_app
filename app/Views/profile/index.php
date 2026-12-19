<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="mb-4">
    <h3 class="fw-bold mb-1">Profil Peserta</h3>
    <p class="text-muted mb-0">Kelola informasi akun, instansi tujuan CPNS, dan keamanan kata sandi Anda.</p>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header fw-bold">Informasi Akun &amp; Target Formasi</div>
            <div class="card-body p-4">
                <form action="<?= site_url('profile/update') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Email</label>
                        <input type="email" class="form-control bg-light" value="<?= esc($user['email'] ?? '') ?>" disabled>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Nama Lengkap</label>
                        <input type="text" name="name" class="form-control" value="<?= esc((string) old('name', $user['name'] ?? '', false)) ?>" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label small fw-semibold text-secondary">Target Instansi / Kementerian / Pemda</label>
                        <input type="text" name="target_instansi" class="form-control"
                               placeholder="Misal: Kementerian Keuangan / Pemprov DKI Jakarta"
                               value="<?= esc((string) old('target_instansi', $user['target_instansi'] ?? '', false)) ?>">
                    </div>
                    <button type="submit" class="btn btn-primary px-4">Simpan Profil</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header fw-bold">Keamanan Kata Sandi</div>
            <div class="card-body p-4">
                <form action="<?= site_url('profile/password') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Kata Sandi Saat Ini</label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Kata Sandi Baru</label>
                        <input type="password" name="new_password" class="form-control" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label small fw-semibold text-secondary">Konfirmasi Kata Sandi Baru</label>
                        <input type="password" name="confirm_password" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-outline-primary px-4">Perbarui Kata Sandi</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Program Referral & Afiliasi -->
<div class="card mt-4">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h6 class="fw-bold mb-0"><i class="bi bi-share-fill text-primary me-1"></i> Program Referral &amp; Ajak Teman</h6>
            <small class="text-muted">Bagikan link referral Anda: teman mendapat diskon 10% (maks Rp10.000), dan komisi 10% dicatat otomatis per aktivasi.</small>
        </div>
        <a href="<?= site_url('upgrade#riwayat') ?>" class="btn btn-sm btn-outline-primary">Riwayat Transaksi &amp; Invoice</a>
    </div>
    <div class="card-body p-4">
        <div class="row g-3 align-items-center">
            <div class="col-lg-7">
                <?php if (! empty($referral)): ?>
                    <?php $refLink = site_url('upgrade?ref=' . urlencode((string) $referral['code'])); ?>
                    <div class="small fw-semibold text-secondary mb-1">Kode &amp; Link Referral Anda:</div>
                    <div class="input-group mb-2">
                        <input type="text" class="form-control font-mono-timer bg-light" id="myReferralLinkInput" value="<?= esc($refLink) ?>" readonly>
                        <button type="button" class="btn btn-primary" onclick="navigator.clipboard?.writeText(document.getElementById('myReferralLinkInput').value).then(() => { this.textContent = 'Tersalin!'; setTimeout(() => { this.textContent = 'Salin Link'; }, 1500); });">
                            Salin Link
                        </button>
                    </div>
                    <div class="small text-muted">
                        Kode Voucher: <strong class="text-dark font-mono-timer"><?= esc($referral['code']) ?></strong>
                        &bull; Terpakai: <strong><?= esc($referral['used_count']) ?>x</strong>
                    </div>
                <?php else: ?>
                    <p class="small text-muted mb-3">Aktifkan kode referral unik Anda dengan satu klik untuk mulai membagikan potongan harga ke sesama pejuang CPNS.</p>
                    <form action="<?= site_url('profile/referral/generate') ?>" method="post" class="m-0">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-stars me-1"></i> Buat Kode Referral Saya
                        </button>
                    </form>
                <?php endif; ?>
            </div>
            <div class="col-lg-5">
                <div class="row g-2 text-center">
                    <div class="col-6">
                        <div class="p-3 rounded-3 bg-light border">
                            <div class="small text-muted">Teman Aktivasi</div>
                            <div class="fs-4 fw-bold text-primary font-mono-timer"><?= esc($refStats['total_referred'] ?? 0) ?></div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 rounded-3 bg-light border">
                            <div class="small text-muted">Estimasi Komisi</div>
                            <div class="fs-5 fw-bold text-success font-mono-timer">Rp<?= number_format((int) ($refStats['total_commission'] ?? 0), 0, ',', '.') ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
