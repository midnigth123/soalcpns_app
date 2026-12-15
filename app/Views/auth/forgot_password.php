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

            <h4 class="fw-bold mb-1">Lupa Kata Sandi?</h4>
            <p class="text-muted small mb-4">Masukkan email terdaftar Anda untuk menerima tautan pemulihan kata sandi.</p>

            <?php if (session()->getFlashdata('success')): ?>
                <div class="alert alert-success small border-0 rounded-3"><?= esc(session()->getFlashdata('success')) ?></div>
            <?php endif; ?>
            <?php if (session()->getFlashdata('info')): ?>
                <div class="alert alert-info small border-0 rounded-3"><?= esc(session()->getFlashdata('info')) ?></div>
            <?php endif; ?>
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

            <?php if (! ($smtpConfigured ?? false)): ?>
                <div class="p-3 rounded-3 bg-light border small text-muted mb-3">
                    <div class="fw-semibold text-dark mb-1"><i class="bi bi-info-circle me-1 text-primary"></i> Layanan Email Belum Aktif</div>
                    Untuk keamanan akun, silakan hubungi Administrator resmi platform dengan menyertakan email terdaftar Anda agar kata sandi dapat di-reset langsung.
                </div>
            <?php else: ?>
                <form action="<?= site_url('forgot-password') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Alamat Email Terdaftar</label>
                        <input type="email" name="email" class="form-control" placeholder="nama@email.com"
                               value="<?= esc((string) old('email', '', false)) ?>" required autofocus>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-2">
                        Kirim Tautan Reset Sandi <i class="bi bi-send ms-1"></i>
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
