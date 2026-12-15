<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php $summary = $parsed['summary']; ?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h3 class="fw-bold mb-1">Preview &amp; Verifikasi Hasil Import PDF</h3>
        <p class="text-muted mb-0">Periksa soal, kunci jawaban, dan pembahasan sebelum disimpan ke Bank Soal.</p>
    </div>
    <a href="<?= site_url('admin/questions/import') ?>" class="btn btn-sm btn-light border">&larr; Unggah Ulang</a>
</div>

<!-- Ringkasan Deteksi -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card p-3 text-center">
            <div class="small text-muted">Total Terdeteksi</div>
            <div class="fs-3 fw-bold text-primary"><?= esc($summary['total']) ?> Soal</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card p-3 text-center">
            <div class="small text-muted">TWK</div>
            <div class="fs-3 fw-bold"><?= esc($summary['by_category']['TWK'] ?? 0) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card p-3 text-center">
            <div class="small text-muted">TIU</div>
            <div class="fs-3 fw-bold"><?= esc($summary['by_category']['TIU'] ?? 0) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card p-3 text-center">
            <div class="small text-muted">TKP</div>
            <div class="fs-3 fw-bold"><?= esc($summary['by_category']['TKP'] ?? 0) ?></div>
        </div>
    </div>
</div>

<?php if ($summary['missing_keys'] > 0): ?>
    <div class="alert alert-warning border-0 shadow-sm rounded-4 mb-4">
        <i class="bi bi-exclamation-circle-fill me-1"></i>
        Ada <strong><?= esc($summary['missing_keys']) ?></strong> soal yang kunci jawabannya belum terdeteksi otomatis. Anda dapat memilih kunci jawabannya secara manual di daftar bawah.
    </div>
<?php endif; ?>

<form action="<?= site_url('admin/questions/import/commit') ?>" method="post" id="importCommitForm">
    <?= csrf_field() ?>
    <input type="hidden" name="import_token" value="<?= esc($token) ?>">
    <input type="hidden" name="default_question_type" value="<?= esc($defaultQuestionType) ?>">
    <input type="hidden" name="packed_items_json" id="packedItemsJson" value="">

    <!-- Pengaturan Paket & Skoring TKP -->
    <div class="card mb-4">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="fw-bold">Pengaturan Penyimpanan &amp; Pemisahan Tipe</span>
            <span class="badge rounded-pill px-3 py-2 <?= $defaultQuestionType === 'tryout' ? 'bg-primary-subtle text-primary-emphasis' : 'bg-success-subtle text-success-emphasis' ?>">
                Rekomendasi Otomatis: <?= $defaultQuestionType === 'tryout' ? 'Paket Try Out CAT SKD' : 'Latihan Per Sub-Materi' ?>
            </span>
        </div>
        <div class="card-body p-4">
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-secondary">Judul Paket Try Out</label>
                    <input type="text" name="package_title" class="form-control" value="<?= esc($packageTitle) ?>" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold text-secondary">Durasi (Menit)</label>
                    <input type="number" name="duration_minutes" class="form-control" min="1" value="<?= esc($durationMins) ?>" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold text-secondary">Akses Paket</label>
                    <select name="access_level" class="form-select">
                        <option value="premium" selected>Premium (Kunci)</option>
                        <option value="free">Gratis (Free)</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold text-secondary">Opsi Lain TKP</label>
                    <select name="tkp_other_weight" class="form-select">
                        <option value="1">1 Poin</option>
                        <option value="2">2 Poin</option>
                        <option value="3" selected>3 Poin</option>
                        <option value="4">4 Poin</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-secondary">Mode Penyimpanan</label>
                    <select name="package_mode" class="form-select">
                        <option value="auto_split" selected>Pecah Otomatis (Try Out &rarr; Paket Try Out, Latihan &rarr; Paket Latihan)</option>
                        <option value="combined">Jadikan Semua ke 1 Paket Try Out</option>
                        <option value="none">Simpan ke Bank Soal Saja Tanpa Buat Paket</option>
                    </select>
                </div>
            </div>

            <div class="row g-2 align-items-center mt-3 pt-3 border-top">
                <div class="col-auto small fw-semibold text-secondary">
                    <i class="bi bi-funnel me-1"></i> Set Tipe Massal:
                </div>
                <div class="col-auto">
                    <select id="bulkPoolSelect" class="form-select form-select-sm" style="width: 170px;">
                        <option value="tryout" <?= $defaultQuestionType === 'tryout' ? 'selected' : '' ?>>Try Out CAT SKD</option>
                        <option value="practice" <?= $defaultQuestionType === 'practice' ? 'selected' : '' ?>>Latihan Sub-Materi</option>
                    </select>
                </div>
                <div class="col-auto me-3">
                    <button type="button" id="applyBulkPoolBtn" class="btn btn-sm btn-outline-primary">
                        Terapkan Tipe
                    </button>
                </div>

                <div class="col-auto small fw-semibold text-secondary">
                    <i class="bi bi-tags me-1"></i> Set Sub-Materi Massal:
                </div>
                <div class="col-sm-4 col-md-3">
                    <input type="text" id="bulkSubCategoryInput" class="form-control form-control-sm" placeholder="Contoh: Analogi / Silogisme / Pelayanan Publik">
                </div>
                <div class="col-auto">
                    <button type="button" id="applyBulkSubCategoryBtn" class="btn btn-sm btn-outline-primary">
                        Terapkan Sub-Materi
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Daftar Soal Hasil Parse -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" id="toggleAllQuestions" checked>
            <label class="form-check-label fw-semibold" for="toggleAllQuestions">Pilih Semua Soal</label>
        </div>
        <button type="submit" class="btn btn-primary px-4">
            <i class="bi bi-cloud-check-fill me-1"></i> Simpan ke Bank Soal &amp; Aktifkan
        </button>
    </div>

    <?php foreach ($parsed['questions'] as $idx => $q): ?>
        <?php $qPool = $q['question_type'] ?? $defaultQuestionType; ?>
        <div class="card mb-3">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="form-check m-0">
                    <input class="form-check-input include-checkbox" type="checkbox" name="include[]" value="<?= $idx ?>" id="inc_<?= $idx ?>" checked>
                    <label class="form-check-label fw-bold" for="inc_<?= $idx ?>">
                        No. <?= esc($q['number']) ?>
                        <?php if (! empty($q['sub_category'])): ?>
                            <span class="badge bg-light text-dark border ms-1"><?= esc($q['sub_category']) ?></span>
                        <?php endif; ?>
                    </label>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2">
                    <select name="items[<?= $idx ?>][question_type]" class="form-select form-select-sm pool-select" style="width: 130px;">
                        <option value="tryout" <?= $qPool === 'tryout' ? 'selected' : '' ?>>Try Out</option>
                        <option value="practice" <?= $qPool === 'practice' ? 'selected' : '' ?>>Latihan</option>
                    </select>
                    <select name="items[<?= $idx ?>][category_code]" class="form-select form-select-sm" style="width: 92px;">
                        <option value="TWK" <?= $q['category_code'] === 'TWK' ? 'selected' : '' ?>>TWK</option>
                        <option value="TIU" <?= $q['category_code'] === 'TIU' ? 'selected' : '' ?>>TIU</option>
                        <option value="TKP" <?= $q['category_code'] === 'TKP' ? 'selected' : '' ?>>TKP</option>
                    </select>
                    <input type="text" name="items[<?= $idx ?>][sub_category]" class="form-control form-control-sm sub-category-input"
                           value="<?= esc($q['sub_category'] ?? '') ?>" placeholder="Sub-materi..." style="width: 160px;">
                    <select name="items[<?= $idx ?>][correct_option]" class="form-select form-select-sm" style="width: 112px;">
                        <option value="">-- Kunci --</option>
                        <?php foreach (['A', 'B', 'C', 'D', 'E'] as $lbl): ?>
                            <option value="<?= $lbl ?>" <?= $q['correct_option'] === $lbl ? 'selected' : '' ?>>Kunci: <?= $lbl ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="card-body p-3 p-lg-4">
                <div class="mb-3">
                    <textarea name="items[<?= $idx ?>][question_text]" rows="2" class="form-control form-control-sm fw-medium"><?= esc($q['question_text']) ?></textarea>
                </div>

                <div class="row g-2 mb-3 small">
                    <?php foreach (['A', 'B', 'C', 'D', 'E'] as $lbl): ?>
                        <?php $isKey = ($q['correct_option'] === $lbl); ?>
                        <div class="col-md-6">
                            <div class="p-2 rounded-3 border <?= $isKey ? 'bg-success-subtle border-success-subtle' : 'bg-light' ?>">
                                <strong><?= $lbl ?>.</strong> <?= esc($q['options'][$lbl] ?? '') ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div>
                    <label class="form-label small text-muted mb-1">Pembahasan</label>
                    <textarea name="items[<?= $idx ?>][explanation]" rows="2" class="form-control form-control-sm"><?= esc($q['explanation']) ?></textarea>
                </div>
            </div>
        </div>
    <?php endforeach; ?>

    <div class="text-end mt-4">
        <button type="submit" class="btn btn-primary btn-lg px-5">
            <i class="bi bi-cloud-check-fill me-1"></i> Simpan Semua Soal Terpilih
        </button>
    </div>
</form>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const toggleAll = document.getElementById('toggleAllQuestions');
    if (toggleAll) {
        toggleAll.addEventListener('change', () => {
            document.querySelectorAll('.include-checkbox').forEach((cb) => {
                cb.checked = toggleAll.checked;
            });
        });
    }

    const bulkPoolSelect = document.getElementById('bulkPoolSelect');
    const applyPoolBtn   = document.getElementById('applyBulkPoolBtn');
    if (applyPoolBtn && bulkPoolSelect) {
        applyPoolBtn.addEventListener('click', () => {
            const val = bulkPoolSelect.value;
            document.querySelectorAll('.pool-select').forEach((sel) => {
                sel.value = val;
            });
        });
    }

    const bulkSubInput = document.getElementById('bulkSubCategoryInput');
    const applyBulkBtn = document.getElementById('applyBulkSubCategoryBtn');
    if (applyBulkBtn && bulkSubInput) {
        applyBulkBtn.addEventListener('click', () => {
            const val = bulkSubInput.value.trim();
            document.querySelectorAll('.sub-category-input').forEach((input) => {
                input.value = val;
            });
        });
    }

    // Kemas item preview menjadi satu JSON payload agar tidak terpotong batas max_input_vars PHP pada paket >145 soal
    const commitForm = document.getElementById('importCommitForm');
    const packedInput = document.getElementById('packedItemsJson');
    if (commitForm && packedInput) {
        commitForm.addEventListener('submit', () => {
            const include = [];
            const items = {};
            const perItemFields = commitForm.querySelectorAll('input[name^="include["], input[name^="items["], select[name^="items["], textarea[name^="items["]');

            commitForm.querySelectorAll('.include-checkbox:checked').forEach((cb) => {
                const idx = cb.value;
                include.push(parseInt(idx, 10));
                const getVal = (field) => {
                    const el = commitForm.querySelector(`[name="items[${idx}][${field}]"]`);
                    return el ? el.value : '';
                };
                items[idx] = {
                    question_type: getVal('question_type'),
                    category_code: getVal('category_code'),
                    sub_category: getVal('sub_category'),
                    correct_option: getVal('correct_option'),
                    question_text: getVal('question_text'),
                    explanation: getVal('explanation'),
                };
            });

            packedInput.value = JSON.stringify({ include, items });
            perItemFields.forEach((el) => {
                el.disabled = true;
            });
        });
    }
});
</script>
<?= $this->endSection() ?>
