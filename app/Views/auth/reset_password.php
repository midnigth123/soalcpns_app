<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="auth-bg w-100">
    <div class="card border-0 shadow-lg rounded-4 position-relative z-1 mx-auto" style="max-width: 460px; width: 100%;">
        <div class="card-body p-4 p-md-5">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <a href="<?= site_url('login') ?>" class="small text-muted text-decoration-none">
                    <i class="bi bi-arrow-left me-1"></i> Kembali ke Login
                </a>
                <img src="<?= base_url('assets/img/cpns-icon.svg') ?>" alt="CAT CPNS" width="32" height="32">
            </div>

            <h4 class="fw-bold mb-1">Buat Kata Sandi Baru</h4>
            <p class="text-muted small mb-4">Masukkan kata sandi baru minimal 6 karakter untuk akun Anda.</p>

            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-danger small border-0 rounded-3"><?= esc(session()->getFlashdata('error')) ?></div>
            <?php endif; ?>
            <?php if (is_array(session()->getFlashdata('errors'))): ?>
                <div class="alert alert-danger small border-0 rounded-3">
                    <ul class="mb-0 ps-3">
                        <?php foreach (session()->getFlashdata('errors') as $err): ?>
                            <li><?= esc($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form action="<?= site_url('reset-password/' . urlencode($token)) ?>" method="post">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">Kata Sandi Baru</label>
                    <input type="password" name="password" class="form-control" minlength="6" maxlength="100" required autofocus>
                </div>
                <div class="mb-4">
                    <label class="form-label small fw-semibold text-secondary">Konfirmasi Kata Sandi Baru</label>
                    <input type="password" name="password_confirm" class="form-control" minlength="6" maxlength="100" required>
                </div>
                <button type="submit" class="btn btn-primary w-100 py-2">
                    Simpan Kata Sandi Baru <i class="bi bi-check2-circle ms-1"></i>
                </button>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
