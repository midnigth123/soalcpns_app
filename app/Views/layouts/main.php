<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= esc(csrf_hash()) ?>">
    <meta name="csrf-header" content="<?= esc(csrf_header()) ?>">
    <title><?= esc($title ?? 'Simulasi CAT CPNS') ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/img/cpns-icon.svg?v=20261214g') ?>">
    <link rel="alternate icon" type="image/x-icon" href="<?= base_url('favicon.ico?v=20261214g') ?>">
    <link rel="apple-touch-icon" href="<?= base_url('assets/img/cpns-icon.svg?v=20261214g') ?>">
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="dns-prefetch" href="https://cdn.jsdelivr.net">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/app.css?v=20261215a') ?>" rel="stylesheet">
    <meta name="page-styles-start">
    <?= $this->renderSection('styles') ?>
    <meta name="page-styles-end">
</head>
<body>
<?php
$uriPath = trim(uri_string(), '/');
$isNavActive = static function (string $prefix) use ($uriPath): string {
    return ($uriPath === $prefix || str_starts_with($uriPath, $prefix . '/')) ? 'active' : '';
};
?>

<?php if (session()->has('user_id')): ?>
<div class="app-shell">
    <!-- Sidebar Putih Modern -->
    <aside class="app-sidebar">
        <a href="<?= site_url('dashboard') ?>" class="sidebar-brand">
            <img src="<?= base_url('assets/img/cpns-icon.svg') ?>" alt="CAT CPNS" width="40" height="40" class="flex-shrink-0">
            <div>
                <div class="fw-extrabold lh-1" style="font-size: 1.08rem;">CAT CPNS</div>
                <small class="text-muted fw-medium" style="font-size: 0.72rem;">Persiapan SKD Terpadu</small>
            </div>
        </a>

        <div class="flex-grow-1 overflow-auto pb-4 sidebar-scroll-area" id="sidebarScrollArea">
            <div class="sidebar-glide-pill" id="sidebarGlidePill" aria-hidden="true"></div>
            <div class="sidebar-section">Menu Belajar</div>
            <ul class="sidebar-nav">
                <li>
                    <a href="<?= site_url('dashboard') ?>" class="nav-link <?= $isNavActive('dashboard') ?>">
                        <span class="nav-icon"><i class="bi bi-grid-1x2-fill"></i></span>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="<?= site_url('materi') ?>" class="nav-link <?= $isNavActive('materi') ?>">
                        <span class="nav-icon"><i class="bi bi-book-half"></i></span>
                        <span>Materi Belajar</span>
                    </a>
                </li>
                <li>
                    <a href="<?= site_url('latihan') ?>" class="nav-link <?= $isNavActive('latihan') ?>">
                        <span class="nav-icon"><i class="bi bi-lightning-charge-fill"></i></span>
                        <span>Latihan Sub-Materi</span>
                    </a>
                </li>
                <li>
                    <a href="<?= site_url('tryout') ?>" class="nav-link <?= $isNavActive('tryout') ?: $isNavActive('exam') ?>">
                        <span class="nav-icon"><i class="bi bi-laptop"></i></span>
                        <span>Try Out CAT SKD</span>
                    </a>
                </li>
                <li>
                    <a href="<?= site_url('ranking') ?>" class="nav-link <?= $isNavActive('ranking') ?>">
                        <span class="nav-icon"><i class="bi bi-trophy-fill"></i></span>
                        <span>Ranking &amp; Statistik</span>
                    </a>
                </li>
                <li>
                    <a href="<?= site_url('upgrade') ?>" class="nav-link <?= $isNavActive('upgrade') ?>">
                        <span class="nav-icon"><i class="bi bi-gem"></i></span>
                        <span>Upgrade Premium</span>
                    </a>
                </li>
                <li>
                    <a href="<?= site_url('profile') ?>" class="nav-link <?= $isNavActive('profile') ?>">
                        <span class="nav-icon"><i class="bi bi-person-badge-fill"></i></span>
                        <span>Profil Saya</span>
                    </a>
                </li>
            </ul>

            <?php if (session()->get('user_role') === 'admin'): ?>
                <div class="sidebar-section mt-2">Panel Administrator</div>
                <ul class="sidebar-nav">
                    <li>
                        <a href="<?= site_url('admin/materials') ?>" class="nav-link <?= $isNavActive('admin/materials') ?>">
                            <span class="nav-icon"><i class="bi bi-journal-text"></i></span>
                            <span>Kelola Materi</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= site_url('admin/questions') ?>" class="nav-link <?= $isNavActive('admin/questions') ?>">
                            <span class="nav-icon"><i class="bi bi-database-fill-gear"></i></span>
                            <span>Bank Soal</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= site_url('admin/packages') ?>" class="nav-link <?= $isNavActive('admin/packages') ?>">
                            <span class="nav-icon"><i class="bi bi-sliders"></i></span>
                            <span>Paket &amp; Passing Grade</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= site_url('admin/results') ?>" class="nav-link <?= $isNavActive('admin/results') ?>">
                            <span class="nav-icon"><i class="bi bi-bar-chart-line-fill"></i></span>
                            <span>Rekap Hasil Peserta</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= site_url('admin/orders') ?>" class="nav-link <?= $isNavActive('admin/orders') ?>">
                            <span class="nav-icon"><i class="bi bi-credit-card-2-front-fill"></i></span>
                            <span>Verifikasi Pembayaran</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= site_url('admin/users') ?>" class="nav-link <?= $isNavActive('admin/users') ?>">
                            <span class="nav-icon"><i class="bi bi-people-fill"></i></span>
                            <span>Kelola Pengguna</span>
                        </a>
                    </li>
                </ul>
            <?php endif; ?>
        </div>

        <div class="p-3 border-top" style="border-color: var(--cpns-border) !important;">
            <div class="sidebar-user-box mb-2 d-flex align-items-center gap-2">
                <div class="rounded-circle text-white d-flex align-items-center justify-content-center fw-bold flex-shrink-0"
                     style="width:36px;height:36px;background:linear-gradient(135deg,#14b8a6,#0f766e);">
                    <?= esc(strtoupper(mb_substr((string) session()->get('user_name'), 0, 1))) ?>
                </div>
                <div class="overflow-hidden">
                    <div class="text-dark small fw-bold text-truncate"><?= esc(session()->get('user_name')) ?></div>
                    <div class="text-muted" style="font-size:0.71rem;"><?= esc(strtoupper((string) session()->get('user_role'))) ?></div>
                </div>
            </div>
            <form action="<?= site_url('logout') ?>" method="post" class="m-0">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-sm btn-light border w-100 text-danger fw-semibold">
                    <i class="bi bi-box-arrow-right me-1"></i> Keluar Akun
                </button>
            </form>
        </div>
    </aside>

    <!-- Offcanvas Sidebar Mobile -->
    <div class="offcanvas offcanvas-start" tabindex="-1" id="mobileSidebar" style="width: 275px;">
        <div class="offcanvas-header border-bottom">
            <div class="d-flex align-items-center gap-2 fw-bold">
                <img src="<?= base_url('assets/img/cpns-icon.svg') ?>" alt="CAT CPNS" width="32" height="32">
                CAT CPNS
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
        </div>
        <div class="offcanvas-body p-2">
            <ul class="sidebar-nav">
                <li><a href="<?= site_url('dashboard') ?>" class="nav-link <?= $isNavActive('dashboard') ?>"><span class="nav-icon"><i class="bi bi-grid-1x2-fill"></i></span>Dashboard</a></li>
                <li><a href="<?= site_url('materi') ?>" class="nav-link <?= $isNavActive('materi') ?>"><span class="nav-icon"><i class="bi bi-book-half"></i></span>Materi Belajar</a></li>
                <li><a href="<?= site_url('latihan') ?>" class="nav-link <?= $isNavActive('latihan') ?>"><span class="nav-icon"><i class="bi bi-lightning-charge-fill"></i></span>Latihan Sub-Materi</a></li>
                <li><a href="<?= site_url('tryout') ?>" class="nav-link <?= $isNavActive('tryout') ?>"><span class="nav-icon"><i class="bi bi-laptop"></i></span>Try Out CAT SKD</a></li>
                <li><a href="<?= site_url('ranking') ?>" class="nav-link <?= $isNavActive('ranking') ?>"><span class="nav-icon"><i class="bi bi-trophy-fill"></i></span>Ranking &amp; Statistik</a></li>
                <li><a href="<?= site_url('upgrade') ?>" class="nav-link <?= $isNavActive('upgrade') ?>"><span class="nav-icon"><i class="bi bi-gem"></i></span>Upgrade Premium</a></li>
                <li><a href="<?= site_url('profile') ?>" class="nav-link <?= $isNavActive('profile') ?>"><span class="nav-icon"><i class="bi bi-person-badge-fill"></i></span>Profil Saya</a></li>
                <?php if (session()->get('user_role') === 'admin'): ?>
                    <li class="sidebar-section mt-2">Panel Admin</li>
                    <li><a href="<?= site_url('admin/materials') ?>" class="nav-link <?= $isNavActive('admin/materials') ?>"><span class="nav-icon"><i class="bi bi-journal-text"></i></span>Kelola Materi</a></li>
                    <li><a href="<?= site_url('admin/questions') ?>" class="nav-link <?= $isNavActive('admin/questions') ?>"><span class="nav-icon"><i class="bi bi-database-fill-gear"></i></span>Bank Soal</a></li>
                    <li><a href="<?= site_url('admin/packages') ?>" class="nav-link <?= $isNavActive('admin/packages') ?>"><span class="nav-icon"><i class="bi bi-sliders"></i></span>Paket &amp; Passing Grade</a></li>
                    <li><a href="<?= site_url('admin/results') ?>" class="nav-link <?= $isNavActive('admin/results') ?>"><span class="nav-icon"><i class="bi bi-bar-chart-line-fill"></i></span>Rekap Hasil</a></li>
                    <li><a href="<?= site_url('admin/orders') ?>" class="nav-link <?= $isNavActive('admin/orders') ?>"><span class="nav-icon"><i class="bi bi-credit-card-2-front-fill"></i></span>Verifikasi Pembayaran</a></li>
                    <li><a href="<?= site_url('admin/users') ?>" class="nav-link <?= $isNavActive('admin/users') ?>"><span class="nav-icon"><i class="bi bi-people-fill"></i></span>Kelola Pengguna</a></li>
                <?php endif; ?>
            </ul>
            <form action="<?= site_url('logout') ?>" method="post" class="mt-3 px-2">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-sm btn-light border text-danger w-100">Keluar Akun</button>
            </form>
        </div>
    </div>

    <!-- Main Area -->
    <div class="app-main">
        <div class="app-soft-progress" id="appSoftProgress" aria-hidden="true"></div>
        <header class="app-topbar gap-2">
            <div class="d-flex align-items-center gap-2 min-width-0 flex-grow-1">
                <button class="btn btn-sm btn-light border d-lg-none flex-shrink-0" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar" aria-label="Menu">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div class="text-truncate">
                    <div class="fw-bold text-dark lh-sm text-truncate" id="appTopbarTitle" style="font-size: 0.98rem;"><?= esc($title ?? 'Dashboard') ?></div>
                    <div class="text-muted d-none d-md-block text-truncate" style="font-size: 0.74rem;">Simulasi &amp; Evaluasi SKD CPNS Berbasis CAT</div>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                <a href="<?= site_url('latihan') ?>" class="btn btn-sm btn-light border d-none d-md-inline-flex align-items-center gap-1">
                    <i class="bi bi-lightning-charge-fill text-warning"></i> Latihan Cepat
                </a>
                <a href="<?= site_url('tryout') ?>" class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1">
                    <i class="bi bi-play-circle-fill"></i> <span class="d-none d-sm-inline">Mulai</span> Try Out
                </a>
            </div>
        </header>

        <main class="app-content" id="appMainContent">
            <?php if (session()->getFlashdata('success')): ?>
                <div class="alert alert-success border-0 shadow-sm alert-dismissible fade show rounded-4">
                    <i class="bi bi-check-circle-fill me-2"></i><?= esc(session()->getFlashdata('success')) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (session()->getFlashdata('info')): ?>
                <div class="alert alert-info border-0 shadow-sm alert-dismissible fade show rounded-4">
                    <i class="bi bi-info-circle-fill me-2"></i><?= esc(session()->getFlashdata('info')) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-danger border-0 shadow-sm alert-dismissible fade show rounded-4">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i><?= esc(session()->getFlashdata('error')) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (is_array(session()->getFlashdata('errors'))): ?>
                <div class="alert alert-danger border-0 shadow-sm alert-dismissible fade show rounded-4">
                    <ul class="mb-0">
                        <?php foreach (session()->getFlashdata('errors') as $err): ?>
                            <li><?= esc($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?= $this->renderSection('content') ?>
        </main>
    </div>
</div>
<?php else: ?>
    <?= $this->renderSection('content') ?>
<?php endif; ?>

<!-- Global Soft Confirm & Alert Modal -->
<div class="modal fade" id="cpnsSoftModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered soft-modal-anim" style="max-width: 420px;">
        <div class="modal-content soft-dialog-card">
            <div class="modal-body p-4 text-center">
                <div id="softModalIconBox" class="soft-dialog-icon mx-auto" style="background: rgba(13, 148, 136, 0.12); color: #0f766e;">
                    <i id="softModalIcon" class="bi bi-play-circle-fill"></i>
                </div>
                <h5 class="fw-bold text-dark mb-2" id="softModalTitle">Konfirmasi</h5>
                <p class="text-muted small mb-4 lh-lg" id="softModalMessage">Apakah Anda yakin?</p>
                <div class="d-flex gap-2 justify-content-center">
                    <button type="button" class="btn btn-light border px-4 flex-fill" id="softModalCancelBtn" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary px-4 flex-fill" id="softModalConfirmBtn">Ya, Lanjutkan</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
window.CpnsUI = (function () {
    const modalEl = document.getElementById('cpnsSoftModal');
    const titleEl = document.getElementById('softModalTitle');
    const msgEl = document.getElementById('softModalMessage');
    const iconBox = document.getElementById('softModalIconBox');
    const iconEl = document.getElementById('softModalIcon');
    const cancelBtn = document.getElementById('softModalCancelBtn');
    const confirmBtn = document.getElementById('softModalConfirmBtn');

    const variants = {
        primary: { bg: 'rgba(13, 148, 136, 0.12)', color: '#0f766e', icon: 'bi-play-circle-fill', btn: 'btn-primary' },
        success: { bg: 'rgba(16, 185, 129, 0.14)', color: '#059669', icon: 'bi-check-circle-fill', btn: 'btn-success' },
        warning: { bg: 'rgba(245, 158, 11, 0.15)', color: '#d97706', icon: 'bi-exclamation-triangle-fill', btn: 'btn-warning' },
        danger:  { bg: 'rgba(239, 68, 68, 0.12)',  color: '#dc2626', icon: 'bi-trash3-fill', btn: 'btn-danger' },
        info:    { bg: 'rgba(37, 99, 235, 0.12)',  color: '#2563eb', icon: 'bi-info-circle-fill', btn: 'btn-primary' },
    };

    function openDialog(opts) {
        if (!modalEl || typeof bootstrap === 'undefined') {
            return Promise.resolve(opts.isAlert ? true : window.confirm(opts.message || ''));
        }

        const v = variants[opts.variant || 'primary'] || variants.primary;
        titleEl.textContent = opts.title || (opts.isAlert ? 'Informasi' : 'Konfirmasi');
        msgEl.textContent = opts.message || '';
        iconBox.style.background = v.bg;
        iconBox.style.color = v.color;
        iconEl.className = `bi ${opts.icon || v.icon}`;

        confirmBtn.className = `btn px-4 flex-fill ${v.btn}`;
        confirmBtn.textContent = opts.confirmText || (opts.isAlert ? 'Mengerti' : 'Ya, Lanjutkan');

        if (opts.isAlert) {
            cancelBtn.classList.add('d-none');
        } else {
            cancelBtn.classList.remove('d-none');
            cancelBtn.textContent = opts.cancelText || 'Batal';
        }

        return new Promise((resolve) => {
            let resolved = false;
            const modal = bootstrap.Modal.getOrCreateInstance(modalEl);

            const onConfirm = () => {
                if (!resolved) {
                    resolved = true;
                    resolve(true);
                    modal.hide();
                }
            };
            const onHidden = () => {
                confirmBtn.removeEventListener('click', onConfirm);
                modalEl.removeEventListener('hidden.bs.modal', onHidden);
                if (!resolved) {
                    resolved = true;
                    resolve(false);
                }
            };

            confirmBtn.addEventListener('click', onConfirm);
            modalEl.addEventListener('hidden.bs.modal', onHidden);
            modal.show();
        });
    }

    // Otomatis tangani semua form dengan atribut data-confirm
    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (!(form instanceof HTMLFormElement) || !form.dataset.confirm || form.dataset.confirmed === '1') {
            return;
        }
        e.preventDefault();
        openDialog({
            title: form.dataset.confirmTitle || 'Konfirmasi',
            message: form.dataset.confirm,
            confirmText: form.dataset.confirmBtn || 'Ya, Lanjutkan',
            cancelText: form.dataset.cancelBtn || 'Batal',
            variant: form.dataset.confirmVariant || 'primary',
            icon: form.dataset.confirmIcon || '',
        }).then((ok) => {
            if (ok) {
                form.dataset.confirmed = '1';
                form.submit();
            }
        });
    });

    return {
        confirm: (options) => openDialog(typeof options === 'string' ? { message: options } : (options || {})),
        alert: (options) => openDialog(Object.assign({ isAlert: true }, typeof options === 'string' ? { message: options } : (options || {}))),
    };
})();

// Auto-dismiss semua alert notifikasi secara lembut dalam 4 detik
const scheduleAlertAutoDismiss = (scope = document) => {
    const dismissAlertSoftly = (el) => {
        if (!el || !el.isConnected || el.dataset.noAutohide === '1' || el.classList.contains('d-none')) {
            return;
        }
        el.style.overflow = 'hidden';
        el.style.maxHeight = el.offsetHeight + 'px';
        el.style.transition = 'opacity 0.35s ease, transform 0.35s ease, max-height 0.35s ease, margin 0.35s ease, padding 0.35s ease';
        requestAnimationFrame(() => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(-6px)';
            el.style.maxHeight = '0px';
            el.style.marginTop = '0px';
            el.style.marginBottom = '0px';
            el.style.paddingTop = '0px';
            el.style.paddingBottom = '0px';
        });
        setTimeout(() => {
            if (el.isConnected) {
                el.remove();
            }
        }, 380);
    };

    scope.querySelectorAll('.alert:not([data-no-autohide])').forEach((alertEl) => {
        if (alertEl.classList.contains('d-none') || alertEl.dataset.autohideScheduled === '1') {
            return;
        }
        alertEl.dataset.autohideScheduled = '1';
        setTimeout(() => dismissAlertSoftly(alertEl), 4000);
    });
};

document.addEventListener('DOMContentLoaded', () => {
    scheduleAlertAutoDismiss(document);

    // ====================================================
    // Soft Sidebar Navigation (Glide Pill + PJAX Cross-Fade)
    // ====================================================
    const scrollArea    = document.getElementById('sidebarScrollArea');
    const glidePill     = document.getElementById('sidebarGlidePill');
    const mainContent   = document.getElementById('appMainContent');
    const topbarTitle   = document.getElementById('appTopbarTitle');
    const softProgress  = document.getElementById('appSoftProgress');
    const pageScriptsEl = document.getElementById('appPageScripts');

    if (!scrollArea || !glidePill || !mainContent) {
        return;
    }

    const loadedExternalScripts = new Set(
        Array.from(document.querySelectorAll('script[src]')).map((s) => s.src)
    );

    const positionSidebarPill = (activeLink, instant = false) => {
        if (!activeLink) {
            glidePill.classList.remove('is-visible');
            return;
        }
        const areaRect = scrollArea.getBoundingClientRect();
        const linkRect = activeLink.getBoundingClientRect();
        const topOffset = (linkRect.top - areaRect.top) + scrollArea.scrollTop;

        if (instant) {
            const prevTransition = glidePill.style.transition;
            glidePill.style.transition = 'none';
            glidePill.style.height = `${linkRect.height}px`;
            glidePill.style.transform = `translateY(${topOffset}px)`;
            glidePill.classList.add('is-visible');
            void glidePill.offsetHeight;
            glidePill.style.transition = prevTransition || '';
        } else {
            glidePill.style.height = `${linkRect.height}px`;
            glidePill.style.transform = `translateY(${topOffset}px)`;
            glidePill.classList.add('is-visible');
        }
    };

    const matchPathActive = (href, targetPathname) => {
        try {
            const linkPath = new URL(href, window.location.origin).pathname.replace(/\/+$/, '') || '/';
            const curPath  = targetPathname.replace(/\/+$/, '') || '/';
            if (linkPath === curPath || curPath.startsWith(linkPath + '/')) {
                return true;
            }
            if (linkPath.endsWith('/tryout') && curPath.includes('/exam/')) {
                return true;
            }
        } catch (err) {
            return false;
        }
        return false;
    };

    const syncSidebarActiveByUrl = (targetUrl, instant = false) => {
        const targetPathname = new URL(targetUrl, window.location.origin).pathname;
        document.querySelectorAll('.app-sidebar .sidebar-nav .nav-link, #mobileSidebar .sidebar-nav .nav-link').forEach((link) => {
            link.classList.toggle('active', matchPathActive(link.href, targetPathname));
        });
        const desktopActive = scrollArea.querySelector('.sidebar-nav .nav-link.active');
        positionSidebarPill(desktopActive, instant);
    };

    const initialActive = scrollArea.querySelector('.sidebar-nav .nav-link.active');
    positionSidebarPill(initialActive, true);
    requestAnimationFrame(() => {
        scrollArea.classList.add('is-glide-ready');
    });

    window.addEventListener('resize', () => {
        const currentActive = scrollArea.querySelector('.sidebar-nav .nav-link.active');
        positionSidebarPill(currentActive, true);
    });

    const loadExternalScriptOnce = (src) => new Promise((resolve, reject) => {
        if (loadedExternalScripts.has(src)) {
            resolve();
            return;
        }
        const s = document.createElement('script');
        s.src = src;
        s.async = false;
        s.onload = () => {
            loadedExternalScripts.add(src);
            resolve();
        };
        s.onerror = () => reject(new Error('Failed to load ' + src));
        document.head.appendChild(s);
    });

    const runFetchedPageScripts = async (doc) => {
        if (!pageScriptsEl) {
            return;
        }
        pageScriptsEl.innerHTML = '';

        const fetchedScripts = Array.from(doc.querySelectorAll('#appPageScripts script, #appMainContent script'));
        const externalSrcs = [];
        const inlineBodies = [];

        fetchedScripts.forEach((scriptEl) => {
            if (scriptEl.src) {
                externalSrcs.push(scriptEl.src);
            } else if (scriptEl.textContent.trim() !== '') {
                inlineBodies.push(scriptEl.textContent);
            }
        });

        for (const src of externalSrcs) {
            await loadExternalScriptOnce(src);
        }

        if (inlineBodies.length === 0) {
            return;
        }

        const queuedReady = [];
        const origAddEvent = document.addEventListener.bind(document);
        document.addEventListener = (type, listener, options) => {
            if (type === 'DOMContentLoaded' && typeof listener === 'function') {
                queuedReady.push(listener);
                return;
            }
            return origAddEvent(type, listener, options);
        };

        try {
            inlineBodies.forEach((code) => {
                const s = document.createElement('script');
                s.textContent = `(function(){\n${code}\n})();`;
                pageScriptsEl.appendChild(s);
            });
        } finally {
            document.addEventListener = origAddEvent;
        }

        queuedReady.forEach((fn) => {
            try {
                fn();
            } catch (err) {
                console.error(err);
            }
        });
    };

    let activeNavController = null;

    const navigateSoft = async (targetUrl, pushHistory = true) => {
        const parsed = new URL(targetUrl, window.location.origin);
        if (parsed.origin !== window.location.origin || parsed.pathname.includes('/exam/take/') || parsed.pathname.endsWith('/pdf')) {
            window.location.href = targetUrl;
            return;
        }

        if (activeNavController) {
            activeNavController.abort();
        }
        activeNavController = new AbortController();
        const signal = activeNavController.signal;

        // Tutup drawer mobile & modal Bootstrap yang sedang terbuka agar backdrop tidak macet
        const mobileEl = document.getElementById('mobileSidebar');
        if (mobileEl && typeof bootstrap !== 'undefined') {
            const offcanvas = bootstrap.Offcanvas.getInstance(mobileEl);
            if (offcanvas) {
                offcanvas.hide();
            }
        }
        if (typeof bootstrap !== 'undefined') {
            document.querySelectorAll('.modal.show').forEach((m) => {
                bootstrap.Modal.getInstance(m)?.hide();
            });
        }
        document.querySelectorAll('.modal-backdrop').forEach((b) => b.remove());
        document.body.classList.remove('modal-open');
        document.body.style.overflow = '';
        document.body.style.paddingRight = '';

        // Gerakkan pill aktif di sidebar segera agar respons terasa instan & lembut
        syncSidebarActiveByUrl(parsed.href, false);

        // Progress bar tipis di atas
        if (softProgress) {
            softProgress.style.opacity = '1';
            softProgress.style.width = '38%';
        }

        mainContent.classList.remove('is-entering');
        mainContent.classList.add('is-leaving');

        const minFadeWait = new Promise((resolve) => setTimeout(resolve, 180));

        try {
            const [res] = await Promise.all([
                fetch(parsed.href, {
                    method: 'GET',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'text/html,application/xhtml+xml',
                        'X-Soft-Nav': '1',
                    },
                    signal,
                }),
                minFadeWait,
            ]);

            if (signal.aborted) {
                return;
            }

            const finalUrl = res.url || parsed.href;
            const finalPath = new URL(finalUrl, window.location.origin).pathname;
            const contentType = res.headers.get('content-type') || '';
            if (!res.ok || !contentType.includes('text/html') || finalPath.includes('/login') || finalPath.includes('/register') || finalPath.includes('/exam/take/')) {
                window.location.href = finalUrl;
                return;
            }

            if (softProgress) {
                softProgress.style.width = '82%';
            }

            const html = await res.text();
            if (signal.aborted) {
                return;
            }

            const doc = new DOMParser().parseFromString(html, 'text/html');
            const newMain = doc.getElementById('appMainContent');
            if (!newMain) {
                window.location.href = finalUrl;
                return;
            }

            // Sinkronkan CSRF token terbaru
            const newCsrf = doc.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            if (newCsrf) {
                document.querySelector('meta[name="csrf-token"]')?.setAttribute('content', newCsrf);
            }

            // Sinkronkan hanya CSS inline khusus halaman (section styles), jangan hapus style eksternal / toolbar
            const styleStart = document.head.querySelector('meta[name="page-styles-start"]');
            const styleEnd = document.head.querySelector('meta[name="page-styles-end"]');
            if (styleStart && styleEnd) {
                let cur = styleStart.nextSibling;
                while (cur && cur !== styleEnd) {
                    const next = cur.nextSibling;
                    cur.remove();
                    cur = next;
                }
                const fetchedStart = doc.head.querySelector('meta[name="page-styles-start"]');
                const fetchedEnd = doc.head.querySelector('meta[name="page-styles-end"]');
                if (fetchedStart && fetchedEnd) {
                    let fCur = fetchedStart.nextSibling;
                    while (fCur && fCur !== fetchedEnd) {
                        if (fCur.nodeType === Node.ELEMENT_NODE && fCur.tagName === 'STYLE') {
                            document.head.insertBefore(fCur.cloneNode(true), styleEnd);
                        }
                        fCur = fCur.nextSibling;
                    }
                }
            }

            // Perbarui judul tab & topbar
            if (doc.title) {
                document.title = doc.title;
            }
            const newTopTitle = doc.getElementById('appTopbarTitle');
            if (topbarTitle && newTopTitle) {
                topbarTitle.textContent = newTopTitle.textContent;
            }

            // Sinkronkan highlight sidebar dengan URL final (misal jika redirect)
            syncSidebarActiveByUrl(finalUrl, false);

            // Hapus inline script dari konten sebelum swap agar tidak dieksekusi ganda
            const contentClone = newMain.cloneNode(true);
            contentClone.querySelectorAll('script').forEach((s) => s.remove());

            window.scrollTo({ top: 0, behavior: 'instant' });
            mainContent.innerHTML = contentClone.innerHTML;
            mainContent.classList.remove('is-leaving');
            void mainContent.offsetWidth;
            mainContent.classList.add('is-entering');
            setTimeout(() => mainContent.classList.remove('is-entering'), 380);

            if (pushHistory && window.history && typeof window.history.pushState === 'function') {
                window.history.pushState({ softNav: true }, '', finalUrl);
            }

            await runFetchedPageScripts(doc);
            scheduleAlertAutoDismiss(mainContent);

            if (softProgress) {
                softProgress.style.width = '100%';
                setTimeout(() => {
                    softProgress.style.opacity = '0';
                    setTimeout(() => {
                        softProgress.style.width = '0%';
                    }, 260);
                }, 160);
            }
        } catch (err) {
            if (err && err.name === 'AbortError') {
                return;
            }
            window.location.href = parsed.href;
        }
    };

    const softSelector = '.app-sidebar .sidebar-nav .nav-link, .app-sidebar .sidebar-brand, #mobileSidebar .sidebar-nav .nav-link, .app-topbar a.btn';
    document.addEventListener('click', (e) => {
        const link = e.target instanceof Element ? e.target.closest(softSelector) : null;
        if (!link || !(link instanceof HTMLAnchorElement)) {
            return;
        }
        if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0 || link.target === '_blank' || link.hasAttribute('download') || link.dataset.noSoft === '1') {
            return;
        }
        const href = link.getAttribute('href');
        if (!href || href.startsWith('#') || href.startsWith('javascript:')) {
            return;
        }
        const target = new URL(link.href, window.location.origin);
        if (target.origin !== window.location.origin) {
            return;
        }
        e.preventDefault();
        if (target.href === window.location.href) {
            return;
        }
        navigateSoft(target.href, true);
    });

    window.addEventListener('popstate', () => {
        navigateSoft(window.location.href, false);
    });

    document.addEventListener('show.bs.modal', () => {
        mainContent.classList.remove('is-entering', 'is-leaving');
    });
});
</script>
<div id="appPageScripts">
<?= $this->renderSection('scripts') ?>
</div>
</body>
</html>
