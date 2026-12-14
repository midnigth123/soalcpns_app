<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<h3 class="fw-bold mb-3">Kelola Pengguna &amp; Akses Premium</h3>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Akses Paket</th>
                    <th>Status Akun</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                    <?php $isPrem = (int) ($u['is_premium'] ?? 0) === 1 || $u['role'] === 'admin'; ?>
                    <tr>
                        <td class="fw-semibold">
                            <?= esc($u['name']) ?>
                            <?php if (! empty($u['target_instansi'])): ?>
                                <div class="small text-muted fw-normal"><?= esc($u['target_instansi']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?= esc($u['email']) ?></td>
                        <td>
                            <span class="badge bg-<?= $u['role'] === 'admin' ? 'dark' : 'primary-subtle text-primary-emphasis' ?>">
                                <?= esc(strtoupper($u['role'])) ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($u['role'] === 'admin'): ?>
                                <span class="badge rounded-pill bg-success-subtle text-success-emphasis">Full (Admin)</span>
                            <?php elseif ($isPrem): ?>
                                <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                    <i class="bi bi-gem me-1"></i>Premium
                                </span>
                            <?php else: ?>
                                <span class="badge rounded-pill bg-light text-muted border">Free (TIU saja)</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge bg-<?= (int) $u['is_active'] === 1 ? 'success' : 'secondary' ?>">
                                <?= (int) $u['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                            </span>
                        </td>
                        <td>
                            <?php if ((int) $u['id'] !== (int) session()->get('user_id')): ?>
                                <div class="d-flex gap-1 flex-wrap">
                                    <?php if ($u['role'] !== 'admin'): ?>
                                        <form action="<?= site_url('admin/users/' . $u['id'] . '/toggle-premium') ?>" method="post" class="m-0">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-sm btn-outline-<?= $isPrem ? 'secondary' : 'warning' ?>">
                                                <?= $isPrem ? 'Cabut Premium' : 'Aktifkan Premium' ?>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    <form action="<?= site_url('admin/users/' . $u['id'] . '/toggle-active') ?>" method="post" class="m-0">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-outline-<?= (int) $u['is_active'] === 1 ? 'danger' : 'success' ?>">
                                            <?= (int) $u['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>
                                        </button>
                                    </form>
                                </div>
                            <?php else: ?>
                                <span class="small text-muted">Akun aktif</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
