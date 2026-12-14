<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="fw-bold mb-0">Kelola Materi Belajar</h3>
    <a href="<?= site_url('admin/materials/create') ?>" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i> Tambah Materi
    </a>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Kategori</th>
                    <th>Judul</th>
                    <th>Urutan</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($materials as $mat): ?>
                    <tr>
                        <td><span class="badge bg-primary-subtle text-primary-emphasis"><?= esc($mat['category_code']) ?></span></td>
                        <td class="fw-semibold"><?= esc($mat['title']) ?></td>
                        <td><?= esc($mat['sort_order']) ?></td>
                        <td>
                            <span class="badge bg-<?= $mat['status'] === 'published' ? 'success' : 'secondary' ?>">
                                <?= esc($mat['status']) ?>
                            </span>
                        </td>
                        <td class="d-flex gap-1">
                            <a href="<?= site_url('admin/materials/' . $mat['id'] . '/edit') ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                            <form action="<?= site_url('admin/materials/' . $mat['id'] . '/delete') ?>" method="post"
                                  data-confirm="Materi yang dihapus tidak dapat dikembalikan."
                                  data-confirm-title="Hapus Materi?"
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
</div>
<?= $this->endSection() ?>
