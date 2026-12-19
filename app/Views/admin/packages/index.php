<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="fw-bold mb-0">Paket Try Out &amp; Konfigurasi Passing Grade</h3>
    <a href="<?= site_url('admin/packages/create') ?>" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i> Buat Paket Try Out
    </a>
</div>

<!-- Konfigurasi Passing Grade -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-bold">Konfigurasi Ambang Batas (Passing Grade) per Kategori</div>
    <div class="card-body">
        <form action="<?= site_url('admin/categories/passing-grade') ?>" method="post" class="row g-3 align-items-end">
            <?= csrf_field() ?>
            <?php foreach ($categories as $cat): ?>
                <div class="col-md-3">
                    <label class="form-label fw-semibold"><?= esc($cat['code']) ?> (<?= esc($cat['name']) ?>)</label>
                    <input type="number" name="passing_grade[<?= esc($cat['id']) ?>]"
                           class="form-control" min="0" value="<?= esc($cat['passing_grade']) ?>" required>
                </div>
            <?php endforeach; ?>
            <div class="col-md-3">
                <button type="submit" class="btn btn-outline-primary w-100">Simpan Passing Grade</button>
            </div>
        </form>
    </div>
</div>

<!-- Daftar Paket Try Out -->
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Judul Paket</th>
                    <th>Mode</th>
                    <th>Akses</th>
                    <th>Durasi</th>
                    <th>Jumlah Soal</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($packages as $pkg): ?>
                    <?php $isPrem = ($pkg['access_level'] ?? 'free') === 'premium'; ?>
                    <tr>
                        <td class="fw-semibold">
                            <?= esc($pkg['title']) ?>
                            <?php if (! empty($pkg['starts_at']) || ! empty($pkg['ends_at'])): ?>
                                <div class="small fw-normal text-info-emphasis mt-1">
                                    <i class="bi bi-calendar-event me-1"></i>
                                    <?= ! empty($pkg['starts_at']) ? esc(date('d M Y H:i', strtotime((string) $pkg['starts_at']))) : 'Sekarang' ?>
                                    &ndash;
                                    <?= ! empty($pkg['ends_at']) ? esc(date('d M Y H:i', strtotime((string) $pkg['ends_at']))) : 'Terbuka' ?> WIB
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge bg-info-subtle text-dark border">
                                <?= $pkg['package_type'] === 'tryout_akbar' ? 'Try Out Akbar' : 'Latihan ' . esc($pkg['category_code'] ?? '') ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge rounded-pill bg-<?= $isPrem ? 'warning-subtle text-warning-emphasis border border-warning-subtle' : 'success-subtle text-success-emphasis' ?>">
                                <?= $isPrem ? 'PREMIUM (Terkunci)' : 'GRATIS' ?>
                            </span>
                        </td>
                        <td>
                            <form action="<?= site_url('admin/packages/' . $pkg['id'] . '/update') ?>" method="post" class="d-inline-flex align-items-center gap-1 m-0">
                                <?= csrf_field() ?>
                                <input type="number" name="duration_minutes" min="1" max="600"
                                       value="<?= esc($pkg['duration_minutes']) ?>"
                                       class="form-control form-control-sm text-center" style="width: 70px;" required>
                                <span class="small text-muted">mnt</span>
                                <button type="submit" class="btn btn-sm btn-outline-success" title="Simpan durasi">
                                    <i class="bi bi-check-lg"></i>
                                </button>
                            </form>
                        </td>
                        <td><?= esc($pkg['total_questions']) ?> soal</td>
                        <td>
                            <span class="badge bg-<?= (int) $pkg['is_active'] === 1 ? 'success' : 'secondary' ?>">
                                <?= (int) $pkg['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                            </span>
                        </td>
                        <td class="d-flex flex-wrap gap-1">
                            <button type="button" class="btn btn-sm btn-outline-secondary edit-package-btn"
                                    data-bs-toggle="modal" data-bs-target="#editPackageModal"
                                    data-id="<?= esc($pkg['id']) ?>"
                                    data-title="<?= esc($pkg['title']) ?>"
                                    data-description="<?= esc($pkg['description'] ?? '') ?>"
                                    data-type="<?= esc($pkg['package_type']) ?>"
                                    data-cat="<?= esc($pkg['category_id'] ?? '') ?>"
                                    data-duration="<?= esc($pkg['duration_minutes']) ?>"
                                    data-access="<?= esc($pkg['access_level'] ?? 'free') ?>"
                                    data-active="<?= (int) $pkg['is_active'] ?>"
                                    data-starts="<?= ! empty($pkg['starts_at']) ? esc(date('Y-m-d\TH:i', strtotime((string) $pkg['starts_at']))) : '' ?>"
                                    data-ends="<?= ! empty($pkg['ends_at']) ? esc(date('Y-m-d\TH:i', strtotime((string) $pkg['ends_at']))) : '' ?>">
                                Edit
                            </button>
                            <form action="<?= site_url('admin/packages/' . $pkg['id'] . '/toggle-access') ?>" method="post" class="m-0">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-<?= $isPrem ? 'success' : 'warning' ?>">
                                    <?= $isPrem ? 'Jadikan Gratis' : 'Kunci (Premium)' ?>
                                </button>
                            </form>
                            <a href="<?= site_url('admin/packages/' . $pkg['id'] . '/questions') ?>" class="btn btn-sm btn-outline-primary">
                                Atur Soal
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Edit Paket -->
<div class="modal fade" id="editPackageModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="editPackageForm" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Edit Pengaturan Paket</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Judul Paket</label>
                    <input type="text" name="title" id="epTitle" class="form-control" required>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Durasi (Menit)</label>
                        <input type="number" name="duration_minutes" id="epDuration" class="form-control" min="1" max="600" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Mode</label>
                        <select name="package_type" id="epType" class="form-select">
                            <option value="tryout_akbar">Try Out Akbar</option>
                            <option value="latihan_kategori">Latihan Sub-Materi</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Akses</label>
                        <select name="access_level" id="epAccess" class="form-select">
                            <option value="free">Gratis</option>
                            <option value="premium">Premium</option>
                        </select>
                    </div>
                </div>
                <div class="mb-3" id="epCatWrapper">
                    <label class="form-label small fw-semibold">Kategori (Untuk Mode Latihan)</label>
                    <select name="category_id" id="epCat" class="form-select">
                        <option value="">-- Pilih Kategori --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= esc($cat['id']) ?>"><?= esc($cat['code']) ?> - <?= esc($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Jadwal Mulai (Opsional)</label>
                        <input type="datetime-local" name="starts_at" id="epStarts" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Jadwal Selesai (Opsional)</label>
                        <input type="datetime-local" name="ends_at" id="epEnds" class="form-control form-control-sm">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Deskripsi</label>
                    <textarea name="description" id="epDesc" rows="2" class="form-control"></textarea>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="epActive">
                    <label class="form-check-label" for="epActive">Paket Aktif</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const baseUpdateUrl = '<?= rtrim(site_url('admin/packages'), '/') ?>';
    const form = document.getElementById('editPackageForm');
    const typeSel = document.getElementById('epType');
    const catWrap = document.getElementById('epCatWrapper');

    const toggleCatWrap = () => {
        if (!typeSel || !catWrap) return;
        catWrap.style.display = typeSel.value === 'latihan_kategori' ? 'block' : 'none';
    };

    if (typeSel) {
        typeSel.addEventListener('change', toggleCatWrap);
    }

    document.querySelectorAll('.edit-package-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!form) return;
            form.action = `${baseUpdateUrl}/${btn.dataset.id}/update`;
            document.getElementById('epTitle').value = btn.dataset.title || '';
            document.getElementById('epDesc').value = btn.dataset.description || '';
            document.getElementById('epDuration').value = btn.dataset.duration || '90';
            document.getElementById('epType').value = btn.dataset.type || 'tryout_akbar';
            document.getElementById('epCat').value = btn.dataset.cat || '';
            document.getElementById('epAccess').value = btn.dataset.access || 'free';
            document.getElementById('epActive').checked = btn.dataset.active === '1';
            document.getElementById('epStarts').value = btn.dataset.starts || '';
            document.getElementById('epEnds').value = btn.dataset.ends || '';
            toggleCatWrap();
        });
    });
});
</script>
<?= $this->endSection() ?>
