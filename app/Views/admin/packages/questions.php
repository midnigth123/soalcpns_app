<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="mb-3">
    <a href="<?= site_url('admin/packages') ?>" class="btn btn-sm btn-outline-secondary">&larr; Kembali ke Paket Try Out</a>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-bold">Pilih Soal untuk: <?= esc($package['title']) ?></div>
    <div class="card-body">
        <form action="<?= site_url('admin/packages/' . $package['id'] . '/questions') ?>" method="post">
            <?= csrf_field() ?>
            <div class="table-responsive mb-3">
                <table class="table table-hover align-middle">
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
                            <tr>
                                <td>
                                    <input type="checkbox" class="form-check-input" name="question_ids[]"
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
