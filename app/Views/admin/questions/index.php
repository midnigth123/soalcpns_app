<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h3 class="fw-bold mb-0">Bank Soal CPNS</h3>
    <div class="d-flex flex-wrap gap-2">
        <form action="<?= site_url('admin/questions/clear-all') ?>" method="post" class="m-0"
              data-confirm="Seluruh soal, paket try out, dan riwayat jawaban akan dikosongkan agar Anda bisa mengimpor ulang dari awal. Akun pengguna, kategori, dan materi tetap aman."
              data-confirm-title="Bersihkan Seluruh Bank Soal?"
              data-confirm-btn="Ya, Kosongkan Semua"
              data-confirm-variant="danger">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-outline-danger btn-sm">
                <i class="bi bi-trash3 me-1"></i> Bersihkan Semua Soal
            </button>
        </form>
        <a href="<?= site_url('admin/questions/import') ?>" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-file-earmark-pdf-fill me-1"></i> Import Soal PDF
        </a>
        <a href="<?= site_url('admin/questions/create') ?>" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i> Tambah Soal
        </a>
    </div>
</div>

<form method="get" class="row g-2 mb-3">
    <div class="col-md-3">
        <select name="question_type" class="form-select form-select-sm">
            <option value="">-- Semua Tipe Bank Soal --</option>
            <option value="tryout" <?= ($selectedQuestionType ?? '') === 'tryout' ? 'selected' : '' ?>>Khusus Try Out CAT</option>
            <option value="practice" <?= ($selectedQuestionType ?? '') === 'practice' ? 'selected' : '' ?>>Khusus Latihan Sub-Materi</option>
        </select>
    </div>
    <div class="col-md-3">
        <select name="category_id" class="form-select form-select-sm">
            <option value="">-- Semua Kategori --</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= esc($cat['id']) ?>" <?= $selectedCategoryId === (int) $cat['id'] ? 'selected' : '' ?>>
                    <?= esc($cat['code']) ?> - <?= esc($cat['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2">
        <select name="difficulty" class="form-select form-select-sm">
            <option value="">-- Semua Kesulitan --</option>
            <option value="easy" <?= $selectedDifficulty === 'easy' ? 'selected' : '' ?>>Easy</option>
            <option value="medium" <?= $selectedDifficulty === 'medium' ? 'selected' : '' ?>>Medium</option>
            <option value="hard" <?= $selectedDifficulty === 'hard' ? 'selected' : '' ?>>Hard</option>
        </select>
    </div>
    <div class="col-md-2">
        <input type="text" name="q" class="form-control form-control-sm" placeholder="Cari soal / sub-materi..." value="<?= esc($search ?? '') ?>">
    </div>
    <div class="col-md-2">
        <button type="submit" class="btn btn-sm btn-outline-primary w-100">Filter</button>
    </div>
</form>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>Tipe</th>
                    <th>Kategori</th>
                    <th>Pertanyaan</th>
                    <th>Tipe Skor</th>
                    <th>Kesulitan</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($questions as $q): ?>
                    <?php $isTryout = ($q['question_type'] ?? 'practice') === 'tryout'; ?>
                    <tr>
                        <td>#<?= esc($q['id']) ?></td>
                        <td>
                            <span class="badge rounded-pill <?= $isTryout ? 'bg-info-subtle text-info-emphasis' : 'bg-success-subtle text-success-emphasis' ?>">
                                <?= $isTryout ? 'Try Out' : 'Latihan' ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge bg-primary-subtle text-primary-emphasis"><?= esc($q['category_code']) ?></span>
                            <div class="small text-muted"><?= esc($q['sub_category']) ?></div>
                        </td>
                        <td class="small"><?= esc(mb_strimwidth((string) $q['question_text'], 0, 95, '...')) ?></td>
                        <td><span class="badge bg-light text-dark border"><?= esc($q['scoring_type']) ?></span></td>
                        <td><?= esc($q['difficulty']) ?></td>
                        <td>
                            <span class="badge bg-<?= (int) $q['is_active'] === 1 ? 'success' : 'secondary' ?>">
                                <?= (int) $q['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                            </span>
                        </td>
                        <td class="d-flex gap-1">
                            <a href="<?= site_url('admin/questions/' . $q['id'] . '/edit') ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                            <form action="<?= site_url('admin/questions/' . $q['id'] . '/delete') ?>" method="post"
                                  data-confirm="Soal akan dihapus atau dinonaktifkan jika sudah tercatat pada riwayat ujian."
                                  data-confirm-title="Hapus Soal Ini?"
                                  data-confirm-btn="Ya, Hapus"
                                  data-confirm-variant="danger">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if (isset($pager) && $pager->getPageCount() > 1): ?>
        <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
            <small class="text-muted">Halaman <?= esc($pager->getCurrentPage()) ?> dari <?= esc($pager->getPageCount()) ?> (Total <?= esc($pager->getTotal()) ?> soal)</small>
            <div><?= $pager->links() ?></div>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
