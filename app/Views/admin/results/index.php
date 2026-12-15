<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h3 class="fw-bold mb-0">Rekap Hasil Try Out Seluruh Peserta</h3>
    <form method="get" class="d-flex gap-2" style="max-width: 340px; width: 100%;">
        <input type="text" name="q" class="form-control form-control-sm" placeholder="Cari peserta, email, paket..." value="<?= esc($search ?? '') ?>">
        <button type="submit" class="btn btn-sm btn-outline-primary flex-shrink-0">Cari</button>
    </form>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Peserta</th>
                    <th>Paket</th>
                    <th>Mulai</th>
                    <th>Status</th>
                    <th>TWK</th>
                    <th>TIU</th>
                    <th>TKP</th>
                    <th>Total</th>
                    <th>Kelulusan</th>
                    <th>Detail</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($attempts === []): ?>
                    <tr><td colspan="10" class="text-center text-muted py-4">Belum ada peserta yang mengerjakan try out.</td></tr>
                <?php else: ?>
                    <?php foreach ($attempts as $row): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= esc($row['user_name']) ?></div>
                                <div class="small text-muted"><?= esc($row['user_email']) ?></div>
                            </td>
                            <td><?= esc($row['package_title']) ?></td>
                            <td class="small text-muted"><?= esc($row['started_at']) ?></td>
                            <td><span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis"><?= esc($row['status']) ?></span></td>
                            <td><?= esc($row['twk_score']) ?></td>
                            <td><?= esc($row['tiu_score']) ?></td>
                            <td><?= esc($row['tkp_score']) ?></td>
                            <td class="fw-bold text-primary"><?= esc($row['total_score']) ?></td>
                            <td>
                                <?php if ($row['status'] === 'in_progress'): ?>
                                    <span class="text-muted small">-</span>
                                <?php elseif ((int) $row['is_passed'] === 1): ?>
                                    <span class="badge rounded-pill bg-success-subtle text-success-emphasis">Lulus PG</span>
                                <?php else: ?>
                                    <span class="badge rounded-pill bg-danger-subtle text-danger-emphasis">Tidak Lulus</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <button type="button"
                                        class="btn btn-sm btn-outline-primary btn-view-detail"
                                        data-detail-url="<?= esc(site_url('admin/results/' . $row['id'] . '/detail')) ?>"
                                        data-full-url="<?= $row['status'] === 'in_progress' ? '' : esc(site_url('exam/' . $row['id'] . '/result')) ?>">
                                    Lihat
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if (isset($pager) && $pager->getPageCount() > 1): ?>
        <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
            <small class="text-muted">Halaman <?= esc($pager->getCurrentPage()) ?> dari <?= esc($pager->getPageCount()) ?> (Total <?= esc($pager->getTotal()) ?> hasil)</small>
            <div><?= $pager->links() ?></div>
        </div>
    <?php endif; ?>
</div>

<!-- Modal Detail Hasil Peserta -->
<div class="modal fade" id="resultDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable soft-modal-anim">
        <div class="modal-content soft-dialog-card">
            <div class="modal-header px-4 py-3">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="rdModalTitle">Detail Hasil Try Out</h5>
                    <small class="text-muted" id="rdModalSubtitle"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4" id="rdModalBody">
                <div class="text-center py-5 text-muted">
                    <div class="spinner-border text-primary mb-2" role="status"></div>
                    <div class="small">Memuat detail hasil...</div>
                </div>
            </div>
            <div class="modal-footer justify-content-between px-4 py-3">
                <a href="#" id="rdFullPageLink" target="_blank" class="btn btn-sm btn-light border">
                    <i class="bi bi-box-arrow-up-right me-1"></i> Buka Halaman Penuh
                </a>
                <button type="button" class="btn btn-primary btn-sm px-4" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const modalEl = document.getElementById('resultDetailModal');
    const titleEl = document.getElementById('rdModalTitle');
    const subtitleEl = document.getElementById('rdModalSubtitle');
    const bodyEl = document.getElementById('rdModalBody');
    const fullLinkEl = document.getElementById('rdFullPageLink');

    const esc = (str) => {
        const div = document.createElement('div');
        div.textContent = str ?? '';
        return div.innerHTML;
    };

    const renderResult = (data) => {
        titleEl.textContent = `${data.user_name} — ${data.package_title}`;
        subtitleEl.textContent = `${data.user_email} • Status: ${data.attempt_status} • Mulai: ${data.started_at}`;

        const passBadge = data.attempt_status === 'in_progress'
            ? '<span class="badge bg-warning text-dark">Sedang Berjalan</span>'
            : (data.is_passed
                ? '<span class="badge bg-success">LULUS PASSING GRADE</span>'
                : '<span class="badge bg-danger">BELUM LULUS PG</span>');

        let html = `
            <div class="row g-3 mb-4">
                <div class="col-6 col-md-3">
                    <div class="p-3 rounded-3 bg-light border text-center">
                        <div class="small text-muted">Total Skor</div>
                        <div class="fs-3 fw-bold font-mono-timer text-primary">${data.total_score}</div>
                        <div class="mt-1">${passBadge}</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="p-3 rounded-3 bg-light border text-center">
                        <div class="small text-muted">TWK</div>
                        <div class="fs-3 fw-bold font-mono-timer">${data.twk_score}</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="p-3 rounded-3 bg-light border text-center">
                        <div class="small text-muted">TIU</div>
                        <div class="fs-3 fw-bold font-mono-timer">${data.tiu_score}</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="p-3 rounded-3 bg-light border text-center">
                        <div class="small text-muted">TKP</div>
                        <div class="fs-3 fw-bold font-mono-timer">${data.tkp_score}</div>
                    </div>
                </div>
            </div>
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <h6 class="fw-bold mb-0">Rincian Jawaban (${data.items.length} Soal)</h6>
                <div class="btn-group btn-group-sm">
                    <button type="button" class="btn btn-primary rd-filter-btn" data-mode="all">Semua</button>
                    <button type="button" class="btn btn-light border rd-filter-btn" data-mode="missed">Belum Maksimal</button>
                </div>
            </div>
            <div class="d-grid gap-2" id="rdItemsList">
        `;

        data.items.forEach((item) => {
            const isMax = item.score_earned >= item.max_score;
            html += `
                <div class="p-3 rounded-3 border bg-white rd-item-row" data-is-max="${isMax ? '1' : '0'}">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-bold small">No. ${item.number} <span class="badge bg-light text-dark border ms-1">${esc(item.category_code)}</span></span>
                        <span class="badge rounded-pill bg-${isMax ? 'success-subtle text-success-emphasis' : 'warning-subtle text-warning-emphasis'}">
                            Skor: +${item.score_earned} / ${item.max_score}
                        </span>
                    </div>
                    <div class="small text-dark mb-2">${esc(item.question_text)}</div>
                    <div class="row g-2 small">
                        <div class="col-md-6">
                            <div class="p-2 rounded-2 bg-light border"><strong>Jawaban Peserta:</strong> ${esc(item.selected_text)}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-2 rounded-2 bg-success-subtle border border-success-subtle"><strong>Kunci / Terbaik:</strong> ${esc(item.best_text)}</div>
                        </div>
                    </div>
                </div>
            `;
        });

        html += '</div>';
        bodyEl.innerHTML = html;

        // Filter tombol Semua / Belum Maksimal
        const filterBtns = bodyEl.querySelectorAll('.rd-filter-btn');
        const rows = bodyEl.querySelectorAll('.rd-item-row');
        filterBtns.forEach((fBtn) => {
            fBtn.addEventListener('click', () => {
                filterBtns.forEach(b => {
                    b.className = 'btn btn-light border rd-filter-btn';
                });
                fBtn.className = 'btn btn-primary rd-filter-btn';
                const mode = fBtn.dataset.mode;
                rows.forEach((r) => {
                    r.classList.toggle('d-none', mode === 'missed' && r.dataset.isMax === '1');
                });
            });
        });
    };

    document.querySelectorAll('.btn-view-detail').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const detailUrl = btn.dataset.detailUrl;
            const fullUrl = btn.dataset.fullUrl || '';
            if (fullUrl) {
                fullLinkEl.href = fullUrl;
                fullLinkEl.classList.remove('d-none');
            } else {
                fullLinkEl.href = '#';
                fullLinkEl.classList.add('d-none');
            }
            titleEl.textContent = 'Detail Hasil Try Out';
            subtitleEl.textContent = '';
            bodyEl.innerHTML = '<div class="text-center py-5 text-muted"><div class="spinner-border text-primary mb-2" role="status"></div><div class="small">Memuat detail hasil...</div></div>';

            const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
            modal.show();

            try {
                const res = await fetch(detailUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                const data = await res.json();
                if (!res.ok || data.status !== 'ok') {
                    bodyEl.innerHTML = `<div class="alert alert-danger mb-0">${esc(data.message || 'Gagal memuat detail hasil.')}</div>`;
                    return;
                }
                renderResult(data);
            } catch (err) {
                bodyEl.innerHTML = '<div class="alert alert-danger mb-0">Terjadi gangguan koneksi saat memuat detail hasil.</div>';
            }
        });
    });
});
</script>
<?= $this->endSection() ?>
