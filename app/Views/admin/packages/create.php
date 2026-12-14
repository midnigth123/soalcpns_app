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
                    <input type="text" name="title" class="form-control" value="<?= old('title') ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Mode Paket</label>
                    <select name="package_type" id="packageTypeSelect" class="form-select" required>
                        <option value="tryout_akbar">Try Out SKD (TWK+TIU+TKP)</option>
                        <option value="latihan_kategori">Latihan Per Kategori</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Durasi (Menit)</label>
                    <input type="number" name="duration_minutes" class="form-control" min="1" value="<?= old('duration_minutes', 100) ?>" required>
                </div>
                <div class="col-md-3" id="categoryGroup">
                    <label class="form-label">Kategori Khusus (Jika Latihan)</label>
                    <select name="category_id" class="form-select">
                        <option value="">-- Pilih Kategori --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= esc($cat['id']) ?>"><?= esc($cat['code']) ?> - <?= esc($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Tingkat Akses</label>
                    <select name="access_level" class="form-select">
                        <option value="premium" selected>Premium (Terkunci / Berbayar)</option>
                        <option value="free">Gratis (Free)</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label">Deskripsi</label>
                    <textarea name="description" rows="3" class="form-control"><?= old('description') ?></textarea>
                </div>
                <div class="col-12">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="pkgActive" checked>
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
