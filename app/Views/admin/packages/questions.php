<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="mb-3">
    <a href="<?= site_url('admin/packages') ?>" class="btn btn-sm btn-outline-secondary">&larr; Kembali ke Paket Try Out</a>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-bold d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span>Pilih Soal untuk: <?= esc($package['title']) ?></span>
        <span class="small text-muted fw-normal" id="pkgSelectedCounter"><?= count($assignedIds) ?> dipilih dari <?= count($allQuestions) ?> soal</span>
    </div>
    <div class="card-body">
        <div class="row g-2 align-items-center mb-3">
            <div class="col-md-5">
                <input type="text" id="pkgQuestionSearch" class="form-control form-control-sm" placeholder="Cari pertanyaan / sub-materi...">
            </div>
            <div class="col-md-3">
                <select id="pkgCategoryFilter" class="form-select form-select-sm">
                    <option value="">Semua Kategori</option>
                    <option value="TWK">TWK</option>
                    <option value="TIU">TIU</option>
                    <option value="TKP">TKP</option>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2 justify-content-md-end">
                <button type="button" class="btn btn-sm btn-outline-primary" id="btnSelectVisible">Pilih Terlihat</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="btnClearVisible">Lepas Terlihat</button>
            </div>
        </div>
        <form action="<?= site_url('admin/packages/' . $package['id'] . '/questions') ?>" method="post" id="syncPackageQuestionsForm">
            <?= csrf_field() ?>
            <input type="hidden" name="packed_question_ids" id="packedQuestionIds" value="">
            <div class="table-responsive mb-3" style="max-height: 65vh;">
                <table class="table table-hover align-middle" id="pkgQuestionsTable">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 50px;">Pilih</th>
                            <th>ID</th>
                            <th>Kategori</th>
                            <th>Pertanyaan</th>
                            <th>Tipe</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($allQuestions as $q): ?>
                            <?php $searchHay = mb_strtolower((string) ($q['question_text'] ?? '') . ' ' . (string) ($q['sub_category'] ?? '')); ?>
                            <tr class="pkg-q-row"
                                style="content-visibility: auto; contain-intrinsic-size: 54px;"
                                data-cat="<?= esc(strtoupper((string) ($q['category_code'] ?? ''))) ?>"
                                data-search="<?= esc($searchHay) ?>">
                                <td>
                                    <input type="checkbox" class="form-check-input pkg-q-checkbox" name="question_ids[]"
                                           value="<?= esc($q['id']) ?>"
                                        <?= in_array((int) $q['id'], $assignedIds, true) ? 'checked' : '' ?>>
                                </td>
                                <td>#<?= esc($q['id']) ?></td>
                                <td><span class="badge bg-primary-subtle text-primary-emphasis"><?= esc($q['category_code']) ?></span></td>
                                <td class="small"><?= esc(mb_strimwidth((string) $q['question_text'], 0, 100, '...')) ?></td>
                                <td><span class="badge bg-light text-dark border"><?= esc($q['scoring_type']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <button type="submit" class="btn btn-primary">Simpan Komposisi Soal</button>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('syncPackageQuestionsForm');
    const packedInput = document.getElementById('packedQuestionIds');
    const searchInput = document.getElementById('pkgQuestionSearch');
    const catSelect = document.getElementById('pkgCategoryFilter');
    const counterEl = document.getElementById('pkgSelectedCounter');
    const rows = Array.from(document.querySelectorAll('.pkg-q-row'));

    const updateCounter = () => {
        if (!counterEl) return;
        const checkedCount = document.querySelectorAll('.pkg-q-checkbox:checked').length;
        counterEl.textContent = `${checkedCount} dipilih dari ${rows.length} soal`;
    };

    const applyFilter = () => {
        const term = (searchInput?.value || '').trim().toLowerCase();
        const cat = catSelect?.value || '';
        rows.forEach((row) => {
            const matchCat = !cat || row.dataset.cat === cat;
            const matchText = !term || (row.dataset.search || '').includes(term);
            row.classList.toggle('d-none', !(matchCat && matchText));
        });
    };

    searchInput?.addEventListener('input', applyFilter);
    catSelect?.addEventListener('change', applyFilter);
    document.querySelectorAll('.pkg-q-checkbox').forEach((cb) => cb.addEventListener('change', updateCounter));

    document.getElementById('btnSelectVisible')?.addEventListener('click', () => {
        rows.forEach((row) => {
            if (!row.classList.contains('d-none')) {
                const cb = row.querySelector('.pkg-q-checkbox');
                if (cb) cb.checked = true;
            }
        });
        updateCounter();
    });

    document.getElementById('btnClearVisible')?.addEventListener('click', () => {
        rows.forEach((row) => {
            if (!row.classList.contains('d-none')) {
                const cb = row.querySelector('.pkg-q-checkbox');
                if (cb) cb.checked = false;
            }
        });
        updateCounter();
    });

    if (form && packedInput) {
        form.addEventListener('submit', () => {
            const checkboxes = form.querySelectorAll('input[name="question_ids[]"]');
            const selectedIds = [];
            checkboxes.forEach((cb) => {
                if (cb.checked) {
                    const id = parseInt(cb.value, 10);
                    if (id > 0) selectedIds.push(id);
                }
                cb.disabled = true;
            });
            packedInput.value = JSON.stringify(selectedIds);
        });
    }
});
</script>
<?= $this->endSection() ?>
