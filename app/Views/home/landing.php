<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title) ?></title>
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
    <link href="<?= base_url('assets/css/app.css?v=20261214i') ?>" rel="stylesheet">
    <style>
        html { scroll-behavior: smooth; }
        body.landing-body {
            background-color: #f1f7f6;
            background-image:
                radial-gradient(circle at 0% 25%, rgba(13, 148, 136, 0.06), transparent 45%),
                radial-gradient(circle at 100% 65%, rgba(37, 99, 235, 0.06), transparent 45%);
        }
        .landing-hero {
            background-color: #ecfdf8;
            background-image:
                radial-gradient(ellipse 62% 55% at 88% 12%, rgba(20, 184, 166, 0.24), transparent 62%),
                radial-gradient(ellipse 55% 50% at 10% 88%, rgba(37, 99, 235, 0.16), transparent 60%),
                radial-gradient(ellipse 40% 38% at 52% 48%, rgba(245, 158, 11, 0.09), transparent 65%),
                linear-gradient(135deg, #edfcf9 0%, #f4f9ff 52%, #ecfeff 100%);
            border-bottom: 1px solid #d5e7e4;
            position: relative;
            overflow: hidden;
        }
        .landing-hero::before {
            content: '';
            position: absolute;
            inset: 0;
            background-image:
                linear-gradient(rgba(15, 118, 110, 0.045) 1px, transparent 1px),
                linear-gradient(90deg, rgba(15, 118, 110, 0.045) 1px, transparent 1px);
            background-size: 38px 38px;
            mask-image: radial-gradient(ellipse at 50% 45%, rgba(0, 0, 0, 0.85) 30%, transparent 85%);
            pointer-events: none;
            z-index: 0;
        }
        .landing-hero::after {
            content: '';
            position: absolute;
            width: 520px;
            height: 520px;
            right: -120px;
            top: -160px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(45, 212, 191, 0.22) 0%, rgba(37, 99, 235, 0.10) 48%, transparent 72%);
            filter: blur(22px);
            pointer-events: none;
            z-index: 0;
        }
        .landing-hero > .container-fluid {
            position: relative;
            z-index: 2;
        }
        .section-soft-mesh {
            position: relative;
            background-color: #f2f8f7;
            background-image:
                radial-gradient(circle at 8% 18%, rgba(20, 184, 166, 0.11), transparent 42%),
                radial-gradient(circle at 92% 82%, rgba(37, 99, 235, 0.09), transparent 44%),
                radial-gradient(rgba(15, 118, 110, 0.09) 1px, transparent 1px);
            background-size: 100% 100%, 100% 100%, 26px 26px;
        }
        .section-light-glass {
            position: relative;
            background-color: #ffffff;
            background-image:
                radial-gradient(circle at 86% 14%, rgba(13, 148, 136, 0.10), transparent 45%),
                radial-gradient(circle at 12% 86%, rgba(59, 130, 246, 0.08), transparent 45%),
                linear-gradient(145deg, #ffffff 0%, #f5fbfa 55%, #f3f7ff 100%);
        }
        .section-soft-mesh .card,
        .section-light-glass .card {
            background: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(6px);
        }
        .text-gradient-cpns {
            background: linear-gradient(135deg, #0d9488 0%, #2563eb 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .hero-stat-pill {
            background: rgba(255, 255, 255, 0.88);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(203, 213, 225, 0.85);
            border-radius: 14px;
            padding: 0.85rem 1rem;
            box-shadow: 0 6px 18px -6px rgba(15, 23, 42, 0.07);
        }
        /* Interactive CAT Showcase Card */
        .cat-showcase-wrap {
            position: relative;
        }
        .cat-showcase-card {
            background: linear-gradient(155deg, #0f766e 0%, #115e59 52%, #0f172a 100%);
            border-radius: 24px;
            padding: 1.75rem 1.75rem 2.75rem;
            color: #ffffff;
            box-shadow: 0 28px 60px -15px rgba(15, 118, 110, 0.42);
            border: 1px solid rgba(255, 255, 255, 0.14);
        }
        .cat-mini-question {
            background: #ffffff;
            color: #0f172a;
            border-radius: 16px;
            padding: 1.25rem;
            box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.25);
        }
        .mini-opt {
            border: 1.5px solid #e2e8f0;
            border-radius: 10px;
            padding: 0.55rem 0.8rem;
            font-size: 0.84rem;
            cursor: pointer;
            transition: all 0.15s ease;
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 0.45rem;
        }
        .mini-opt:hover {
            border-color: #5eead4;
            background: #f0fdfa;
        }
        .mini-opt.is-right {
            border-color: #10b981;
            background: #ecfdf5;
            color: #065f46;
            font-weight: 600;
        }
        .mini-opt.is-wrong {
            border-color: #f59e0b;
            background: #fffbeb;
            color: #92400e;
        }
        .floating-chip {
            position: absolute;
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(10px);
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 0.65rem 0.95rem;
            box-shadow: 0 14px 30px -8px rgba(15, 23, 42, 0.16);
            color: #0f172a;
            animation: floatSlow 4.5s ease-in-out infinite;
            z-index: 3;
        }
        .floating-chip.top-chip { top: -18px; right: 20px; }
        .floating-chip.bottom-chip { bottom: -18px; left: 24px; animation-delay: 1.2s; }
        @keyframes floatSlow {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-6px); }
        }
        .pillar-card {
            border-top: 4px solid var(--pillar-color, #0d9488) !important;
        }
        .step-badge {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            background: linear-gradient(135deg, #0d9488 0%, #0f766e 100%);
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-family: 'JetBrains Mono', monospace;
            flex-shrink: 0;
        }
        .section-pad { padding: 4.5rem 0; }
        .cta-bottom-banner {
            background:
                radial-gradient(circle at 85% 20%, rgba(45, 212, 191, 0.25), transparent 45%),
                linear-gradient(135deg, #0f766e 0%, #115e59 55%, #0f172a 100%);
            border-radius: 24px;
            color: #ffffff;
        }
        .accordion-item {
            border: 1px solid var(--cpns-border) !important;
            border-radius: 14px !important;
            margin-bottom: 0.75rem;
            overflow: hidden;
            background: #ffffff;
        }
        .accordion-button:not(.collapsed) {
            background-color: #f0fdfa;
            color: var(--cpns-primary-dark);
            box-shadow: none;
        }
        .accordion-button:focus { box-shadow: none; }

        /* Animated Sliding Nav Pill + Scroll Progress */
        .scroll-progress-bar {
            position: fixed;
            top: 0;
            left: 0;
            height: 3px;
            width: 0%;
            background: linear-gradient(90deg, #0d9488 0%, #2563eb 100%);
            z-index: 1050;
            transition: width 0.1s linear;
        }
        .landing-nav-list {
            position: relative;
            background: #f1f5f9;
            padding: 0.3rem;
            border-radius: 14px;
            border: 1px solid #e2e8f0;
        }
        .nav-glide-pill {
            position: absolute;
            top: 4px;
            left: 0;
            height: calc(100% - 8px);
            border-radius: 10px;
            background: #ffffff;
            box-shadow: 0 4px 12px -2px rgba(15, 23, 42, 0.10), 0 1px 2px rgba(15, 23, 42, 0.04);
            transition: transform 0.36s cubic-bezier(0.22, 1, 0.36, 1), width 0.36s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.2s ease;
            opacity: 0;
            pointer-events: none;
            z-index: 1;
        }
        .nav-glide-pill::after {
            content: '';
            position: absolute;
            bottom: 3px;
            left: 22%;
            right: 22%;
            height: 2.5px;
            border-radius: 99px;
            background: linear-gradient(90deg, #0d9488, #2563eb);
        }
        .landing-nav-list .nav-link {
            position: relative;
            z-index: 2;
            color: #475569;
            font-weight: 600;
            font-size: 0.88rem;
            padding: 0.45rem 0.95rem;
            border-radius: 10px;
            transition: color 0.25s ease, transform 0.2s ease;
        }
        .landing-nav-list .nav-link:hover,
        .landing-nav-list .nav-link.is-active {
            color: #0f766e;
            background: transparent !important;
        }
        .landing-nav-list .nav-link:active {
            transform: scale(0.96);
        }

        /* Section Scroll Offset & Entrance Animation */
        section[id] {
            scroll-margin-top: 76px;
        }
        .reveal-item {
            opacity: 0;
            transform: translateY(18px);
            transition: opacity 0.55s cubic-bezier(0.22, 1, 0.36, 1), transform 0.55s cubic-bezier(0.22, 1, 0.36, 1);
        }
        .reveal-item.is-visible {
            opacity: 1;
            transform: translateY(0);
        }
        @keyframes sectionPulse {
            0% { transform: scale(0.992); }
            50% { transform: scale(1.004); }
            100% { transform: scale(1); }
        }
        .section-highlight-pulse {
            animation: sectionPulse 0.6s cubic-bezier(0.22, 1, 0.36, 1);
        }

        @media (max-width: 991.98px) {
            .landing-nav-list {
                background: transparent;
                border: none;
                padding: 0.5rem 0;
            }
            .landing-nav-list .nav-link {
                padding: 0.55rem 0.75rem;
            }
            .nav-glide-pill { display: none; }
            .section-pad { padding: 3.25rem 0; }
        }
        @media (max-width: 767.98px) {
            .floating-chip { display: none; }
            .section-pad { padding: 2.5rem 0; }
            .cat-showcase-card {
                padding: 1.25rem;
                border-radius: 18px;
            }
            .hero-stat-pill {
                padding: 0.7rem 0.55rem;
                text-align: center;
            }
            .hero-stat-pill .small {
                font-size: 0.72rem;
            }
        }
    </style>
</head>
<body class="landing-body">
<div class="scroll-progress-bar" id="scrollProgressBar"></div>

<!-- Public Sticky Navbar -->
<header class="top-navbar">
    <nav class="navbar navbar-expand-lg py-2">
        <div class="container-fluid px-4 px-lg-5">
            <a class="brand-logo" href="<?= site_url('/') ?>">
                <img src="<?= base_url('assets/img/cpns-icon.svg') ?>" alt="CAT CPNS" width="40" height="40" class="flex-shrink-0">
                <div>
                    <div class="lh-1">CAT CPNS</div>
                    <small class="text-muted fw-medium d-none d-sm-block" style="font-size:0.68rem;">Simulasi &amp; Evaluasi SKD</small>
                </div>
            </a>

            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#landingNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="landingNav">
                <ul class="navbar-nav mx-auto landing-nav-list gap-1 mt-3 mt-lg-0" id="landingNavList">
                    <span class="nav-glide-pill" id="navGlidePill"></span>
                    <li class="nav-item"><a class="nav-link" href="#materi-skd" data-section="materi-skd">Materi SKD</a></li>
                    <li class="nav-item"><a class="nav-link" href="#alur" data-section="alur">Cara Kerja</a></li>
                    <li class="nav-item"><a class="nav-link" href="#fitur" data-section="fitur">Fitur Unggulan</a></li>
                    <li class="nav-item"><a class="nav-link" href="#harga" data-section="harga">Paket &amp; Harga</a></li>
                    <li class="nav-item"><a class="nav-link" href="#faq" data-section="faq">FAQ</a></li>
                </ul>

                <div class="d-flex flex-column flex-lg-row align-items-stretch align-items-lg-center gap-2 mt-3 mt-lg-0 pb-2 pb-lg-0">
                    <?php if ($isLoggedIn): ?>
                        <a href="<?= site_url('dashboard') ?>" class="btn btn-primary">
                            <i class="bi bi-grid-1x2-fill me-1"></i> Buka Dashboard
                        </a>
                    <?php else: ?>
                        <a href="<?= site_url('login') ?>" class="btn btn-light border px-3">Masuk</a>
                        <a href="<?= site_url('register') ?>" class="btn btn-primary px-3">Daftar Gratis</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>
</header>

<!-- Hero Section -->
<section class="landing-hero py-5">
    <div class="container-fluid px-4 px-lg-5 py-lg-4">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <span class="badge rounded-pill px-3 py-2 mb-3 border shadow-sm" style="background:#f0fdfa;color:#0f766e;border-color:#99f6e4 !important;">
                    <i class="bi bi-stars text-warning me-1"></i> Persiapan SKD CPNS &amp; Kedinasan 2026
                </span>
                <h1 class="fw-extrabold text-dark lh-sm mb-3" style="font-size: clamp(1.75rem, 3.6vw, 2.95rem); letter-spacing: -0.025em;">
                    Taklukkan Tes CPNS dengan <span class="text-gradient-cpns">Simulasi CAT &amp; Analisis Terukur.</span>
                </h1>
                <p class="lead text-muted fs-6 lh-lg mb-4" style="max-width: 600px;">
                    Pelajari materi inti TWK, TIU, dan TKP, asah ketepatan per sub-materi, serta latih manajemen waktu Anda melalui simulasi CAT berwaktu lengkap dengan pembahasan dan papan peringkat nasional.
                </p>

                <div class="d-flex flex-wrap gap-2 mb-4">
                    <?php if ($isLoggedIn): ?>
                        <a href="<?= site_url('dashboard') ?>" class="btn btn-primary btn-lg px-4">
                            <i class="bi bi-speedometer2 me-1"></i> Lanjut ke Dashboard
                        </a>
                        <a href="<?= site_url('tryout') ?>" class="btn btn-light border btn-lg px-4">
                            <i class="bi bi-laptop me-1"></i> Mulai Try Out
                        </a>
                    <?php else: ?>
                        <a href="<?= site_url('register') ?>" class="btn btn-primary btn-lg px-4">
                            Daftar &amp; Coba Gratis <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                        <a href="<?= site_url('login') ?>" class="btn btn-light border btn-lg px-4">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Masuk Akun
                        </a>
                    <?php endif; ?>
                </div>

                <!-- Live Stats Cards -->
                <div class="row g-3 pt-2">
                    <div class="col-4">
                        <div class="hero-stat-pill">
                            <div class="fs-4 fw-bold text-primary font-mono-timer lh-1 mb-1"><?= esc($stats['questions']) ?>+</div>
                            <div class="small text-muted fw-medium">Bank Soal Aktif</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="hero-stat-pill">
                            <div class="fs-4 fw-bold text-primary font-mono-timer lh-1 mb-1"><?= esc($stats['packages']) ?></div>
                            <div class="small text-muted fw-medium">Paket Simulasi</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="hero-stat-pill">
                            <div class="fs-4 fw-bold text-primary font-mono-timer lh-1 mb-1"><?= esc($stats['materials']) ?>+</div>
                            <div class="small text-muted fw-medium">Modul Materi</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Interactive Live CAT Preview Card -->
            <div class="col-lg-6">
                <div class="cat-showcase-wrap py-2">
                    <div class="floating-chip top-chip d-flex align-items-center gap-2">
                        <span class="badge bg-success rounded-circle p-2"><i class="bi bi-check-lg"></i></span>
                        <div class="small">
                            <div class="fw-bold lh-1">Lulus Passing Grade</div>
                            <span class="text-muted" style="font-size:0.72rem;">TWK 110 &bull; TIU 145 &bull; TKP 195</span>
                        </div>
                    </div>

                    <div class="cat-showcase-card">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-warning text-dark">Simulasi Interaktif</span>
                                <span class="small text-white-50">Coba klik jawaban di bawah</span>
                            </div>
                            <span class="px-3 py-1 rounded-3 bg-white bg-opacity-10 font-mono-timer fw-bold small" id="heroDemoTimer">
                                <i class="bi bi-clock me-1 text-warning"></i>01:39:45
                            </span>
                        </div>

                        <div class="cat-mini-question mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge bg-primary-subtle text-primary-emphasis">TIU &bull; Numerik Cepat</span>
                                <span class="small text-muted fw-semibold" id="miniQuizBadge">Soal Contoh #44</span>
                            </div>
                            <p class="fw-semibold small mb-3 text-dark">
                                Jika 40% dari suatu bilangan adalah 120, maka bilangan tersebut adalah ...
                            </p>
                            <div class="mini-opt" data-correct="0"><span>A. 240</span><span class="opt-status small"></span></div>
                            <div class="mini-opt" data-correct="0"><span>B. 280</span><span class="opt-status small"></span></div>
                            <div class="mini-opt" data-correct="1"><span>C. 300</span><span class="opt-status small"></span></div>
                            <div class="mini-opt" data-correct="0"><span>D. 320</span><span class="opt-status small"></span></div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center small text-white-50">
                            <span><i class="bi bi-cloud-check-fill text-warning me-1"></i> Auto-save jawaban otomatis</span>
                            <span><i class="bi bi-trophy-fill text-warning me-1"></i> Ranking BKN Real-time</span>
                        </div>
                    </div>

                    <div class="floating-chip bottom-chip d-flex align-items-center gap-2">
                        <span class="badge bg-warning text-dark p-2 rounded-3"><i class="bi bi-trophy-fill"></i></span>
                        <div class="small">
                            <div class="fw-bold lh-1">Pembahasan Lengkap</div>
                            <span class="text-muted" style="font-size:0.72rem;">Langsung tampil setelah submit</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Cakupan Materi SKD -->
<section id="materi-skd" class="section-pad section-soft-mesh">
    <div class="container-fluid px-4 px-lg-5">
        <div class="text-center mx-auto mb-5" style="max-width: 680px;">
            <span class="badge rounded-pill bg-success-subtle text-success-emphasis px-3 py-2 mb-2">Cakupan Ujian SKD</span>
            <h2 class="fw-bold">3 Pilar Kompetensi Dasar CPNS</h2>
            <p class="text-muted">Materi dan bank soal terstruktur mengikuti kisi-kisi resmi dengan aturan penilaian masing-masing subtes.</p>
        </div>

        <?php
        $pillarStyles = [
            'TWK' => ['color' => '#0d9488', 'icon' => 'bi-flag-fill', 'bg' => 'rgba(13,148,136,0.12)'],
            'TIU' => ['color' => '#2563eb', 'icon' => 'bi-lightbulb-fill', 'bg' => 'rgba(37,99,235,0.12)'],
            'TKP' => ['color' => '#d97706', 'icon' => 'bi-people-fill', 'bg' => 'rgba(217,119,6,0.12)'],
        ];
        ?>
        <div class="row g-4">
            <?php foreach ($categories as $cat): ?>
                <?php
                $code    = strtoupper((string) $cat['code']);
                $pStyle  = $pillarStyles[$code] ?? $pillarStyles['TWK'];
                $isScale = ($cat['scoring_type'] ?? 'fixed') === 'scale';
                ?>
                <div class="col-md-4">
                    <div class="card card-hover pillar-card h-100" style="--pillar-color: <?= esc($pStyle['color']) ?>;">
                        <div class="card-body p-4 d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="stat-icon-box" style="width:38px;height:38px;font-size:1rem;background:<?= esc($pStyle['bg']) ?>;color:<?= esc($pStyle['color']) ?>;">
                                        <i class="bi <?= esc($pStyle['icon']) ?>"></i>
                                    </span>
                                    <span class="fw-bold fs-5"><?= esc($code) ?></span>
                                </div>
                                <span class="badge rounded-pill bg-light text-dark border px-3 py-2">
                                    PG: <strong><?= esc($cat['passing_grade']) ?></strong>
                                </span>
                            </div>
                            <h5 class="fw-bold mb-2"><?= esc($cat['name']) ?></h5>
                            <p class="text-muted small flex-grow-1 mb-3 lh-lg"><?= esc($cat['description']) ?></p>
                            <div class="pt-3 border-top small text-secondary">
                                <i class="bi bi-check2-circle me-1" style="color: <?= esc($pStyle['color']) ?>;"></i>
                                Skoring: <strong><?= $isScale ? 'Skala Bertingkat (1–5)' : 'Benar +5, Salah/Kosong 0' ?></strong>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Alur Belajar 3 Langkah -->
<section id="alur" class="py-5 section-light-glass border-top border-bottom">
    <div class="container-fluid px-4 px-lg-5 py-2">
        <div class="text-center mx-auto mb-4" style="max-width: 640px;">
            <span class="badge rounded-pill bg-white text-dark border px-3 py-2 mb-2 shadow-sm">Alur Belajar Efektif</span>
            <h2 class="fw-bold">3 Langkah Siap Hadapi Ujian CAT</h2>
        </div>

        <div class="row g-4">
            <div class="col-md-4">
                <div class="p-4 rounded-4 border bg-white shadow-sm h-100 d-flex gap-3">
                    <span class="step-badge">01</span>
                    <div>
                        <h6 class="fw-bold mb-1">Pahami Rangkuman Materi</h6>
                        <p class="small text-muted mb-0">Pelajari konsep kunci, rumus cepat, dan modul PDF TWK, TIU, TKP serta tandai materi selesai.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-4 rounded-4 border bg-white shadow-sm h-100 d-flex gap-3">
                    <span class="step-badge">02</span>
                    <div>
                        <h6 class="fw-bold mb-1">Latih Per Sub-Materi</h6>
                        <p class="small text-muted mb-0">Uji topik spesifik dengan cek jawaban instan &amp; deteksi sub-materi terlemah Anda.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-4 rounded-4 border bg-white shadow-sm h-100 d-flex gap-3">
                    <span class="step-badge">03</span>
                    <div>
                        <h6 class="fw-bold mb-1">Simulasi CAT &amp; Evaluasi</h6>
                        <p class="small text-muted mb-0">Kerjakan paket try out berwaktu standar BKN, cek passing grade, dan pantau ranking Anda.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Fitur Unggulan -->
<section id="fitur" class="section-pad section-soft-mesh">
    <div class="container-fluid px-4 px-lg-5">
        <div class="text-center mx-auto mb-5" style="max-width: 660px;">
            <span class="badge rounded-pill bg-primary-subtle text-primary-emphasis px-3 py-2 mb-2">Fitur Platform</span>
            <h2 class="fw-bold">Dirancang untuk Meningkatkan Peluang Lolos SKD</h2>
            <p class="text-muted">Sistem asesmen menyeluruh yang memetakan performa belajar Anda secara real-time.</p>
        </div>

        <div class="row g-4">
            <div class="col-md-6 col-lg-4">
                <div class="card card-hover h-100">
                    <div class="card-body p-4">
                        <div class="stat-icon-box mb-3" style="background:rgba(13,148,136,0.12);color:#0f766e;"><i class="bi bi-laptop"></i></div>
                        <h5 class="fw-bold mb-2">Simulasi CAT &amp; Timer Server</h5>
                        <p class="text-muted small mb-0 lh-lg">Navigasi nomor cepat, tanda ragu-ragu, auto-save setiap klik jawaban, dan batas waktu tervalidasi server.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="card card-hover h-100">
                    <div class="card-body p-4">
                        <div class="stat-icon-box mb-3" style="background:rgba(37,99,235,0.12);color:#2563eb;"><i class="bi bi-graph-up-arrow"></i></div>
                        <h5 class="fw-bold mb-2">Analisis Kelemahan Topik</h5>
                        <p class="text-muted small mb-0 lh-lg">Ketahui sub-materi mana yang paling lemah (misal Silogisme, UUD 1945, atau Pelayanan Publik) secara otomatis.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="card card-hover h-100">
                    <div class="card-body p-4">
                        <div class="stat-icon-box mb-3" style="background:rgba(245,158,11,0.14);color:#d97706;"><i class="bi bi-lightning-charge-fill"></i></div>
                        <h5 class="fw-bold mb-2">Latihan Per Sub-Materi</h5>
                        <p class="text-muted small mb-0 lh-lg">Latih topik spesifik dengan cek jawaban dan pembahasan langsung per butir soal tanpa menunggu ujian selesai.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="card card-hover h-100">
                    <div class="card-body p-4">
                        <div class="stat-icon-box mb-3" style="background:rgba(16,185,129,0.12);color:#059669;"><i class="bi bi-book-half"></i></div>
                        <h5 class="fw-bold mb-2">Materi Terstruktur &amp; PDF</h5>
                        <p class="text-muted small mb-0 lh-lg">Rangkuman konsep, rumus cepat, poin penting, penanda selesai dibaca, serta unduh modul PDF.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="card card-hover h-100">
                    <div class="card-body p-4">
                        <div class="stat-icon-box mb-3" style="background:rgba(99,102,241,0.12);color:#4f46e5;"><i class="bi bi-trophy-fill"></i></div>
                        <h5 class="fw-bold mb-2">Papan Peringkat Nasional</h5>
                        <p class="text-muted small mb-0 lh-lg">Bandingkan skor terbaik Anda dengan peserta lain mengikuti aturan urutan kelulusan SKD BKN.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="card card-hover h-100">
                    <div class="card-body p-4">
                        <div class="stat-icon-box mb-3" style="background:rgba(239,68,68,0.12);color:#dc2626;"><i class="bi bi-check2-all"></i></div>
                        <h5 class="fw-bold mb-2">Rekap Skor &amp; Pembahasan</h5>
                        <p class="text-muted small mb-0 lh-lg">Evaluasi passing grade TWK, TIU, TKP otomatis beserta kunci jawaban dan penjelasan lengkap tiap nomor.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Paket & Harga -->
<section id="harga" class="section-pad section-light-glass border-top border-bottom">
    <div class="container-fluid px-4 px-lg-5">
        <div class="text-center mx-auto mb-5" style="max-width: 660px;">
            <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis px-3 py-2 mb-2">Pilihan Akses</span>
            <h2 class="fw-bold">Mulai Gratis, Upgrade Kapan Saja</h2>
            <p class="text-muted">Coba latihan ringan khusus TIU secara gratis, atau buka akses penuh seluruh paket Try Out SKD 110 soal.</p>
        </div>

        <div class="row g-4">
            <div class="col-md-6">
                <div class="card card-hover h-100">
                    <div class="card-body p-4 p-lg-5 d-flex flex-column">
                        <span class="badge bg-light text-dark border align-self-start mb-3">AKUN GRATIS</span>
                        <h3 class="fw-bold mb-1">Gratis</h3>
                        <div class="fs-2 fw-bold text-dark mb-3 font-mono-timer">Rp0 <span class="fs-6 fw-normal text-muted font-sans">/ selamanya</span></div>
                        <p class="text-muted small mb-4">Cocok untuk mencoba antarmuka CAT dan latihan dasar Tes Intelegensia Umum.</p>
                        <ul class="small list-unstyled d-grid gap-2 mb-4 flex-grow-1">
                            <li><i class="bi bi-check-circle-fill text-success me-2"></i>Akses seluruh Materi Belajar</li>
                            <li><i class="bi bi-check-circle-fill text-success me-2"></i>Simulasi &amp; Latihan khusus <strong>TIU</strong></li>
                            <li><i class="bi bi-check-circle-fill text-success me-2"></i>Grafik progres &amp; riwayat pribadi</li>
                            <li class="text-muted"><i class="bi bi-lock-fill me-2"></i>Try Out SKD lengkap (110 soal TWK/TIU/TKP) terkunci</li>
                        </ul>
                        <a href="<?= site_url($isLoggedIn ? 'tryout' : 'register') ?>" class="btn btn-outline-primary w-100 py-2">
                            <?= $isLoggedIn ? 'Buka Paket Gratis' : 'Daftar Gratis Sekarang' ?>
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card card-hover h-100 border-2 border-success" style="background: linear-gradient(180deg, #f0fdfa 0%, #ffffff 40%);">
                    <div class="card-body p-4 p-lg-5 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="badge bg-primary">PREMIUM ALL-ACCESS</span>
                            <span class="badge bg-warning text-dark">PALING POPULER</span>
                        </div>
                        <h3 class="fw-bold mb-1">Premium Penuh</h3>
                        <div class="fs-2 fw-bold text-primary mb-3 font-mono-timer">Rp<?= number_format($price, 0, ',', '.') ?> <span class="fs-6 fw-normal text-muted">/ sekali bayar &bull; Lifetime</span></div>
                        <p class="text-muted small mb-4">Bayar sekali untuk akses seumur hidup ke seluruh paket Try Out SKD dan semua topik latihan.</p>
                        <ul class="small list-unstyled d-grid gap-2 mb-4 flex-grow-1">
                            <li><i class="bi bi-check-circle-fill text-success me-2"></i>Semua fitur Akun Gratis</li>
                            <li><i class="bi bi-check-circle-fill text-success me-2"></i>Buka <strong>Try Out SKD Lengkap 110 Soal</strong> (TWK, TIU, TKP)</li>
                            <li><i class="bi bi-check-circle-fill text-success me-2"></i>Latihan semua topik <strong>TWK, TIU, &amp; TKP</strong> tanpa batas</li>
                            <li><i class="bi bi-check-circle-fill text-success me-2"></i>Pembahasan lengkap &amp; Papan Peringkat Nasional</li>
                        </ul>
                        <a href="<?= site_url($isLoggedIn ? 'upgrade' : 'register') ?>" class="btn btn-primary w-100 py-2">
                            <?= $isLoggedIn ? 'Upgrade ke Premium' : 'Daftar &amp; Aktifkan Premium' ?>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- FAQ -->
<section id="faq" class="section-pad section-soft-mesh">
    <div class="container-fluid px-4 px-lg-5">
        <div class="text-center mb-5">
            <span class="badge rounded-pill bg-light text-dark border px-3 py-2 mb-2">Pusat Bantuan</span>
            <h2 class="fw-bold">Pertanyaan yang Sering Diajukan</h2>
        </div>

        <div class="accordion mb-5" id="faqAccordion">
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                        Bagaimana cara mulai mencoba aplikasi?
                    </button>
                </h2>
                <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#faqAccordion">
                    <div class="accordion-body small text-muted lh-lg">
                        Klik tombol <strong>Daftar Gratis</strong>, buat akun menggunakan email Anda, lalu masuk ke Dashboard. Anda langsung dapat membaca materi belajar dan mengerjakan latihan ringan khusus TIU secara gratis.
                    </div>
                </div>
            </div>

            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                        Bagaimana sistem penilaian TWK, TIU, dan TKP?
                    </button>
                </h2>
                <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                    <div class="accordion-body small text-muted lh-lg">
                        Untuk <strong>TWK dan TIU</strong>, jawaban benar bernilai +5 poin dan salah/kosong bernilai 0. Untuk <strong>TKP</strong>, setiap pilihan memiliki bobot skor bertingkat 1 sampai 5. Hasil akhir otomatis dibandingkan dengan Passing Grade masing-masing subtes.
                    </div>
                </div>
            </div>

            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                        Bagaimana cara membuka paket Try Out SKD lengkap yang terkunci?
                    </button>
                </h2>
                <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                    <div class="accordion-body small text-muted lh-lg">
                        Setelah login, buka menu <strong>Upgrade Premium</strong>, pilih metode pembayaran (ShopeePay, OVO, DANA, QRIS, atau Transfer Bank), lakukan transfer sesuai nominal kode unik, lalu unggah bukti transfer agar Admin segera mengaktifkan akun Premium Anda.
                    </div>
                </div>
            </div>

            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#faq4">
                        Apakah pembahasan soal langsung muncul setelah try out?
                    </button>
                </h2>
                <div id="faq4" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                    <div class="accordion-body small text-muted lh-lg">
                        Ya. Setelah Anda menekan <strong>Selesai &amp; Kumpulkan</strong> (atau waktu ujian habis), sistem langsung menampilkan rekap skor TWK/TIU/TKP, status kelulusan Passing Grade, serta kunci jawaban dan pembahasan lengkap per nomor soal.
                    </div>
                </div>
            </div>
        </div>

        <!-- Bottom CTA Banner -->
        <div class="cta-bottom-banner p-4 p-lg-5 d-flex flex-wrap justify-content-between align-items-center gap-4">
            <div>
                <h3 class="fw-bold mb-1">Siap Mengukur Kemampuan SKD Anda Hari Ini?</h3>
                <p class="mb-0 text-white-50">Daftar sekarang dalam hitungan detik dan mulai latihan soal CAT secara terarah.</p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <?php if ($isLoggedIn): ?>
                    <a href="<?= site_url('tryout') ?>" class="btn btn-warning fw-bold px-4 py-2">Buka Try Out Sekarang</a>
                <?php else: ?>
                    <a href="<?= site_url('register') ?>" class="btn btn-warning fw-bold px-4 py-2">Daftar Gratis</a>
                    <a href="<?= site_url('login') ?>" class="btn btn-outline-light px-4 py-2">Masuk</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- Footer -->
<footer class="py-4 border-top bg-white">
    <div class="container-fluid px-4 px-lg-5 d-flex flex-wrap justify-content-between align-items-center gap-3 small text-muted">
        <div class="d-flex align-items-center gap-2">
            <img src="<?= base_url('assets/img/cpns-icon.svg') ?>" alt="CAT CPNS" width="28" height="28">
            <strong class="text-dark">CAT CPNS</strong> &bull; Platform Simulasi &amp; Try Out SKD
        </div>
        <div>
            &copy; <?= date('Y') ?> CAT CPNS &mdash; Persiapan Seleksi Kompetensi Dasar ASN
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    // Mini interactive quiz di Hero card
    const opts = document.querySelectorAll('.mini-opt');
    const badge = document.getElementById('miniQuizBadge');
    opts.forEach((opt) => {
        opt.addEventListener('click', () => {
            opts.forEach((o) => {
                o.classList.remove('is-right', 'is-wrong');
                o.querySelector('.opt-status').textContent = '';
            });
            const isRight = opt.dataset.correct === '1';
            opt.classList.add(isRight ? 'is-right' : 'is-wrong');
            opt.querySelector('.opt-status').textContent = isRight ? 'Benar (+5)' : 'Coba lagi';
            if (badge) {
                badge.textContent = isRight ? 'Tepat! 120 ÷ 0,4 = 300' : 'Petunjuk: 40% = 0,4';
            }
        });
    });

    // Live ticking demo clock on Hero card
    const timerEl = document.getElementById('heroDemoTimer');
    let secs = 5985;
    setInterval(() => {
        if (!timerEl) return;
        secs = secs > 0 ? secs - 1 : 5985;
        const h = String(Math.floor(secs / 3600)).padStart(2, '0');
        const m = String(Math.floor((secs % 3600) / 60)).padStart(2, '0');
        const s = String(secs % 60).padStart(2, '0');
        timerEl.innerHTML = `<i class="bi bi-clock me-1 text-warning"></i>${h}:${m}:${s}`;
    }, 1000);

    // Sliding Nav Pill + Scroll Spy + Section Reveal Animations
    const navList = document.getElementById('landingNavList');
    const navPill = document.getElementById('navGlidePill');
    const navLinks = Array.from(document.querySelectorAll('#landingNavList .nav-link'));
    const progressBar = document.getElementById('scrollProgressBar');
    let activeLink = null;

    function movePillTo(linkEl) {
        if (!navPill || !navList || !linkEl || window.innerWidth < 992) {
            if (navPill) navPill.style.opacity = '0';
            return;
        }
        const listRect = navList.getBoundingClientRect();
        const linkRect = linkEl.getBoundingClientRect();
        const offsetX = linkRect.left - listRect.left;
        navPill.style.width = `${linkRect.width}px`;
        navPill.style.transform = `translateX(${offsetX}px)`;
        navPill.style.opacity = '1';
    }

    function setActiveLink(linkEl) {
        navLinks.forEach(l => l.classList.remove('is-active'));
        activeLink = linkEl;
        if (linkEl) {
            linkEl.classList.add('is-active');
            movePillTo(linkEl);
        } else if (navPill) {
            navPill.style.opacity = '0';
        }
    }

    navLinks.forEach((link) => {
        link.addEventListener('mouseenter', () => movePillTo(link));
        link.addEventListener('click', (e) => {
            const targetId = link.dataset.section;
            const targetSection = targetId ? document.getElementById(targetId) : null;
            if (targetSection) {
                e.preventDefault();
                setActiveLink(link);
                targetSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
                targetSection.classList.remove('section-highlight-pulse');
                void targetSection.offsetWidth;
                targetSection.classList.add('section-highlight-pulse');
                const navCollapse = document.getElementById('landingNav');
                if (navCollapse && navCollapse.classList.contains('show')) {
                    bootstrap.Collapse.getOrCreateInstance(navCollapse).hide();
                }
            }
        });
    });

    if (navList) {
        navList.addEventListener('mouseleave', () => {
            if (activeLink) {
                movePillTo(activeLink);
            } else if (navPill) {
                navPill.style.opacity = '0';
            }
        });
    }

    // Staggered reveal animation untuk kartu di tiap section
    const revealTargets = document.querySelectorAll('section[id] .card, section[id] .p-4.rounded-4, section[id] .accordion-item');
    revealTargets.forEach((el, idx) => {
        el.classList.add('reveal-item');
        el.style.transitionDelay = `${(idx % 3) * 70}ms`;
    });

    const revealObserver = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                revealObserver.unobserve(entry.target);
            }
        });
    }, { threshold: 0.12 });

    revealTargets.forEach(el => revealObserver.observe(el));

    // Scroll Spy untuk memindahkan pill otomatis saat scroll
    const sections = Array.from(document.querySelectorAll('section[id]'));
    const spyObserver = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                const match = navLinks.find(l => l.dataset.section === entry.target.id);
                if (match) setActiveLink(match);
            }
        });
    }, { rootMargin: '-35% 0px -50% 0px' });

    sections.forEach(sec => spyObserver.observe(sec));

    // Top Scroll Progress Bar + clear pill when back at top hero
    window.addEventListener('scroll', () => {
        const docHeight = document.documentElement.scrollHeight - window.innerHeight;
        const pct = docHeight > 0 ? Math.min(100, (window.scrollY / docHeight) * 100) : 0;
        if (progressBar) progressBar.style.width = `${pct}%`;
        if (window.scrollY < 180) {
            setActiveLink(null);
        }
    }, { passive: true });

    window.addEventListener('resize', () => {
        if (activeLink) movePillTo(activeLink);
    });
});
</script>
</body>
</html>
