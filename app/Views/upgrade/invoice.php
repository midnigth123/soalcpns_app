<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2 d-print-none">
    <div>
        <h3 class="fw-bold mb-1">Invoice Pembayaran</h3>
        <p class="text-muted mb-0">Rincian transaksi resmi akses CAT CPNS &bull; #<?= esc($order['order_code']) ?></p>
    </div>
    <div class="d-flex gap-2">
        <button type="button" onclick="window.print()" class="btn btn-primary">
            <i class="bi bi-printer me-1"></i> Cetak / Simpan PDF
        </button>
        <a href="<?= site_url('upgrade#riwayat') ?>" class="btn btn-light border">&larr; Kembali</a>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body p-4 p-lg-5">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 border-bottom pb-4 mb-4">
            <div>
                <h4 class="fw-bold text-primary mb-1">PEJUANG NIP &mdash; CAT CPNS</h4>
                <div class="small text-muted">Simulasi SKD CPNS Terpadu &bull; pejuangnip.my.id</div>
            </div>
            <div class="text-end">
                <div class="small text-muted">Kode Transaksi</div>
                <div class="fs-5 fw-bold font-mono-timer"><?= esc($order['order_code']) ?></div>
                <?php if ($order['status'] === 'approved'): ?>
                    <span class="badge bg-success-subtle text-success-emphasis mt-1">LUNAS / AKTIF</span>
                <?php elseif ($order['status'] === 'rejected'): ?>
                    <span class="badge bg-danger-subtle text-danger-emphasis mt-1">DITOLAK / BATAL</span>
                <?php else: ?>
                    <span class="badge bg-warning-subtle text-warning-emphasis mt-1">MENUNGGU PEMBAYARAN</span>
                <?php endif; ?>
            </div>
        </div>

        <div class="row g-3 mb-4 small">
            <div class="col-md-6">
                <div class="text-muted">Ditagihkan Kepada:</div>
                <div class="fw-bold fs-6 text-dark"><?= esc($owner['name'] ?? '-') ?></div>
                <div class="text-muted"><?= esc($owner['email'] ?? '-') ?></div>
            </div>
            <div class="col-md-6 text-md-end">
                <div class="text-muted">Tanggal Dibuat: <strong><?= esc($order['created_at']) ?></strong></div>
                <?php if (! empty($order['verified_at'])): ?>
                    <div class="text-muted">Terverifikasi: <strong><?= esc($order['verified_at']) ?></strong></div>
                <?php endif; ?>
                <div class="text-muted">Metode: <strong><?= esc($order['payment_method']) ?></strong></div>
            </div>
        </div>

        <div class="table-responsive mb-4">
            <table class="table table-bordered align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Deskripsi Paket</th>
                        <th class="text-end">Nominal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $is30d     = ($order['plan_type'] ?? 'lifetime') === '30d';
                    $planLabel = $is30d
                        ? 'Paket Intensif Premium CAT CPNS (' . (int) ($order['plan_days'] ?? 30) . ' Hari)'
                        : 'Paket Premium CAT CPNS All-Access (Lifetime)';
                    $discount  = (int) ($order['discount_amount'] ?? 0);
                    $subtotal  = (int) $order['amount'] + $discount;
                    ?>
                    <tr>
                        <td>
                            <div class="fw-semibold"><?= esc($planLabel) ?></div>
                            <?php if (! empty($order['gateway_tx_id'])): ?>
                                <div class="small text-muted">ID Transaksi Gateway: <code><?= esc($order['gateway_tx_id']) ?></code></div>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">Rp<?= number_format($subtotal, 0, ',', '.') ?></td>
                    </tr>
                    <?php if ($discount > 0): ?>
                        <tr>
                            <td class="text-success">Diskon Voucher (<?= esc($order['voucher_code'] ?? '-') ?>)</td>
                            <td class="text-end text-success">-Rp<?= number_format($discount, 0, ',', '.') ?></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th class="text-end">Total Tagihan</th>
                        <th class="text-end fs-5 text-primary font-mono-timer">Rp<?= number_format((int) $order['amount'], 0, ',', '.') ?></th>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="small text-muted text-center border-top pt-3">
            Invoice ini diterbitkan secara elektronik dan sah tanpa tanda tangan basah.
        </div>
    </div>
</div>
<?= $this->endSection() ?>
