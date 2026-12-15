<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="mb-3">
    <a href="<?= site_url('admin/materials') ?>" class="btn btn-sm btn-outline-secondary">&larr; Kembali</a>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-bold"><?= esc($title) ?></div>
    <div class="card-body">
        <form action="<?= esc($action) ?>" method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Kategori</label>
                    <select name="category_id" class="form-select" required>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= esc($cat['id']) ?>"
                                <?= ((int) old('category_id', $material['category_id'] ?? 0) === (int) $cat['id']) ? 'selected' : '' ?>>
                                <?= esc($cat['code']) ?> - <?= esc($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Urutan</label>
                    <input type="number" name="sort_order" class="form-control" min="1"
                           value="<?= esc((string) old('sort_order', $material['sort_order'] ?? 1, false)) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Estimasi Baca (Menit)</label>
                    <input type="number" name="estimated_minutes" class="form-control" min="1"
                           value="<?= esc((string) old('estimated_minutes', $material['estimated_minutes'] ?? 10, false)) ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select" required>
                        <option value="published" <?= old('status', $material['status'] ?? 'published', false) === 'published' ? 'selected' : '' ?>>Published</option>
                        <option value="draft" <?= old('status', $material['status'] ?? '', false) === 'draft' ? 'selected' : '' ?>>Draft</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label">Judul Materi</label>
                    <input type="text" name="title" class="form-control" value="<?= esc((string) old('title', $material['title'] ?? '', false)) ?>" required>
                </div>
                <div class="col-12">
                    <label class="form-label">Ringkasan Konsep / Rumus Singkat</label>
                    <textarea name="summary" rows="2" class="form-control"><?= esc((string) old('summary', $material['summary'] ?? '', false)) ?></textarea>
                </div>
                <div class="col-12">
                    <label class="form-label">Poin Penting (1 poin per baris)</label>
                    <textarea name="key_points_text" rows="3" class="form-control"><?= esc((string) old('key_points_text', $material['key_points_text'] ?? '', false)) ?></textarea>
                </div>
                <div class="col-12">
                    <label class="form-label">Konten Materi (Teks / HTML aman)</label>
                    <textarea name="content" rows="8" class="form-control" required><?= esc((string) old('content', $material['content'] ?? '', false)) ?></textarea>
                </div>
                <div class="col-12">
                    <label class="form-label">Lampiran Modul PDF (Opsional, maks 5 MB)</label>
                    <input type="file" name="pdf_file" class="form-control" accept=".pdf,application/pdf">
                    <?php if (! empty($material['pdf_path'])): ?>
                        <div class="form-text text-success">File PDF saat ini sudah terunggah (unggah baru untuk mengganti).</div>
                    <?php endif; ?>
                </div>
            </div>
            <button type="submit" class="btn btn-primary mt-3">Simpan Materi</button>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
