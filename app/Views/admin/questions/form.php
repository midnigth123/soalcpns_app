<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="mb-3">
    <a href="<?= site_url('admin/questions') ?>" class="btn btn-sm btn-outline-secondary">&larr; Kembali ke Bank Soal</a>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-bold"><?= esc($title) ?></div>
    <div class="card-body">
        <form action="<?= esc($action) ?>" method="post">
            <?= csrf_field() ?>
            <div class="row g-3 mb-3">
                <div class="col-md-3">
                    <label class="form-label">Tipe Bank Soal</label>
                    <?php $qType = old('question_type', $question['question_type'] ?? 'practice'); ?>
                    <select name="question_type" class="form-select" required>
                        <option value="practice" <?= $qType === 'practice' ? 'selected' : '' ?>>Latihan Sub-Materi</option>
                        <option value="tryout" <?= $qType === 'tryout' ? 'selected' : '' ?>>Khusus Try Out CAT</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Kategori</label>
                    <select name="category_id" id="categorySelect" class="form-select" required>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= esc($cat['id']) ?>"
                                    data-scoring="<?= esc($cat['scoring_type']) ?>"
                                <?= ((int) old('category_id', $question['category_id'] ?? 0) === (int) $cat['id']) ? 'selected' : '' ?>>
                                <?= esc($cat['code']) ?> - <?= esc($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Sub-Kategori</label>
                    <input type="text" name="sub_category" class="form-control"
                           placeholder="Misal: Pancasila / Silogisme / Pelayanan Publik"
                           value="<?= esc((string) old('sub_category', $question['sub_category'] ?? '', false)) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Tingkat Kesulitan</label>
                    <select name="difficulty" class="form-select" required>
                        <?php $diff = old('difficulty', $question['difficulty'] ?? 'medium'); ?>
                        <option value="easy" <?= $diff === 'easy' ? 'selected' : '' ?>>Easy</option>
                        <option value="medium" <?= $diff === 'medium' ? 'selected' : '' ?>>Medium</option>
                        <option value="hard" <?= $diff === 'hard' ? 'selected' : '' ?>>Hard</option>
                    </select>
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label class="form-label">Tipe Skoring</label>
                    <?php $scoringType = old('scoring_type', $question['scoring_type'] ?? 'fixed'); ?>
                    <select name="scoring_type" id="scoringTypeSelect" class="form-select" required>
                        <option value="fixed" <?= $scoringType === 'fixed' ? 'selected' : '' ?>>Fixed (TWK/TIU: Benar +5, Salah 0)</option>
                        <option value="scale" <?= $scoringType === 'scale' ? 'selected' : '' ?>>Scale (TKP: Bobot 1-5 tiap opsi)</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Skor Benar (Mode Fixed)</label>
                    <input type="number" name="correct_score" class="form-control" value="<?= esc((string) old('correct_score', $question['correct_score'] ?? 5, false)) ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Skor Salah (Mode Fixed)</label>
                    <input type="number" name="wrong_score" class="form-control" value="<?= esc((string) old('wrong_score', $question['wrong_score'] ?? 0, false)) ?>" required>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">Teks Pertanyaan</label>
                <textarea name="question_text" rows="4" class="form-control" required><?= esc((string) old('question_text', $question['question_text'] ?? '', false)) ?></textarea>
            </div>

            <h6 class="fw-bold mt-4 mb-2">Opsi Jawaban (A–E)</h6>
            <div class="table-responsive mb-3">
                <table class="table table-bordered align-middle">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 60px;">Opsi</th>
                            <th>Teks Pilihan</th>
                            <th class="fixed-col" style="width: 110px;">Kunci (TWK/TIU)</th>
                            <th class="scale-col" style="width: 120px;">Bobot (TKP 1-5)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (['A', 'B', 'C', 'D', 'E'] as $label): ?>
                            <?php $opt = $options[$label] ?? []; ?>
                            <tr>
                                <td class="text-center fw-bold"><?= $label ?></td>
                                <td>
                                    <input type="text" name="option_text[<?= $label ?>]" class="form-control form-control-sm"
                                           value="<?= esc((string) old("option_text.$label", $opt['option_text'] ?? '', false)) ?>" required>
                                </td>
                                <td class="text-center fixed-col">
                                    <input type="radio" name="correct_option" value="<?= $label ?>"
                                        <?= (old('correct_option') === $label || (! old('correct_option') && (int) ($opt['is_correct'] ?? 0) === 1)) ? 'checked' : '' ?>>
                                </td>
                                <td class="scale-col">
                                    <input type="number" name="option_weight[<?= $label ?>]" min="0" max="5"
                                           class="form-control form-control-sm"
                                           value="<?= esc((string) old("option_weight.$label", $opt['score_weight'] ?? 1, false)) ?>">
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="mb-3">
                <label class="form-label">Pembahasan Soal</label>
                <textarea name="explanation" rows="3" class="form-control"><?= esc((string) old('explanation', $question['explanation'] ?? '', false)) ?></textarea>
            </div>

            <div class="form-check mb-3">
                <input type="hidden" name="is_active" value="0">
                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="isActiveCheck"
                    <?= (int) old('is_active', $question['is_active'] ?? 1) === 1 ? 'checked' : '' ?>>
                <label class="form-check-label" for="isActiveCheck">Soal Aktif</label>
            </div>

            <button type="submit" class="btn btn-primary">Simpan Soal</button>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const scoringSelect = document.getElementById('scoringTypeSelect');
    const toggleColumns = () => {
        const isScale = scoringSelect.value === 'scale';
        document.querySelectorAll('.fixed-col').forEach(el => el.classList.toggle('d-none', isScale));
        document.querySelectorAll('.scale-col').forEach(el => el.classList.toggle('d-none', !isScale));
    };
    scoringSelect.addEventListener('change', toggleColumns);
    toggleColumns();
});
</script>
<?= $this->endSection() ?>
