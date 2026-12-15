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
<?= $this->endSection() ?>
