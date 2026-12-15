<?php
$initialMode = ($mode ?? 'login') === 'register' ? 'register' : 'login';
$flashSuccess = session()->getFlashdata('success');
$flashError   = session()->getFlashdata('error');
$flashErrors  = session()->getFlashdata('errors');
?>
<div class="auth-bg">
    <div class="auth-shell-card" data-auth-card>
        <!-- Panel Kiri: Showcase Emerald-Teal (Morphing Lembut) -->
        <div class="auth-left-panel">
            <div>
                <div class="d-flex align-items-center gap-3 mb-4">
                    <img src="<?= base_url('assets/img/cpns-icon.svg') ?>" alt="CAT CPNS" width="44" height="44" class="rounded-3 border border-white border-opacity-25">
                    <div>
                        <div class="fw-bold fs-5 lh-1">CAT CPNS</div>
                        <small class="text-white-50">Platform Belajar &amp; Simulasi SKD</small>
                    </div>
                </div>

                <div class="auth-showcase-stage">
                    <!-- Showcase Mode Login -->
                    <div class="auth-showcase-pane <?= $initialMode === 'login' ? 'is-active' : '' ?>" data-showcase="login">
                        <span class="badge rounded-pill text-white border border-white border-opacity-25 px-3 py-2 mb-3" style="background: rgba(255, 255, 255, 0.16);">
                            <i class="bi bi-stars text-warning me-1"></i> Persiapan ASN Terstruktur
                        </span>
                        <h2 class="fw-bold mb-3 lh-sm">Belajar Terarah, Lulus Passing Grade SKD.</h2>
                        <p class="text-white-50 small mb-4">
                            Akses materi TWK, TIU, TKP lengkap beserta simulasi CAT berwaktu dan evaluasi otomatis per sub-materi.
                        </p>

                        <div class="d-grid gap-2">
                            <div class="auth-highlight-item d-flex align-items-center gap-3">
                                <i class="bi bi-stopwatch-fill text-warning fs-5"></i>
                                <div>
                                    <div class="fw-semibold small">Timer &amp; Auto-Save CAT Server</div>
                                    <div class="text-white-50" style="font-size: 0.75rem;">Jawaban tersimpan otomatis tiap klik opsi.</div>
                                </div>
                            </div>
                            <div class="auth-highlight-item d-flex align-items-center gap-3">
                                <i class="bi bi-bar-chart-fill text-info fs-5"></i>
                                <div>
                                    <div class="fw-semibold small">Analisis Kelemahan Topik</div>
                                    <div class="text-white-50" style="font-size: 0.75rem;">Pantau perkembangan TWK, TIU, TKP real-time.</div>
                                </div>
                            </div>
                            <div class="auth-highlight-item d-flex align-items-center gap-3">
                                <i class="bi bi-trophy-fill text-warning fs-5"></i>
                                <div>
                                    <div class="fw-semibold small">Papan Peringkat Nasional</div>
                                    <div class="text-white-50" style="font-size: 0.75rem;">Bandingkan skor terbaik sesuai aturan BKN.</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Showcase Mode Register -->
                    <div class="auth-showcase-pane <?= $initialMode === 'register' ? 'is-active' : '' ?>" data-showcase="register">
                        <span class="badge rounded-pill text-white border border-white border-opacity-25 px-3 py-2 mb-3" style="background: rgba(255, 255, 255, 0.16);">
                            <i class="bi bi-person-plus-fill text-warning me-1"></i> Registrasi Gratis
                        </span>
                        <h2 class="fw-bold mb-3 lh-sm">Mulai Latihan SKD CPNS Sekarang.</h2>
                        <p class="text-white-50 small mb-4">
                            Buat akun peserta untuk menyimpan seluruh riwayat try out, progres baca materi, dan analisis kemampuan per sub-materi.
                        </p>

                        <div class="d-grid gap-2">
                            <div class="auth-highlight-item d-flex align-items-center gap-3">
                                <i class="bi bi-shield-check text-warning fs-5"></i>
                                <div>
                                    <div class="fw-semibold small">Evaluasi &amp; Pembahasan Lengkap</div>
                                    <div class="text-white-50" style="font-size: 0.75rem;">Langsung tampil setelah simulasi selesai.</div>
                                </div>
                            </div>
                            <div class="auth-highlight-item d-flex align-items-center gap-3">
                                <i class="bi bi-journal-bookmark-fill text-info fs-5"></i>
                                <div>
                                    <div class="fw-semibold small">Materi &amp; Modul PDF Terstruktur</div>
                                    <div class="text-white-50" style="font-size: 0.75rem;">Pelajari kisi-kisi TWK, TIU, dan TKP kapan saja.</div>
                                </div>
                            </div>
                            <div class="auth-highlight-item d-flex align-items-center gap-3">
                                <i class="bi bi-lightning-charge-fill text-warning fs-5"></i>
                                <div>
                                    <div class="fw-semibold small">Gratis Coba Latihan TIU</div>
                                    <div class="text-white-50" style="font-size: 0.75rem;">Langsung aktif begitu pendaftaran selesai.</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="small text-white-50 pt-4 mt-4 border-top border-white border-opacity-15">
                &copy; <?= date('Y') ?> CAT CPNS &bull; Simulasi &amp; Try Out SKD
            </div>
        </div>

        <!-- Panel Kanan: Form Login & Buat Akun -->
        <div class="auth-right-panel">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <a href="<?= site_url('/') ?>" class="small text-muted text-decoration-none">
                    <i class="bi bi-arrow-left me-1"></i> Kembali ke Beranda
                </a>
                <div class="d-flex d-lg-none align-items-center gap-2">
                    <img src="<?= base_url('assets/img/cpns-icon.svg') ?>" alt="CAT CPNS" width="28" height="28">
                    <span class="fw-bold small">CAT CPNS</span>
                </div>
            </div>

            <!-- Segmented Switcher Halus -->
            <div class="auth-mode-switch" id="authModeSwitch" data-mode="<?= esc($initialMode) ?>" role="tablist" aria-label="Pilih mode autentikasi">
                <span class="auth-mode-pill" aria-hidden="true"></span>
                <button type="button" class="auth-mode-btn <?= $initialMode === 'login' ? 'is-active' : '' ?>"
                        data-switch-mode="login" role="tab" aria-selected="<?= $initialMode === 'login' ? 'true' : 'false' ?>">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Masuk
                </button>
                <button type="button" class="auth-mode-btn <?= $initialMode === 'register' ? 'is-active' : '' ?>"
                        data-switch-mode="register" role="tab" aria-selected="<?= $initialMode === 'register' ? 'true' : 'false' ?>">
                    <i class="bi bi-person-plus me-1"></i> Buat Akun
                </button>
            </div>

            <div class="auth-stage" id="authStage">
                <!-- PANE LOGIN -->
                <div class="auth-pane <?= $initialMode === 'login' ? 'is-active' : '' ?>" data-auth-pane="login">
                    <h3 class="fw-bold mb-1">Selamat Datang</h3>
                    <p class="text-muted small mb-4">Masuk ke akun Anda untuk melanjutkan simulasi dan materi.</p>

                    <?php if ($initialMode === 'login'): ?>
                        <?php if ($flashSuccess): ?>
                            <div class="alert alert-success alert-dismissible fade show border-0 small py-2 rounded-3">
                                <i class="bi bi-check-circle-fill me-1"></i> <?= esc($flashSuccess) ?>
                                <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        <?php if ($flashError): ?>
                            <div class="alert alert-danger alert-dismissible fade show border-0 small py-2 rounded-3">
                                <i class="bi bi-exclamation-triangle-fill me-1"></i> <?= esc($flashError) ?>
                                <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        <?php if (is_array($flashErrors)): ?>
                            <div class="alert alert-danger alert-dismissible fade show border-0 small py-2 rounded-3">
                                <ul class="mb-0 ps-3">
                                    <?php foreach ($flashErrors as $err): ?>
                                        <li><?= esc($err) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                                <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>

                    <form action="<?= site_url('login') ?>" method="post">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-secondary">Alamat Email</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-envelope"></i></span>
                                <input type="email" name="email" id="loginEmail" class="form-control border-start-0 ps-0"
                                       placeholder="nama@email.com"
                                       value="<?= $initialMode === 'login' ? esc((string) old('email', '', false)) : '' ?>"
                                       required <?= $initialMode === 'login' ? 'autofocus' : '' ?>>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label small fw-semibold text-secondary mb-0">Kata Sandi</label>
                                <a class="small text-primary text-decoration-none" href="<?= site_url('forgot-password') ?>">
                                    Lupa kata sandi?
                                </a>
                            </div>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-lock"></i></span>
                                <input type="password" name="password" id="loginPassword" class="form-control border-start-0 border-end-0 ps-0"
                                       placeholder="Masukkan kata sandi" required>
                                <button type="button" class="input-group-text bg-white border-start-0 text-muted js-toggle-pass"
                                        data-target="#loginPassword" title="Lihat/Sembunyikan">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2 fs-6">
                            Masuk Sekarang <i class="bi bi-arrow-right ms-1"></i>
                        </button>
                    </form>

                    <div class="text-center small text-muted mt-4">
                        Belum memiliki akun?
                        <a href="<?= site_url('register') ?>" class="fw-semibold text-primary text-decoration-none" data-switch-mode="register">
                            Daftar Peserta
                        </a>
                    </div>
                </div>

                <!-- PANE REGISTER -->
                <div class="auth-pane <?= $initialMode === 'register' ? 'is-active' : '' ?>" data-auth-pane="register">
                    <h3 class="fw-bold mb-1">Buat Akun Peserta</h3>
                    <p class="text-muted small mb-4">Isi data berikut untuk mendaftar sebagai peserta.</p>

                    <?php if ($initialMode === 'register'): ?>
                        <?php if ($flashError): ?>
                            <div class="alert alert-danger alert-dismissible fade show border-0 small py-2 rounded-3">
                                <i class="bi bi-exclamation-triangle-fill me-1"></i> <?= esc($flashError) ?>
                                <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        <?php if (is_array($flashErrors)): ?>
                            <div class="alert alert-danger alert-dismissible fade show border-0 small py-2 rounded-3">
                                <ul class="mb-0 ps-3">
                                    <?php foreach ($flashErrors as $err): ?>
                                        <li><?= esc($err) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                                <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>

                    <form action="<?= site_url('register') ?>" method="post">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-secondary">Nama Lengkap</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-person"></i></span>
                                <input type="text" name="name" id="registerName" class="form-control border-start-0 ps-0"
                                       placeholder="Contoh: Budi Santoso"
                                       value="<?= $initialMode === 'register' ? esc((string) old('name', '', false)) : '' ?>"
                                       required <?= $initialMode === 'register' ? 'autofocus' : '' ?>>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-secondary">Alamat Email</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-envelope"></i></span>
                                <input type="email" name="email" id="registerEmail" class="form-control border-start-0 ps-0"
                                       placeholder="nama@email.com"
                                       value="<?= $initialMode === 'register' ? esc((string) old('email', '', false)) : '' ?>"
                                       required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-secondary">Kata Sandi</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-lock"></i></span>
                                <input type="password" name="password" id="registerPassword" class="form-control border-start-0 border-end-0 ps-0"
                                       placeholder="Minimal 6 karakter" required>
                                <button type="button" class="input-group-text bg-white border-start-0 text-muted js-toggle-pass"
                                        data-target="#registerPassword" title="Lihat/Sembunyikan">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label small fw-semibold text-secondary">Konfirmasi Kata Sandi</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-shield-lock"></i></span>
                                <input type="password" name="password_confirm" id="registerPasswordConfirm" class="form-control border-start-0 border-end-0 ps-0"
                                       placeholder="Ulangi kata sandi" required>
                                <button type="button" class="input-group-text bg-white border-start-0 text-muted js-toggle-pass"
                                        data-target="#registerPasswordConfirm" title="Lihat/Sembunyikan">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2 fs-6">
                            Daftar Sekarang <i class="bi bi-check2-circle ms-1"></i>
                        </button>
                    </form>

                    <div class="text-center small text-muted mt-4">
                        Sudah memiliki akun?
                        <a href="<?= site_url('login') ?>" class="fw-semibold text-primary text-decoration-none" data-switch-mode="login">
                            Masuk di sini
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const modeUrls = {
        login: <?= json_encode(site_url('login')) ?>,
        register: <?= json_encode(site_url('register')) ?>,
    };
    const modeTitles = {
        login: 'Masuk - Simulasi CAT CPNS',
        register: 'Daftar Peserta - Simulasi CAT CPNS',
    };

    const modeSwitch = document.getElementById('authModeSwitch');
    const stage      = document.getElementById('authStage');
    const tabBtns    = document.querySelectorAll('.auth-mode-btn[data-switch-mode]');
    const panes      = document.querySelectorAll('.auth-pane[data-auth-pane]');
    const showcases  = document.querySelectorAll('.auth-showcase-pane[data-showcase]');
    let currentMode  = modeSwitch?.dataset.mode || 'login';
    let heightTimer  = null;

    function switchAuthMode(nextMode, pushHistory = true) {
        if (nextMode !== 'login' && nextMode !== 'register') {
            return;
        }
        if (nextMode === currentMode) {
            return;
        }

        const currentPane = document.querySelector(`.auth-pane[data-auth-pane="${currentMode}"]`);
        const nextPane    = document.querySelector(`.auth-pane[data-auth-pane="${nextMode}"]`);
        if (!stage || !nextPane) {
            return;
        }

        // Animasi tinggi kontainer form secara lembut agar tidak melompat
        const startHeight = currentPane ? currentPane.offsetHeight : stage.offsetHeight;
        stage.style.height = startHeight + 'px';
        // Force reflow agar browser mencatat tinggi awal
        void stage.offsetHeight;

        currentMode = nextMode;
        if (modeSwitch) {
            modeSwitch.dataset.mode = nextMode;
        }

        tabBtns.forEach((btn) => {
            const active = btn.dataset.switchMode === nextMode;
            btn.classList.toggle('is-active', active);
            btn.setAttribute('aria-selected', active ? 'true' : 'false');
        });

        panes.forEach((pane) => {
            pane.classList.toggle('is-active', pane.dataset.authPane === nextMode);
        });

        showcases.forEach((box) => {
            box.classList.toggle('is-active', box.dataset.showcase === nextMode);
        });

        const targetHeight = nextPane.scrollHeight;
        requestAnimationFrame(() => {
            stage.style.height = targetHeight + 'px';
        });

        clearTimeout(heightTimer);
        heightTimer = setTimeout(() => {
            stage.style.height = '';
        }, 450);

        document.title = modeTitles[nextMode] || document.title;
        if (pushHistory && window.history && typeof window.history.pushState === 'function') {
            window.history.pushState({ authMode: nextMode }, '', modeUrls[nextMode]);
        }

        const focusTarget = nextMode === 'register'
            ? document.getElementById('registerName')
            : document.getElementById('loginEmail');
        if (focusTarget) {
            setTimeout(() => {
                focusTarget.focus({ preventScroll: true });
            }, 260);
        }
    }

    document.querySelectorAll('[data-switch-mode]').forEach((trigger) => {
        trigger.addEventListener('click', (e) => {
            // Biarkan Ctrl/Cmd+Click membuka tab baru jika berupa link
            if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) {
                return;
            }
            e.preventDefault();
            switchAuthMode(trigger.dataset.switchMode, true);
        });
    });

    window.addEventListener('popstate', (e) => {
        const path = window.location.pathname || '';
        const target = e.state?.authMode || (path.includes('/register') ? 'register' : 'login');
        switchAuthMode(target, false);
    });

    // Toggle lihat/sembunyikan kata sandi di form login & registrasi
    document.querySelectorAll('.js-toggle-pass').forEach((btn) => {
        btn.addEventListener('click', () => {
            const input = document.querySelector(btn.dataset.target || '');
            if (!input) {
                return;
            }
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            btn.innerHTML = isHidden ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
        });
    });
});
</script>
