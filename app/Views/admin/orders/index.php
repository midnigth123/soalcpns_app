<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$gatewayMode = (string) ($settings['gateway_mode'] ?? 'midtrans');
$isProd      = ! empty($settings['midtrans_is_production']);
$hasKeys     = ! empty($settings['midtrans_client_key']) && ! empty($settings['midtrans_server_key']);
$webhookUrl  = site_url('payment/webhook/midtrans');
?>
<div class="mb-4">
    <h3 class="fw-bold mb-1">Verifikasi Pembayaran &amp; Payment Gateway</h3>
    <p class="text-muted mb-0">Konfigurasi pembayaran otomatis Midtrans (tanpa upload bukti) maupun metode manual cadangan.</p>
</div>

<!-- Pengaturan Payment Gateway -->
<div class="card mb-4">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span class="fw-bold">Pengaturan Payment Gateway &amp; Harga Premium</span>
        <?php if ($gatewayMode === 'midtrans'): ?>
            <span class="badge rounded-pill px-3 py-2 <?= $hasKeys ? 'bg-success-subtle text-success-emphasis' : 'bg-warning-subtle text-warning-emphasis' ?>">
                <?= $hasKeys ? ('Midtrans Aktif (' . ($isProd ? 'Production' : 'Sandbox') . ')') : 'Midtrans Belum Diisi Key' ?>
            </span>
        <?php else: ?>
            <span class="badge rounded-pill px-3 py-2 bg-secondary-subtle text-secondary-emphasis">Mode Manual E-Wallet</span>
        <?php endif; ?>
    </div>
    <div class="card-body p-4">
        <form action="<?= site_url('admin/orders/settings') ?>" method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>

            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-secondary">Mode Pembayaran Utama</label>
                    <select name="gateway_mode" id="gatewayModeSelect" class="form-select">
                        <option value="midtrans" <?= $gatewayMode === 'midtrans' ? 'selected' : '' ?>>Otomatis via Midtrans (QRIS, E-Wallet, VA &bull; Tanpa Upload Bukti)</option>
                        <option value="manual" <?= $gatewayMode === 'manual' ? 'selected' : '' ?>>Manual (Transfer E-Wallet + Kode Unik)</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-secondary">Harga Lifetime (Rp)</label>
                    <input type="number" name="price" class="form-control" min="1000" value="<?= esc($settings['price']) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-secondary">Harga Paket 30 Hari (Rp)</label>
                    <input type="number" name="plan_30d_price" class="form-control" min="0" value="<?= esc($settings['plan_30d_price'] ?? 25000) ?>">
                    <div class="form-text m-0">Isi 0 jika hanya menjual paket Lifetime.</div>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="midtrans_is_production" value="1" id="midtransProdCheck" <?= $isProd ? 'checked' : '' ?>>
                        <label class="form-check-label fw-semibold" for="midtransProdCheck">Mode Production (Live Midtrans)</label>
                        <div class="form-text m-0">Matikan untuk uji coba menggunakan Midtrans Sandbox.</div>
                    </div>
                </div>
            </div>

            <!-- Konfigurasi Midtrans -->
            <div class="p-3 p-lg-4 rounded-3 border mb-4" style="background: #f8fafc;">
                <div class="fw-bold text-primary mb-3"><i class="bi bi-shield-lock-fill me-1"></i> Kredensial Midtrans Snap</div>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-secondary">Midtrans Client Key</label>
                        <input type="text" name="midtrans_client_key" class="form-control font-mono-timer"
                               placeholder="SB-Mid-client-xxxxxx atau Mid-client-xxxxxx"
                               value="<?= esc($settings['midtrans_client_key'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-secondary">Midtrans Server Key</label>
                        <?php
                        $savedServerKey   = trim((string) ($settings['midtrans_server_key'] ?? ''));
                        $hasSavedServer   = $savedServerKey !== '';
                        $validServerPref  = $hasSavedServer && (bool) preg_match('/^(SB-)?Mid-server-/i', $savedServerKey);
                        ?>
                        <div class="input-group">
                            <input type="password" name="midtrans_server_key" id="midtransServerKeyInput" class="form-control font-mono-timer"
                                   autocomplete="new-password" data-lpignore="true"
                                   placeholder="<?= $validServerPref ? '•••••••• tersimpan (kosongkan jika tidak diganti)' : 'SB-Mid-server-xxxxxx atau Mid-server-xxxxxx' ?>"
                                   value="">
                            <button type="button" class="btn btn-outline-secondary" id="toggleServerKeyBtn" title="Lihat/Sembunyikan Server Key">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        <?php if ($hasSavedServer && ! $validServerPref): ?>
                            <div class="form-text text-danger fw-semibold">
                                Server Key tersimpan saat ini tidak berformat Midtrans (kemungkinan terisi otomatis oleh password browser). Tempel ulang Server Key asli Anda lalu simpan.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="small text-muted">
                    <div class="fw-semibold text-dark mb-1">Webhook / Payment Notification URL (tempel di Dashboard Midtrans &rarr; Settings &rarr; Configuration):</div>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <code class="px-2 py-1 rounded bg-white border text-dark"><?= esc($webhookUrl) ?></code>
                        <button type="button" class="btn btn-sm btn-outline-primary copy-webhook-btn" data-copy="<?= esc($webhookUrl) ?>">
                            <i class="bi bi-clipboard me-1"></i> Salin URL Webhook
                        </button>
                    </div>
                    <div class="mt-2">Pada pengujian lokal (<code>localhost</code>), tombol <strong>Cek Status Pembayaran</strong> otomatis memverifikasi langsung ke API Midtrans tanpa perlu menunggu webhook publik.</div>
                </div>
            </div>

            <!-- Pengaturan Manual Cadangan (Collapsible jika mode Midtrans) -->
            <div class="mb-3">
                <a class="small fw-semibold text-decoration-none" data-bs-toggle="collapse" href="#manualFallbackSettings" role="button" aria-expanded="<?= $gatewayMode === 'manual' ? 'true' : 'false' ?>">
                    <i class="bi bi-sliders me-1"></i> Pengaturan Mode Manual Cadangan (E-Wallet &amp; QRIS Statis) &darr;
                </a>
            </div>
            <div class="collapse <?= $gatewayMode === 'manual' ? 'show' : '' ?>" id="manualFallbackSettings">
                <div class="row g-3 p-3 rounded-3 border bg-white mb-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-secondary">Nomor E-Wallet</label>
                        <input type="text" name="ewallet_number" class="form-control" value="<?= esc($settings['ewallet_number']) ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-secondary">Atas Nama</label>
                        <input type="text" name="ewallet_name" class="form-control" value="<?= esc($settings['ewallet_name']) ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-secondary">Channel Tersedia</label>
                        <input type="text" name="ewallet_channels" class="form-control" value="<?= esc($settings['ewallet_channels']) ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-secondary">Info Bank / ATM Bersama (Opsional)</label>
                        <input type="text" name="bank_info" class="form-control" placeholder="Misal: BRI 1234-5678-90 a.n. Admin" value="<?= esc($settings['bank_info']) ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-secondary">Link Checkout Eksternal (Opsional)</label>
                        <input type="url" name="external_payment_url" class="form-control" placeholder="https://lynk.id/..." value="<?= esc($settings['external_payment_url'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-secondary">Upload QRIS Statis (Opsional)</label>
                        <input type="file" name="qris_file" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary px-4">Simpan Pengaturan Pembayaran</button>
        </form>
    </div>
</div>

<!-- Manajemen Kode Voucher Promo -->
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h6 class="fw-bold mb-0"><i class="bi bi-ticket-perforated-fill text-primary me-1"></i> Manajemen Kode Voucher Diskon</h6>
            <small class="text-muted">Buat kode promo diskon persentase atau nominal rupiah untuk halaman Upgrade Premium.</small>
        </div>
    </div>
    <div class="card-body p-4">
        <form action="<?= site_url('admin/orders/vouchers/store') ?>" method="post" class="row g-2 align-items-end mb-4">
            <?= csrf_field() ?>
            <div class="col-md-2">
                <label class="form-label small fw-semibold text-secondary">Kode Promo</label>
                <input type="text" name="code" class="form-control form-control-sm text-uppercase" placeholder="PEJUANG20" maxlength="40" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold text-secondary">Tipe</label>
                <select name="discount_type" class="form-select form-select-sm">
                    <option value="percent">Persen (%)</option>
                    <option value="fixed">Potongan (Rp)</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold text-secondary">Nilai Diskon</label>
                <input type="number" name="discount_value" class="form-control form-control-sm" min="1" placeholder="20 / 10000" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold text-secondary">Maks Diskon (Rp)</label>
                <input type="number" name="max_discount" class="form-control form-control-sm" min="0" placeholder="Opsional">
            </div>
            <div class="col-md-1">
                <label class="form-label small fw-semibold text-secondary">Kuota</label>
                <input type="number" name="max_uses" class="form-control form-control-sm" min="1" placeholder="∞">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold text-secondary">Berlaku Hingga</label>
                <input type="datetime-local" name="valid_until" class="form-control form-control-sm">
            </div>
            <div class="col-md-1">
                <button type="submit" class="btn btn-sm btn-primary w-100">Buat</button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Potongan</th>
                        <th>Terpakai</th>
                        <th>Masa Berlaku</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($vouchers)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-3">Belum ada kode voucher promo.</td></tr>
                    <?php else: ?>
                        <?php foreach ($vouchers as $v): ?>
                            <tr>
                                <td class="fw-bold font-mono-timer"><?= esc($v['code']) ?></td>
                                <td class="small">
                                    <?php if ($v['discount_type'] === 'percent'): ?>
                                        <strong><?= esc($v['discount_value']) ?>%</strong>
                                        <?= ! empty($v['max_discount']) ? '(maks Rp' . number_format((int) $v['max_discount'], 0, ',', '.') . ')' : '' ?>
                                    <?php else: ?>
                                        <strong>Rp<?= number_format((int) $v['discount_value'], 0, ',', '.') ?></strong>
                                    <?php endif; ?>
                                </td>
                                <td class="small">
                                    <?= esc($v['used_count']) ?> / <?= $v['max_uses'] !== null ? esc($v['max_uses']) : '&infin;' ?>
                                </td>
                                <td class="small text-muted">
                                    <?= ! empty($v['valid_until']) ? esc(date('d M Y H:i', strtotime((string) $v['valid_until']))) : 'Tanpa batas' ?>
                                </td>
                                <td>
                                    <span class="badge bg-<?= (int) $v['is_active'] === 1 ? 'success-subtle text-success-emphasis' : 'secondary-subtle text-secondary-emphasis' ?>">
                                        <?= (int) $v['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                                    </span>
                                </td>
                                <td class="d-flex gap-1">
                                    <form action="<?= site_url('admin/orders/vouchers/' . $v['id'] . '/toggle') ?>" method="post" class="m-0">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-outline-secondary py-0 px-2">
                                            <?= (int) $v['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>
                                        </button>
                                    </form>
                                    <form action="<?= site_url('admin/orders/vouchers/' . $v['id'] . '/delete') ?>" method="post" class="m-0"
                                          data-confirm="Hapus kode voucher <?= esc($v['code']) ?>?"
                                          data-confirm-title="Hapus Voucher?"
                                          data-confirm-btn="Ya, Hapus"
                                          data-confirm-variant="danger">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Daftar Pengajuan Pembayaran -->
<div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span class="fw-bold">Daftar Transaksi &amp; Konfirmasi Pembayaran</span>
        <form method="get" class="d-flex gap-2" style="max-width: 320px; width: 100%;">
            <input type="text" name="q" class="form-control form-control-sm" placeholder="Cari kode order, nama, email..." value="<?= esc($orderSearch ?? '') ?>">
            <button type="submit" class="btn btn-sm btn-outline-primary flex-shrink-0">Cari</button>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Kode Order</th>
                    <th>Peserta</th>
                    <th>Metode &amp; Nominal</th>
                    <th>Gateway / Catatan</th>
                    <th>Bukti</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($orders === []): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada transaksi pembayaran masuk.</td></tr>
                <?php else: ?>
                    <?php foreach ($orders as $ord): ?>
                        <tr>
                            <td class="fw-bold font-mono-timer small"><?= esc($ord['order_code']) ?></td>
                            <td>
                                <div class="fw-semibold"><?= esc($ord['user_name']) ?></div>
                                <div class="small text-muted"><?= esc($ord['user_email']) ?></div>
                            </td>
                            <td class="small">
                                <div><?= esc($ord['payment_method']) ?></div>
                                <strong>Rp<?= number_format((int) $ord['amount'], 0, ',', '.') ?></strong>
                                <span class="badge bg-light text-dark border ms-1"><?= ($ord['plan_type'] ?? 'lifetime') === '30d' ? '30 Hari' : 'Lifetime' ?></span>
                                <?php if (! empty($ord['voucher_code'])): ?>
                                    <div><span class="badge bg-success-subtle text-success-emphasis">Voucher: <?= esc($ord['voucher_code']) ?> (-Rp<?= number_format((int) ($ord['discount_amount'] ?? 0), 0, ',', '.') ?>)</span></div>
                                <?php endif; ?>
                                <?php if (! empty($ord['referral_commission']) && (int) $ord['referral_commission'] > 0): ?>
                                    <div><span class="badge bg-info-subtle text-info-emphasis">Komisi Ref: Rp<?= number_format((int) $ord['referral_commission'], 0, ',', '.') ?></span></div>
                                <?php endif; ?>
                            </td>
                            <td class="small text-muted">
                                <?php if (($ord['gateway'] ?? 'manual') === 'midtrans'): ?>
                                    <span class="badge bg-info-subtle text-info-emphasis me-1">Midtrans</span>
                                    <span><?= esc($ord['gateway_status'] ?: 'pending') ?></span>
                                <?php else: ?>
                                    <?= esc($ord['notes'] ?: '-') ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (! empty($ord['payment_proof'])): ?>
                                    <a href="<?= site_url('admin/orders/' . $ord['id'] . '/proof') ?>" target="_blank" class="btn btn-sm btn-light border">
                                        <i class="bi bi-image me-1"></i> Lihat Bukti
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted small">Otomatis</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($ord['status'] === 'approved'): ?>
                                    <span class="badge rounded-pill bg-success-subtle text-success-emphasis">Disetujui</span>
                                <?php elseif ($ord['status'] === 'rejected'): ?>
                                    <span class="badge rounded-pill bg-danger-subtle text-danger-emphasis">Ditolak</span>
                                <?php else: ?>
                                    <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis">Pending</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($ord['status'] === 'pending'): ?>
                                    <div class="d-flex gap-1">
                                        <form action="<?= site_url('admin/orders/' . $ord['id'] . '/approve') ?>" method="post"
                                              data-confirm="Setujui pembayaran dan aktifkan akses Premium untuk peserta ini?"
                                              data-confirm-title="Setujui Pembayaran"
                                              data-confirm-btn="Ya, Setujui"
                                              data-confirm-variant="success">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-sm btn-success">
                                                Setujui
                                            </button>
                                        </form>
                                        <form action="<?= site_url('admin/orders/' . $ord['id'] . '/reject') ?>" method="post"
                                              data-confirm="Pengajuan pembayaran ini akan ditolak dan peserta tidak mendapat akses Premium."
                                              data-confirm-title="Tolak Pembayaran?"
                                              data-confirm-btn="Ya, Tolak"
                                              data-confirm-variant="danger">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                Tolak
                                            </button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <span class="small text-muted">Selesai</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if (isset($ordersPager) && $ordersPager->getPageCount() > 1): ?>
        <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
            <small class="text-muted">Halaman <?= esc($ordersPager->getCurrentPage()) ?> dari <?= esc($ordersPager->getPageCount()) ?> (Total <?= esc($ordersPager->getTotal()) ?> transaksi)</small>
            <div><?= $ordersPager->links() ?></div>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const serverKeyInput = document.getElementById('midtransServerKeyInput');
    const toggleServerKeyBtn = document.getElementById('toggleServerKeyBtn');
    if (toggleServerKeyBtn && serverKeyInput) {
        toggleServerKeyBtn.addEventListener('click', () => {
            const isPwd = serverKeyInput.type === 'password';
            serverKeyInput.type = isPwd ? 'text' : 'password';
            const icon = toggleServerKeyBtn.querySelector('i');
            if (icon) {
                icon.className = isPwd ? 'bi bi-eye-slash' : 'bi bi-eye';
            }
        });
    }

    document.querySelectorAll('.copy-webhook-btn').forEach((btn) => {
        btn.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(btn.dataset.copy || '');
                const orig = btn.innerHTML;
                btn.innerHTML = '<i class="bi bi-check2 me-1"></i> Tersalin!';
                setTimeout(() => { btn.innerHTML = orig; }, 1600);
            } catch (e) {}
        });
    });
});
</script>
<?= $this->endSection() ?>
