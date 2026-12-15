<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h3 class="fw-bold mb-0">Kelola Pengguna &amp; Akses Premium</h3>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <?php $smtpReady = ! empty($emailSettings['smtp_user']) && ! empty($emailSettings['has_password']); ?>
        <button type="button" class="btn btn-sm <?= $smtpReady ? 'btn-outline-success' : 'btn-outline-warning' ?>"
                data-bs-toggle="modal" data-bs-target="#emailSettingsModal">
            <i class="bi bi-envelope-check me-1"></i>
            <?= $smtpReady ? 'Email Reset: Aktif (Gmail)' : 'Atur Email Reset (Gmail)' ?>
        </button>
        <form method="get" class="d-flex gap-2 m-0" style="width: 280px;">
            <input type="text" name="q" class="form-control form-control-sm" placeholder="Cari nama, email, instansi..." value="<?= esc($search ?? '') ?>">
            <button type="submit" class="btn btn-sm btn-outline-primary flex-shrink-0">Cari</button>
        </form>
    </div>
</div>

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
                    <?php $isPrem = $u['role'] === 'admin' || (int) ($u['is_premium'] ?? 0) === 1; ?>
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
                                    <i class="bi bi-gem me-1"></i>Premium Lifetime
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
                            <?php $isSelf = ((int) $u['id'] === (int) session()->get('user_id')); ?>
                            <div class="d-flex gap-1 flex-wrap align-items-center">
                                <button type="button"
                                        class="btn btn-sm btn-outline-primary edit-user-btn"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editUserModal"
                                        data-id="<?= esc($u['id']) ?>"
                                        data-name="<?= esc($u['name']) ?>"
                                        data-email="<?= esc($u['email']) ?>"
                                        data-instansi="<?= esc($u['target_instansi'] ?? '') ?>"
                                        data-role="<?= esc($u['role']) ?>"
                                        data-premium="<?= (int) ($u['is_premium'] ?? 0) === 1 ? '1' : '0' ?>"
                                        data-active="<?= (int) $u['is_active'] === 1 ? '1' : '0' ?>"
                                        data-self="<?= $isSelf ? '1' : '0' ?>">
                                    <i class="bi bi-pencil-square me-1"></i>Edit
                                </button>
                                <?php if (! $isSelf): ?>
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
                                <?php else: ?>
                                    <span class="badge bg-light text-muted border">Akun Anda</span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if (isset($pager) && $pager->getPageCount() > 1): ?>
        <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
            <small class="text-muted">Halaman <?= esc($pager->getCurrentPage()) ?> dari <?= esc($pager->getPageCount()) ?> (Total <?= esc($pager->getTotal()) ?> pengguna)</small>
            <div><?= $pager->links() ?></div>
        </div>
    <?php endif; ?>
</div>

<!-- Modal Pengaturan Gmail SMTP Reset Kata Sandi -->
<div class="modal fade" id="emailSettingsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="<?= site_url('admin/users/email-settings') ?>" method="post" class="modal-content soft-dialog-card">
            <?= csrf_field() ?>
            <div class="modal-header px-4 py-3">
                <div>
                    <h5 class="modal-title fw-bold mb-0">Atur Gmail SMTP (Reset Kata Sandi)</h5>
                    <small class="text-muted">Agar peserta bisa klik &ldquo;Lupa kata sandi?&rdquo; dan langsung menerima email.</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="p-3 rounded-3 bg-light border small text-muted mb-3">
                    <div class="fw-semibold text-dark mb-1"><i class="bi bi-google me-1 text-danger"></i> Cara Mendapatkan App Password Gmail:</div>
                    <ol class="mb-0 ps-3">
                        <li>Aktifkan <strong>2-Step Verification</strong> di akun Google yang akan dipakai sebagai pengirim.</li>
                        <li>Buka <a href="https://myaccount.google.com/apppasswords" target="_blank" rel="noopener noreferrer" class="fw-semibold text-decoration-none">Google App Passwords <i class="bi bi-box-arrow-up-right"></i></a> lalu buat sandi aplikasi baru (16 huruf).</li>
                        <li>Masukkan email Gmail tersebut dan tempel 16 huruf App Password di bawah ini (<strong>bukan</strong> password login Gmail biasa).</li>
                    </ol>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">Alamat Gmail Pengirim</label>
                    <input type="email" name="smtp_user" class="form-control" placeholder="emailanda@gmail.com"
                           value="<?= esc($emailSettings['smtp_user'] ?? '') ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">
                        App Password Gmail (16 Karakter)
                        <?php if (! empty($emailSettings['has_password'])): ?>
                            <span class="badge bg-success-subtle text-success-emphasis ms-1">Sudah Tersimpan</span>
                        <?php endif; ?>
                    </label>
                    <div class="input-group">
                        <input type="password" name="smtp_pass" id="smtpPassInput" class="form-control" autocomplete="new-password"
                               placeholder="<?= ! empty($emailSettings['has_password']) ? 'Isi ulang App Password baru jika gagal autentikasi' : 'Contoh: abcd efgh ijkl mnop' ?>">
                        <button type="button" class="btn btn-outline-secondary" id="toggleSmtpPassBtn" title="Lihat/Sembunyikan">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold text-secondary">Nama Pengirim</label>
                        <input type="text" name="from_name" class="form-control form-control-sm"
                               value="<?= esc($emailSettings['from_name'] ?? 'CAT CPNS') ?>" required>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold text-secondary">SMTP Host</label>
                        <input type="text" name="smtp_host" class="form-control form-control-sm"
                               value="<?= esc($emailSettings['smtp_host'] ?? 'smtp.gmail.com') ?>" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold text-secondary">SMTP Port</label>
                        <input type="number" name="smtp_port" class="form-control form-control-sm"
                               value="<?= esc($emailSettings['smtp_port'] ?? 587) ?>" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold text-secondary">Enkripsi</label>
                        <select name="smtp_crypto" class="form-select form-select-sm">
                            <option value="tls" <?= ($emailSettings['smtp_crypto'] ?? 'tls') === 'tls' ? 'selected' : '' ?>>TLS (Port 587)</option>
                            <option value="ssl" <?= ($emailSettings['smtp_crypto'] ?? '') === 'ssl' ? 'selected' : '' ?>>SSL (Port 465)</option>
                        </select>
                    </div>
                </div>
                <?php
                $adminEmail   = trim((string) (session()->get('user_email') ?? ''));
                $isDummyAdmin = $adminEmail === '' || (bool) preg_match('/\.(test|local|localhost|example|invalid)$/i', $adminEmail);
                ?>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="send_test" value="1" id="sendTestMailCheck" checked>
                    <label class="form-check-label small" for="sendTestMailCheck">
                        <?php if ($isDummyAdmin): ?>
                            Langsung kirim 1 email uji coba ke Alamat Gmail Pengirim di atas
                        <?php else: ?>
                            Langsung kirim 1 email uji coba ke email Admin (<?= esc($adminEmail) ?>)
                        <?php endif; ?>
                    </label>
                </div>
            </div>
            <div class="modal-footer px-4 py-3">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary px-4">Simpan &amp; Uji Email</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Pengguna (Peserta & Admin) -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="editUserForm" method="post" class="modal-content soft-dialog-card">
            <?= csrf_field() ?>
            <div class="modal-header px-4 py-3">
                <div>
                    <h5 class="modal-title fw-bold mb-0">Edit Data Pengguna</h5>
                    <small class="text-muted" id="euSubtitle">Perbarui profil, hak akses, atau kata sandi pengguna.</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">Nama Lengkap</label>
                    <input type="text" name="name" id="euName" class="form-control" minlength="3" maxlength="120" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">Alamat Email</label>
                    <input type="email" name="email" id="euEmail" class="form-control" maxlength="150" required>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-7">
                        <label class="form-label small fw-semibold text-secondary">Instansi Tujuan</label>
                        <input type="text" name="target_instansi" id="euInstansi" class="form-control" maxlength="150" placeholder="Opsional (mis. Kemenkumham / BKN)">
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold text-secondary">Role Akun</label>
                        <select name="role" id="euRole" class="form-select">
                            <option value="peserta">PESERTA</option>
                            <option value="admin">ADMIN</option>
                        </select>
                        <input type="hidden" id="euRoleHidden" value="admin" disabled>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">Kata Sandi Baru <span class="text-muted fw-normal">(Opsional)</span></label>
                    <div class="input-group">
                        <input type="password" name="new_password" id="euPassword" class="form-control" minlength="6" maxlength="100"
                               placeholder="Kosongkan jika tidak ingin mengubah kata sandi" autocomplete="new-password">
                        <button type="button" class="btn btn-outline-secondary" id="euTogglePass" title="Lihat/Sembunyikan">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                    <div class="form-text">Minimal 6 karakter jika ingin mengganti kata sandi.</div>
                </div>
                <div class="d-flex flex-wrap gap-4 pt-2 border-top">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_premium" value="1" id="euPremium">
                        <label class="form-check-label fw-semibold small" for="euPremium">Premium Lifetime</label>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="euActive">
                        <input type="hidden" id="euActiveHidden" value="1" disabled>
                        <label class="form-check-label fw-semibold small" for="euActive">Akun Aktif</label>
                    </div>
                </div>
                <div class="small text-muted mt-2 d-none" id="euSelfNote">
                    <i class="bi bi-info-circle me-1"></i> Role &amp; status aktif akun Anda sendiri dikunci agar tidak terkunci dari panel Admin.
                </div>
            </div>
            <div class="modal-footer px-4 py-3">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary px-4">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const baseUserUrl = '<?= rtrim(site_url('admin/users'), '/') ?>';
    const form = document.getElementById('editUserForm');
    const nameEl = document.getElementById('euName');
    const emailEl = document.getElementById('euEmail');
    const instansiEl = document.getElementById('euInstansi');
    const roleEl = document.getElementById('euRole');
    const roleHidden = document.getElementById('euRoleHidden');
    const passEl = document.getElementById('euPassword');
    const togglePassBtn = document.getElementById('euTogglePass');
    const premEl = document.getElementById('euPremium');
    const activeEl = document.getElementById('euActive');
    const activeHidden = document.getElementById('euActiveHidden');
    const selfNote = document.getElementById('euSelfNote');

    const syncPremiumSwitchForRole = () => {
        if (!roleEl || !premEl) return;
        if (roleEl.value === 'admin') {
            premEl.checked = true;
            premEl.disabled = true;
        } else {
            premEl.disabled = false;
        }
    };

    if (roleEl) {
        roleEl.addEventListener('change', syncPremiumSwitchForRole);
    }

    const bindPasswordToggle = (btn, input) => {
        if (!btn || !input) return;
        btn.addEventListener('click', () => {
            const isPwd = input.type === 'password';
            input.type = isPwd ? 'text' : 'password';
            const icon = btn.querySelector('i');
            if (icon) {
                icon.className = isPwd ? 'bi bi-eye-slash' : 'bi bi-eye';
            }
        });
    };

    bindPasswordToggle(togglePassBtn, passEl);
    bindPasswordToggle(document.getElementById('toggleSmtpPassBtn'), document.getElementById('smtpPassInput'));

    document.querySelectorAll('.edit-user-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!form) return;
            const isSelf = btn.dataset.self === '1';
            form.action = `${baseUserUrl}/${btn.dataset.id}/update`;
            nameEl.value = btn.dataset.name || '';
            emailEl.value = btn.dataset.email || '';
            instansiEl.value = btn.dataset.instansi || '';
            roleEl.value = btn.dataset.role || 'peserta';
            passEl.value = '';
            passEl.type = 'password';
            const icon = togglePassBtn?.querySelector('i');
            if (icon) icon.className = 'bi bi-eye';

            premEl.checked = btn.dataset.premium === '1';
            activeEl.checked = btn.dataset.active === '1';

            roleEl.disabled = isSelf;
            roleHidden.disabled = !isSelf;
            roleHidden.name = isSelf ? 'role' : '';

            activeEl.disabled = isSelf;
            activeHidden.disabled = !isSelf;
            activeHidden.name = isSelf ? 'is_active' : '';

            if (selfNote) {
                selfNote.classList.toggle('d-none', !isSelf);
            }
            syncPremiumSwitchForRole();
        });
    });

    <?php $failedEditUserId = (int) (session()->getFlashdata('edit_user_id') ?? 0); ?>
    <?php if ($failedEditUserId > 0): ?>
    const targetEditBtn = document.querySelector('.edit-user-btn[data-id="<?= $failedEditUserId ?>"]');
    if (targetEditBtn) {
        targetEditBtn.click();
        nameEl.value = <?= json_encode((string) old('name', '', false), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        emailEl.value = <?= json_encode((string) old('email', '', false), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        instansiEl.value = <?= json_encode((string) old('target_instansi', '', false), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        if (typeof bootstrap !== 'undefined') {
            bootstrap.Modal.getOrCreateInstance(document.getElementById('editUserModal')).show();
        }
    }
    <?php endif; ?>
});
</script>
<?= $this->endSection() ?>
