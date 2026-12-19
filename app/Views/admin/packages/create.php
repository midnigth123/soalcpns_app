<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="mb-3">
    <a href="<?= site_url('admin/packages') ?>" class="btn btn-sm btn-outline-secondary">&larr; Kembali</a>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-bold">Buat Paket Try Out / Latihan Baru</div>
    <div class="card-body">
        <form action="<?= site_url('admin/packages/store') ?>" method="post">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Judul Paket</label>
                    <input type="text" name="title" class="form-control" value="<?= esc((string) old('title', '', false)) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Mode Paket</label>
                    <?php $oldPkgType = (string) old('package_type', 'tryout_akbar'); ?>
                    <select name="package_type" id="packageTypeSelect" class="form-select" required>
                        <option value="tryout_akbar" <?= $oldPkgType === 'tryout_akbar' ? 'selected' : '' ?>>Try Out SKD (TWK+TIU+TKP)</option>
                        <option value="latihan_kategori" <?= $oldPkgType === 'latihan_kategori' ? 'selected' : '' ?>>Latihan Per Kategori</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Durasi (Menit)</label>
                    <input type="number" name="duration_minutes" class="form-control" min="1" value="<?= esc((string) old('duration_minutes', 100)) ?>" required>
                </div>
                <div class="col-md-3" id="categoryGroup">
                    <label class="form-label">Kategori Khusus (Jika Latihan)</label>
                    <?php $oldCatId = (string) old('category_id', ''); ?>
                    <select name="category_id" class="form-select">
                        <option value="">-- Pilih Kategori --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= esc($cat['id']) ?>" <?= $oldCatId === (string) $cat['id'] ? 'selected' : '' ?>><?= esc($cat['code']) ?> - <?= esc($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Tingkat Akses</label>
                    <?php $oldAccess = (string) old('access_level', 'premium'); ?>
                    <select name="access_level" class="form-select">
                        <option value="premium" <?= $oldAccess === 'premium' ? 'selected' : '' ?>>Premium (Terkunci / Berbayar)</option>
                        <option value="free" <?= $oldAccess === 'free' ? 'selected' : '' ?>>Gratis (Free)</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Jadwal Mulai Event <span class="text-muted small">(Opsional)</span></label>
                    <input type="datetime-local" name="starts_at" class="form-control" value="<?= esc((string) old('starts_at', '')) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Jadwal Selesai Event <span class="text-muted small">(Opsional)</span></label>
                    <input type="datetime-local" name="ends_at" class="form-control" value="<?= esc((string) old('ends_at', '')) ?>">
                </div>
                <div class="col-12">
                    <label class="form-label">Deskripsi</label>
                    <textarea name="description" rows="3" class="form-control"><?= esc((string) old('description', '', false)) ?></textarea>
                </div>
                <div class="col-12">
                    <div class="form-check">
                        <input type="hidden" name="is_active" value="0">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="pkgActive" <?= (int) old('is_active', 1) === 1 ? 'checked' : '' ?>>
                        <label class="form-check-label" for="pkgActive">Aktifkan Paket untuk Peserta</label>
                    </div>
                </div>
            </div>
            <button type="submit" class="btn btn-primary mt-3">Buat Paket &amp; Pilih Soal</button>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const typeSelect = document.getElementById('packageTypeSelect');
    const catGroup = document.getElementById('categoryGroup');
    const toggle = () => {
        catGroup.classList.toggle('d-none', typeSelect.value !== 'latihan_kategori');
    };
    typeSelect.addEventListener('change', toggle);
    toggle();
});
</script>
<?= $this->endSection() ?>
