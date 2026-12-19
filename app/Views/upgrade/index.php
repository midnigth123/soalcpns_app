<?= $this->extend('layouts/main') ?>

<?= $this->section('styles') ?>
<style>
    .pay-tile {
        border: 1.5px solid #e2e8f0;
        border-radius: 12px;
        background: #ffffff;
        padding: 0.9rem 1rem;
        cursor: pointer;
        transition: all 0.16s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        min-height: 58px;
        font-weight: 700;
        user-select: none;
    }
    .pay-tile:hover {
        border-color: #99f6e4;
        background: #f8fafc;
    }
    .pay-tile.selected {
        border-color: #0d9488;
        background: #f0fdfa;
        box-shadow: 0 0 0 2px rgba(13, 148, 136, 0.2);
    }
    .brand-shopee { color: #ee4d2d; }
    .brand-ovo { color: #4c3494; letter-spacing: 0.04em; }
    .brand-dana { color: #118eea; }
    .brand-qris { color: #111827; font-family: 'JetBrains Mono', monospace; }
    .brand-atm { color: #0369a1; }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$gatewayMode = (string) ($settings['gateway_mode'] ?? 'midtrans');
$useMidtrans = ($gatewayMode === 'midtrans');
?>
<div class="mb-4">
    <h3 class="fw-bold mb-1">Akses Premium CAT CPNS</h3>
    <p class="text-muted mb-0">Buka seluruh paket Try Out SKD lengkap (TWK, TIU, TKP), latihan semua sub-materi, dan pembahasan detail.</p>
</div>

<?php if ($hasPremium): ?>
<div class="card hero-cpns text-white mb-4">
    <div class="card-body p-4 d-flex align-items-center justify-content-between flex-wrap gap-3">
        <div>
                    <span class="badge rounded-pill bg-warning text-dark px-3 py-2 mb-2">
                <i class="bi bi-patch-check-fill me-1"></i>
                <?= ! empty($user['premium_until']) ? ('AKUN PREMIUM AKTIF s.d. ' . esc(date('d M Y', strtotime((string) $user['premium_until'])))) : 'AKUN PREMIUM LIFETIME AKTIF' ?>
            </span>
            <h4 class="fw-bold mb-1">Seluruh Fitur &amp; Paket Try Out Sudah Terbuka!</h4>
            <p class="mb-0 text-white-50">Bebas mengerjakan seluruh paket Try Out SKD (TWK, TIU, TKP) dan seluruh latihan sub-materi. Ajak teman lewat kode referral Anda di <a href="<?= site_url('profile') ?>" class="text-warning fw-semibold">halaman Profil</a>.</p>
        </div>
        <a href="<?= site_url('tryout') ?>" class="btn btn-warning fw-bold px-4">Mulai Try Out Sekarang &rarr;</a>
    </div>
</div>
<?php else: ?>
<div class="row g-4 mb-5">
    <!-- Kolom Kiri: Benefit Paket -->
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header fw-bold">Keuntungan Akun Premium</div>
            <div class="card-body p-4">
                <div class="p-3 rounded-3 bg-light border mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="fw-bold">Akun Gratis (Saat Ini)</span>
                        <span class="badge bg-secondary">FREE</span>
                    </div>
                    <ul class="small text-muted mb-0 ps-3">
                        <li>Akses seluruh Materi Belajar</li>
                        <li>Latihan gratis yang tersedia</li>
                        <li>Paket Try Out &amp; Latihan Premium <strong>terkunci</strong></li>
                    </ul>
                </div>

                <div class="p-4 rounded-4 border border-2 border-success" style="background: #f0fdfa;">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-bold text-primary fs-5">Premium All-Access</span>
                        <span class="badge bg-warning text-dark">LIFETIME</span>
                    </div>
                    <div class="fs-2 fw-bold text-dark mb-2">
                        Rp<?= number_format($price, 0, ',', '.') ?>
                        <span class="fs-6 fw-normal text-muted">/ sekali bayar (Lifetime)</span>
                    </div>
                    <ul class="small text-dark mb-0 ps-3 lh-lg">
                        <li><strong>Aktif Selamanya (Lifetime)</strong> &mdash; bayar sekali, tanpa langganan bulanan</li>
                        <li>Buka <strong><?= esc($premiumCount) ?>+ Paket Try Out &amp; Latihan Lengkap</strong></li>
                        <li>Akses penuh materi <strong>TWK, TIU, &amp; TKP</strong> berbobot CAT BKN (1&ndash;5)</li>
                        <li>Pembahasan lengkap &amp; Papan Peringkat Nasional</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- Kolom Kanan: Checkout Card -->
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header fw-bold d-flex justify-content-between align-items-center">
                <span>PAYMENT DETAIL</span>
                <?php if ($useMidtrans): ?>
                    <span class="badge rounded-pill bg-success-subtle text-success-emphasis px-3 py-2">
                        <i class="bi bi-shield-check me-1"></i> Verifikasi Otomatis (Tanpa Upload Bukti)
                    </span>
                <?php else: ?>
                    <span class="badge bg-light text-dark border">Kode Unik: <?= esc($uniqueCode) ?></span>
                <?php endif; ?>
            </div>
            <div class="card-body p-4">
                <!-- Pemilih Paket Durasi (jika Paket 30 Hari diaktifkan) -->
                <?php if (($plan30dPrice ?? 0) > 0): ?>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <a href="<?= site_url('upgrade?plan=lifetime') ?>"
                               class="d-block p-3 rounded-3 border text-decoration-none <?= ($selectedPlan ?? 'lifetime') === 'lifetime' ? 'border-success bg-success-subtle text-dark' : 'bg-white text-secondary' ?>">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fw-bold small">Lifetime</span>
                                    <span class="badge bg-warning text-dark">Hemat</span>
                                </div>
                                <div class="fw-bold font-mono-timer">Rp<?= number_format((int) ($lifetimePrice ?? $price), 0, ',', '.') ?></div>
                            </a>
                        </div>
                        <div class="col-6">
                            <a href="<?= site_url('upgrade?plan=30d') ?>"
                               class="d-block p-3 rounded-3 border text-decoration-none <?= ($selectedPlan ?? 'lifetime') === '30d' ? 'border-primary bg-primary-subtle text-dark' : 'bg-white text-secondary' ?>">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fw-bold small">Intensif 30 Hari</span>
                                    <span class="badge bg-info-subtle text-info-emphasis">Fleksibel</span>
                                </div>
                                <div class="fw-bold font-mono-timer">Rp<?= number_format((int) $plan30dPrice, 0, ',', '.') ?></div>
                            </a>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Kode Voucher Promo -->
                <div class="p-3 rounded-3 border mb-3" style="background: #f8fafc;">
                    <?php if (! empty($appliedVoucher)): ?>
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div class="small">
                                <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle me-1">
                                    <i class="bi bi-ticket-perforated-fill me-1"></i><?= esc($appliedVoucher['code']) ?>
                                </span>
                                <span class="text-success fw-semibold">Hemat Rp<?= number_format((int) ($discountAmount ?? 0), 0, ',', '.') ?></span>
                                <?php if (! empty($appliedVoucher['description'])): ?>
                                    <span class="text-muted">&bull; <?= esc($appliedVoucher['description']) ?></span>
                                <?php endif; ?>
                            </div>
                            <form action="<?= site_url('upgrade/voucher/clear') ?>" method="post" class="m-0">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2">Hapus</button>
                            </form>
                        </div>
                    <?php else: ?>
                        <form action="<?= site_url('upgrade/voucher') ?>" method="post" class="d-flex gap-2 align-items-center">
                            <?= csrf_field() ?>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white"><i class="bi bi-ticket-perforated text-primary"></i></span>
                                <input type="text" name="voucher_code" class="form-control text-uppercase" placeholder="Punya kode voucher diskon?" maxlength="40" required>
                                <button type="submit" class="btn btn-outline-primary fw-semibold">Pakai</button>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>

                <?php if ($useMidtrans): ?>
                    <!-- Ringkasan Pembayaran Otomatis Midtrans -->
                    <div class="p-3 rounded-3 bg-light border mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-2 small text-muted">
                            <span>Paket Premium CAT CPNS All-Access</span>
                            <span>Rp<?= number_format($price, 0, ',', '.') ?></span>
                        </div>
                        <?php if (($discountAmount ?? 0) > 0): ?>
                            <div class="d-flex justify-content-between align-items-center mb-2 small text-success fw-semibold">
                                <span>Diskon Voucher (<?= esc($appliedVoucher['code'] ?? '') ?>)</span>
                                <span>-Rp<?= number_format((int) $discountAmount, 0, ',', '.') ?></span>
                            </div>
                        <?php endif; ?>
                        <div class="d-flex justify-content-between align-items-center mb-2 small text-muted">
                            <span>Biaya Admin Platform</span>
                            <span class="text-success fw-semibold">Gratis (Rp0)</span>
                        </div>
                        <hr class="my-2">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-bold">Total Pembayaran</span>
                            <span class="fs-4 fw-bold font-mono-timer text-primary">Rp<?= number_format((int) ($finalPrice ?? $price), 0, ',', '.') ?></span>
                        </div>
                    </div>

                    <div class="p-3 rounded-3 border mb-4" style="background: #f8fafc;">
                        <div class="small fw-bold text-secondary mb-2">Channel Pembayaran Otomatis yang Didukung:</div>
                        <div class="d-flex flex-wrap gap-2 mb-2">
                            <span class="badge bg-white text-dark border px-3 py-2"><i class="bi bi-qr-code-scan me-1"></i> QRIS</span>
                            <span class="badge bg-white border px-3 py-2 brand-shopee">ShopeePay</span>
                            <span class="badge bg-white border px-3 py-2 text-primary">GoPay</span>
                            <span class="badge bg-white border px-3 py-2 brand-dana">DANA</span>
                            <span class="badge bg-white border px-3 py-2 brand-ovo">OVO</span>
                            <span class="badge bg-white border px-3 py-2 brand-atm">VA Bank (BCA / BNI / BRI / Mandiri)</span>
                        </div>
                        <div class="small text-muted">
                            Setelah pembayaran selesai, akun Premium Anda aktif <strong>secara otomatis</strong> tanpa perlu mengirim atau mengunggah foto bukti transfer.
                        </div>
                    </div>

                    <?php if ($midtransConfigured): ?>
                        <div id="midtransFeedback" class="d-none alert rounded-3 small mb-3"></div>
                        <button type="button" id="payWithMidtransBtn" class="btn btn-primary w-100 py-3 fs-6 fw-bold">
                            <i class="bi bi-credit-card-2-front-fill me-2"></i> Bayar Otomatis Sekarang &mdash; Rp<?= number_format((int) ($finalPrice ?? $price), 0, ',', '.') ?>
                        </button>
                    <?php else: ?>
                        <div class="alert alert-warning border-0 rounded-4 mb-0">
                            <div class="fw-bold mb-1"><i class="bi bi-gear-fill me-1"></i> Payment Gateway Midtrans Belum Dikonfigurasi</div>
                            <div class="small mb-2">Admin belum mengisi Midtrans Client Key &amp; Server Key. Tidak ada lagi upload bukti manual.</div>
                            <?php if (session()->get('user_role') === 'admin'): ?>
                                <a href="<?= site_url('admin/orders') ?>" class="btn btn-sm btn-dark">
                                    Isi Kunci Midtrans Sekarang &rarr;
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <!-- Fallback Mode Manual Jika Admin Memilih Manual -->
                    <div class="p-3 rounded-3 bg-light border mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-2 small text-muted">
                            <span>Subtotal Paket Premium</span>
                            <span>Rp<?= number_format($price, 0, ',', '.') ?></span>
                        </div>
                        <?php if (($discountAmount ?? 0) > 0): ?>
                            <div class="d-flex justify-content-between align-items-center mb-2 small text-success fw-semibold">
                                <span>Diskon Voucher (<?= esc($appliedVoucher['code'] ?? '') ?>)</span>
                                <span>-Rp<?= number_format((int) $discountAmount, 0, ',', '.') ?></span>
                            </div>
                        <?php endif; ?>
                        <div class="d-flex justify-content-between align-items-center mb-2 small text-muted">
                            <span>Kode Unik Verifikasi</span>
                            <span>+Rp<?= esc($uniqueCode) ?></span>
                        </div>
                        <hr class="my-2">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-bold">Total Pembayaran</span>
                            <span class="fs-4 fw-bold font-mono-timer text-primary">Rp<?= number_format($uniqueAmount, 0, ',', '.') ?></span>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label small fw-semibold text-secondary">Metode Pembayaran</label>
                        <div class="d-flex align-items-center justify-content-between p-3 rounded-3 border bg-white">
                            <div class="d-flex align-items-center gap-2">
                                <span id="selectedMethodBadge" class="fw-bold brand-shopee fs-5">
                                    <i class="bi bi-wallet2 me-1"></i> ShopeePay
                                </span>
                                <span class="text-muted small" id="selectedMethodHint">&bull; <?= esc($settings['ewallet_number']) ?></span>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#paymentMethodModal">
                                Pilih Metode
                            </button>
                        </div>
                    </div>

                    <div class="p-3 rounded-3 border mb-4" style="background: #f8fafc;">
                        <div id="ewalletInstruction">
                            <div class="small fw-bold text-secondary mb-2">
                                Transfer ke Nomor E-Wallet (<span id="activeChannelName">ShopeePay</span> a.n. <?= esc($settings['ewallet_name']) ?>):
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                <span class="px-3 py-2 rounded-3 bg-white border font-mono-timer fw-bold fs-5 text-dark"><?= esc($settings['ewallet_number']) ?></span>
                                <button type="button" class="btn btn-sm btn-light border copy-btn" data-copy="<?= esc($settings['ewallet_number']) ?>">
                                    <i class="bi bi-clipboard me-1"></i> Salin Nomor
                                </button>
                                <button type="button" class="btn btn-sm btn-light border copy-btn" data-copy="<?= esc($uniqueAmount) ?>">
                                    <i class="bi bi-clipboard me-1"></i> Salin Nominal (<?= number_format($uniqueAmount, 0, ',', '.') ?>)
                                </button>
                            </div>
                        </div>

                        <div id="qrisInstruction" class="d-none text-center">
                            <?php if (! empty($settings['qris_image'])): ?>
                                <img src="<?= site_url('upgrade/qris') ?>" alt="QRIS Pembayaran" class="img-fluid rounded-3 border bg-white p-2 mb-2" style="max-height: 200px;">
                                <div class="small text-muted">Scan QRIS di atas sebesar <strong>Rp<?= number_format($uniqueAmount, 0, ',', '.') ?></strong>.</div>
                            <?php else: ?>
                                <div class="small text-muted py-2">QRIS belum diunggah Admin.</div>
                            <?php endif; ?>
                        </div>

                        <div id="bankInstruction" class="d-none small">
                            <div class="fw-bold text-secondary mb-1">Transfer Bank / ATM Bersama:</div>
                            <div><?= ! empty($settings['bank_info']) ? esc($settings['bank_info']) : 'Hubungi admin.' ?></div>
                        </div>
                    </div>

                    <form action="<?= site_url('upgrade/submit') ?>" method="post" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <input type="hidden" name="payment_method" id="paymentMethodInput" value="ShopeePay (<?= esc($settings['ewallet_number']) ?>)">
                        <input type="hidden" name="plan_type" value="<?= esc($selectedPlan ?? 'lifetime') ?>">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-secondary">Upload Bukti Pembayaran (JPG / PNG / PDF, maks 4 MB)</label>
                            <input type="file" name="payment_proof" class="form-control" accept=".jpg,.jpeg,.png,.pdf" required>
                        </div>
                        <div class="mb-4">
                            <label class="form-label small fw-semibold text-secondary">Catatan Pengirim (Nama / No. HP)</label>
                            <input type="text" name="notes" class="form-control" placeholder="Contoh: Transfer ShopeePay a.n. Budi" value="<?= old('notes') ?>">
                        </div>
                        <button type="submit" class="btn btn-primary w-100 py-2 fs-6 fw-bold">
                            Buy Now &amp; Konfirmasi &mdash; IDR <?= number_format($uniqueAmount, 0, ',', '.') ?>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if (! $useMidtrans): ?>
<!-- Modal Select Payment Method (Mode Manual) -->
<div class="modal fade" id="paymentMethodModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow">
            <div class="modal-header border-0 pb-0 px-4 pt-4">
                <h5 class="modal-title fw-bold">Select Payment Method</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="small fw-semibold text-secondary mb-2">Instant Payment</div>
                <div class="row g-2 mb-4">
                    <div class="col-6">
                        <div class="pay-tile selected" data-method="ShopeePay" data-value="ShopeePay (<?= esc($settings['ewallet_number']) ?>)" data-type="ewallet" data-brand="brand-shopee">
                            <span class="brand-shopee">ShopeePay</span>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="pay-tile" data-method="OVO" data-value="OVO (<?= esc($settings['ewallet_number']) ?>)" data-type="ewallet" data-brand="brand-ovo">
                            <span class="brand-ovo fs-5">OVO</span>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="pay-tile" data-method="DANA" data-value="DANA (<?= esc($settings['ewallet_number']) ?>)" data-type="ewallet" data-brand="brand-dana">
                            <span class="brand-dana">DANA</span>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="pay-tile" data-method="QRIS" data-value="QRIS" data-type="qris" data-brand="brand-qris">
                            <span class="brand-qris">QRIS</span>
                        </div>
                    </div>
                </div>
                <div class="small fw-semibold text-secondary mb-2">Others</div>
                <div class="row g-2 mb-4">
                    <div class="col-6">
                        <div class="pay-tile" data-method="ATM Bersama / Bank" data-value="ATM Bersama / Transfer Bank" data-type="bank" data-brand="brand-atm">
                            <span class="brand-atm small">ATM Bersama</span>
                        </div>
                    </div>
                </div>
                <button type="button" id="confirmMethodBtn" class="btn btn-primary w-100 py-2 fs-6 fw-bold" data-bs-dismiss="modal">Confirm Method</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
<?php endif; ?>

<!-- Riwayat Transaksi Pembayaran -->
<div class="card" id="riwayat">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span class="fw-bold">Riwayat Pembayaran Anda</span>
        <a href="<?= site_url('profile') ?>" class="small text-decoration-none fw-semibold">
            <i class="bi bi-share me-1"></i> Kode Referral &amp; Ajak Teman &rarr;
        </a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Kode Order</th>
                    <th>Tanggal</th>
                    <th>Paket &amp; Metode</th>
                    <th>Nominal</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($orders === []): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada riwayat pembayaran.</td></tr>
                <?php else: ?>
                    <?php foreach ($orders as $ord): ?>
                        <tr>
                            <td class="fw-bold font-mono-timer"><?= esc($ord['order_code']) ?></td>
                            <td class="small text-muted"><?= esc($ord['created_at']) ?></td>
                            <td>
                                <div><?= esc($ord['payment_method']) ?></div>
                                <span class="badge bg-light text-dark border"><?= ($ord['plan_type'] ?? 'lifetime') === '30d' ? '30 Hari' : 'Lifetime' ?></span>
                            </td>
                            <td class="fw-semibold">Rp<?= number_format((int) $ord['amount'], 0, ',', '.') ?></td>
                            <td>
                                <?php if ($ord['status'] === 'approved'): ?>
                                    <span class="badge rounded-pill bg-success-subtle text-success-emphasis">Disetujui (Aktif)</span>
                                <?php elseif ($ord['status'] === 'rejected'): ?>
                                    <span class="badge rounded-pill bg-danger-subtle text-danger-emphasis">Ditolak / Kedaluwarsa</span>
                                <?php else: ?>
                                    <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis">Menunggu Pembayaran</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="d-flex gap-1 flex-wrap">
                                    <a href="<?= site_url('upgrade/invoice/' . urlencode($ord['order_code'])) ?>" class="btn btn-sm btn-light border">
                                        <i class="bi bi-receipt me-1"></i> Invoice
                                    </a>
                                    <?php if ($ord['status'] === 'pending' && ($ord['gateway'] ?? '') === 'midtrans'): ?>
                                        <?php if (! empty($ord['snap_token'])): ?>
                                            <button type="button" class="btn btn-sm btn-primary resume-snap-btn"
                                                    data-token="<?= esc($ord['snap_token']) ?>"
                                                    data-order="<?= esc($ord['order_code']) ?>"
                                                    data-url="<?= esc($ord['payment_url'] ?? '') ?>">
                                                Bayar
                                            </button>
                                        <?php endif; ?>
                                        <form action="<?= site_url('upgrade/check/' . urlencode($ord['order_code'])) ?>" method="post" class="d-inline">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-sm btn-outline-primary">Cek Status</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<?php if ($useMidtrans && $midtransConfigured): ?>
<script src="<?= esc($snapJsUrl) ?>" data-client-key="<?= esc($settings['midtrans_client_key']) ?>"></script>
<?php endif; ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const csrfTokenMeta = document.querySelector('meta[name="csrf-token"]');
    const csrfHeaderMeta = document.querySelector('meta[name="csrf-header"]');
    const payBtn = document.getElementById('payWithMidtransBtn');
    const feedbackEl = document.getElementById('midtransFeedback');

    const showFeedback = (msg, variant = 'danger') => {
        if (!feedbackEl) return;
        feedbackEl.className = `alert alert-${variant} rounded-3 small mb-3`;
        feedbackEl.textContent = msg;
    };

    const getCsrfHeaders = () => {
        const headers = {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        };
        if (csrfTokenMeta && csrfHeaderMeta) {
            headers[csrfHeaderMeta.getAttribute('content') || 'X-CSRF-TOKEN'] = csrfTokenMeta.getAttribute('content') || '';
        }
        return headers;
    };

    const verifyOrderStatus = async (orderCode) => {
        showFeedback('Memverifikasi status pembayaran ke server Midtrans...', 'info');
        try {
            const res = await fetch(`<?= site_url('upgrade/check/') ?>${encodeURIComponent(orderCode)}`, {
                method: 'POST',
                headers: getCsrfHeaders(),
            });
            const data = await res.json();
            if (data.csrf_hash && csrfTokenMeta) csrfTokenMeta.setAttribute('content', data.csrf_hash);
            if (data.paid) {
                showFeedback('Pembayaran berhasil terkonfirmasi! Mengaktifkan akun Premium...', 'success');
                setTimeout(() => window.location.reload(), 900);
            } else {
                showFeedback(`Status saat ini: ${data.gateway_status || data.status}. Jika baru saja transfer, klik "Cek Status" beberapa detik lagi.`, 'warning');
            }
        } catch (err) {
            const fallbackForm = document.createElement('form');
            fallbackForm.method = 'POST';
            fallbackForm.action = `<?= site_url('upgrade/check/') ?>${encodeURIComponent(orderCode)}`;
            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = '<?= esc(csrf_token()) ?>';
            csrfInput.value = csrfTokenMeta ? (csrfTokenMeta.getAttribute('content') || '') : '';
            fallbackForm.appendChild(csrfInput);
            document.body.appendChild(fallbackForm);
            fallbackForm.submit();
        }
    };

    const ensureSnapLoaded = () => new Promise((resolve) => {
        if (typeof window.snap !== 'undefined') {
            resolve(true);
            return;
        }
        const snapUrl = '<?= esc($snapJsUrl ?? '') ?>';
        const clientKey = '<?= esc($settings['midtrans_client_key'] ?? '') ?>';
        if (!snapUrl || !clientKey) {
            resolve(false);
            return;
        }
        const existing = document.querySelector(`script[src="${snapUrl}"]`);
        if (existing) {
            existing.addEventListener('load', () => resolve(typeof window.snap !== 'undefined'), { once: true });
            setTimeout(() => resolve(typeof window.snap !== 'undefined'), 1500);
            return;
        }
        const s = document.createElement('script');
        s.src = snapUrl;
        s.setAttribute('data-client-key', clientKey);
        s.onload = () => resolve(typeof window.snap !== 'undefined');
        s.onerror = () => resolve(false);
        document.head.appendChild(s);
    });

    const launchSnap = async (snapToken, orderCode, redirectUrl) => {
        const snapReady = await ensureSnapLoaded();
        if (snapReady && typeof window.snap !== 'undefined' && snapToken) {
            window.snap.pay(snapToken, {
                onSuccess: () => verifyOrderStatus(orderCode),
                onPending: () => verifyOrderStatus(orderCode),
                onError: () => showFeedback('Pembayaran gagal atau dibatalkan. Silakan coba lagi.', 'danger'),
                onClose: () => verifyOrderStatus(orderCode),
            });
            return;
        }
        if (redirectUrl) {
            window.location.href = redirectUrl;
        }
    };

    if (payBtn) {
        payBtn.addEventListener('click', async () => {
            const origHtml = payBtn.innerHTML;
            payBtn.disabled = true;
            payBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Menghubungkan ke Midtrans...';

            try {
                const res = await fetch('<?= site_url('upgrade/pay') ?>', {
                    method: 'POST',
                    headers: {
                        ...getCsrfHeaders(),
                        'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
                    },
                    body: new URLSearchParams({
                        plan_type: <?= json_encode($selectedPlan ?? 'lifetime') ?>,
                    }).toString(),
                });
                const data = await res.json();
                if (data.csrf_hash && csrfTokenMeta) {
                    csrfTokenMeta.setAttribute('content', data.csrf_hash);
                }

                if (data.status === 'already_premium') {
                    window.location.reload();
                    return;
                }
                if (!res.ok || data.status !== 'ok') {
                    showFeedback(data.message || 'Gagal memulai pembayaran Midtrans.', 'danger');
                    return;
                }

                launchSnap(data.snap_token, data.order_code, data.redirect_url);
            } catch (err) {
                showFeedback('Gagal terhubung ke server pembayaran.', 'danger');
            } finally {
                payBtn.disabled = false;
                payBtn.innerHTML = origHtml;
            }
        });
    }

    document.querySelectorAll('.resume-snap-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            launchSnap(btn.dataset.token || '', btn.dataset.order || '', btn.dataset.url || '');
        });
    });

    // Mode manual fallback JS
    const tiles = document.querySelectorAll('.pay-tile');
    const confirmBtn = document.getElementById('confirmMethodBtn');
    const methodInput = document.getElementById('paymentMethodInput');
    const badgeEl = document.getElementById('selectedMethodBadge');
    const hintEl = document.getElementById('selectedMethodHint');
    const activeChannelEl = document.getElementById('activeChannelName');
    const ewalletBox = document.getElementById('ewalletInstruction');
    const qrisBox = document.getElementById('qrisInstruction');
    const bankBox = document.getElementById('bankInstruction');
    let pendingTile = document.querySelector('.pay-tile.selected');

    tiles.forEach((tile) => {
        tile.addEventListener('click', () => {
            tiles.forEach(t => t.classList.remove('selected'));
            tile.classList.add('selected');
            pendingTile = tile;
        });
    });

    if (confirmBtn && methodInput) {
        confirmBtn.addEventListener('click', () => {
            if (!pendingTile) return;
            const method = pendingTile.dataset.method;
            const value = pendingTile.dataset.value;
            const type = pendingTile.dataset.type;
            const brand = pendingTile.dataset.brand;

            methodInput.value = value;
            badgeEl.className = `fw-bold fs-5 ${brand}`;
            badgeEl.textContent = method;
            hintEl.textContent = type === 'ewallet' ? '• <?= esc($settings['ewallet_number']) ?>' : '';
            if (activeChannelEl) activeChannelEl.textContent = method;

            ewalletBox.classList.toggle('d-none', type !== 'ewallet');
            qrisBox.classList.toggle('d-none', type !== 'qris');
            bankBox.classList.toggle('d-none', type !== 'bank');
        });
    }

    document.querySelectorAll('.copy-btn').forEach((btn) => {
        btn.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(btn.dataset.copy || '');
                const original = btn.innerHTML;
                btn.innerHTML = '<i class="bi bi-check2 me-1"></i> Tersalin!';
                setTimeout(() => { btn.innerHTML = original; }, 1600);
            } catch (e) {}
        });
    });
});
</script>
<?= $this->endSection() ?>
