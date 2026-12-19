<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h4 class="fw-bold mb-1">
            <?php if (($reviewMode ?? null) === 'wrong'): ?>
                Bank Kesalahan (Ulangi Soal Salah)
            <?php elseif (($reviewMode ?? null) === 'bookmark'): ?>
                Soal Tersimpan (Bookmark)
            <?php else: ?>
                Mode Latihan Interaktif
            <?php endif; ?>
        </h4>
        <small class="text-muted">
            <?php if (($reviewMode ?? null) === 'wrong'): ?>
                Latih ulang soal yang sebelumnya belum tepat dari riwayat Try Out &amp; Latihan Anda
            <?php elseif (($reviewMode ?? null) === 'bookmark'): ?>
                Daftar soal sulit yang Anda tandai untuk dipelajari kembali
            <?php else: ?>
                <?= $subCategory !== '' ? 'Topik: ' . esc($subCategory) : 'Semua Sub-Materi' ?>
            <?php endif; ?>
            &bull; <?= count($questions) ?> Soal
        </small>
    </div>
    <a href="<?= site_url('latihan') ?>" class="btn btn-sm btn-light border">&larr; Kembali ke Latihan</a>
</div>

<?php if ($questions === []): ?>
    <div class="card">
        <div class="card-body text-center text-muted py-5">
            <?php if (($reviewMode ?? null) === 'wrong'): ?>
                <i class="bi bi-emoji-smile fs-1 d-block mb-2 text-success opacity-75"></i>
                Belum ada soal salah pada histori latihan/try out Anda untuk diulang. Pertahankan!
            <?php elseif (($reviewMode ?? null) === 'bookmark'): ?>
                <i class="bi bi-bookmark fs-1 d-block mb-2 opacity-50"></i>
                Belum ada soal yang disimpan ke Bookmark. Klik ikon Bookmark pada soal latihan atau pembahasan try out.
            <?php else: ?>
                Belum ada soal aktif untuk filter yang dipilih.
            <?php endif; ?>
        </div>
    </div>
<?php else: ?>
    <div id="practiceContainer"
         data-check-url="<?= esc(site_url('latihan/check-answer')) ?>"
         data-bookmark-base="<?= esc(rtrim(site_url('soal/bookmark'), '/')) ?>">
        <?php foreach ($questions as $idx => $q): ?>
            <?php $isBookmarked = ! empty($bookmarkedMap[(int) $q['id']]); ?>
            <div class="card mb-3 practice-card" data-question-id="<?= esc($q['id']) ?>">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <span class="fw-bold">Soal <?= $idx + 1 ?> <span class="text-muted fw-normal">dari <?= count($questions) ?></span></span>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge rounded-pill bg-primary-subtle text-primary-emphasis px-3 py-2">
                            <?= esc($q['category_code']) ?><?= ! empty($q['sub_category']) ? ' - ' . esc($q['sub_category']) : '' ?>
                        </span>
                        <button type="button"
                                class="btn btn-sm <?= $isBookmarked ? 'btn-warning text-dark' : 'btn-outline-warning text-dark' ?> btn-bookmark-q"
                                data-question-id="<?= esc($q['id']) ?>"
                                title="Simpan ke Bookmark">
                            <i class="bi bi-<?= $isBookmarked ? 'bookmark-fill' : 'bookmark' ?>"></i>
                        </button>
                    </div>
                </div>
                <div class="card-body p-4">
                    <p class="mb-3 lh-lg"><?= nl2br(esc($q['question_text'])) ?></p>

                    <div class="list-group border-0 mb-3">
                        <?php foreach ($q['options'] as $opt): ?>
                            <label class="list-group-item cat-option-item d-flex align-items-start gap-3 py-3 px-3">
                                <input type="radio"
                                       class="form-check-input mt-1 practice-radio flex-shrink-0"
                                       name="practice_q_<?= esc($q['id']) ?>"
                                       value="<?= esc($opt['id']) ?>">
                                <span>
                                    <strong class="me-1"><?= esc($opt['option_label']) ?>.</strong>
                                    <?= esc($opt['option_text']) ?>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>

                    <button type="button" class="btn btn-sm btn-primary btn-check-practice px-3" data-question-id="<?= esc($q['id']) ?>">
                        <i class="bi bi-check-circle me-1"></i> Cek Jawaban &amp; Pembahasan
                    </button>

                    <div class="practice-feedback mt-3 d-none" id="feedback_<?= esc($q['id']) ?>"></div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const container = document.getElementById('practiceContainer');
    if (!container) return;
    const checkUrl = container.dataset.checkUrl;

    const getCsrf = () => ({
        token: document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
        header: document.querySelector('meta[name="csrf-header"]')?.getAttribute('content') || 'X-CSRF-TOKEN',
    });

    const updateCsrf = (hash) => {
        if (hash) {
            document.querySelector('meta[name="csrf-token"]')?.setAttribute('content', hash);
        }
    };

    document.querySelectorAll('.btn-check-practice').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const qId = btn.dataset.questionId;
            const checked = document.querySelector(`input[name="practice_q_${qId}"]:checked`);
            const feedbackEl = document.getElementById(`feedback_${qId}`);

            if (!checked) {
                if (window.CpnsUI) {
                    window.CpnsUI.alert({ title: 'Belum Memilih Jawaban', message: 'Silakan pilih salah satu opsi A–E terlebih dahulu.', variant: 'info' });
                }
                return;
            }

            btn.disabled = true;
            const csrf = getCsrf();

            try {
                const res = await fetch(checkUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
                        'X-Requested-With': 'XMLHttpRequest',
                        [csrf.header]: csrf.token,
                    },
                    body: new URLSearchParams({
                        question_id: qId,
                        selected_option_id: checked.value,
                    }).toString(),
                });

                const data = await res.json();
                updateCsrf(data.csrf_hash);

                if (!res.ok || data.status !== 'ok') {
                    if (window.CpnsUI) {
                        window.CpnsUI.alert({ title: 'Gagal Memeriksa', message: data.message || 'Gagal memeriksa jawaban.', variant: 'warning' });
                    }
                    btn.disabled = false;
                    return;
                }

                const escapeHtml = (str) => String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');

                const safeLabel = escapeHtml(data.correct_label);
                const safeExp = escapeHtml(data.explanation).replace(/\r?\n/g, '<br>');
                const alertClass = data.is_correct ? 'alert-success' : (data.scoring_type === 'scale' && data.score_earned >= 3 ? 'alert-info' : 'alert-warning');
                const titleText = data.scoring_type === 'scale'
                    ? `Skor diperoleh: +${escapeHtml(data.score_earned)} (Opsi Terbaik: ${safeLabel})`
                    : (data.is_correct ? `Benar! (+${escapeHtml(data.score_earned)} poin)` : `Kurang tepat. Kunci jawaban: ${safeLabel}`);

                feedbackEl.dataset.noAutohide = '1';
                feedbackEl.className = `alert ${alertClass} border-0 rounded-3 mt-3 mb-0`;
                feedbackEl.innerHTML = `<div class="fw-bold mb-1">${titleText}</div><div class="small">${safeExp}</div>`;
                feedbackEl.classList.remove('d-none');

                document.querySelectorAll(`input[name="practice_q_${qId}"]`).forEach(r => r.disabled = true);
            } catch (e) {
                if (window.CpnsUI) {
                    window.CpnsUI.alert({ title: 'Koneksi Terganggu', message: 'Terjadi gangguan koneksi. Silakan coba lagi.', variant: 'danger' });
                }
                btn.disabled = false;
            }
        });
    });

    const bookmarkBase = container.dataset.bookmarkBase;
    document.querySelectorAll('.btn-bookmark-q').forEach((btn) => {
        btn.addEventListener('click', async () => {
            if (!bookmarkBase) return;
            const qId = btn.dataset.questionId;
            const csrf = getCsrf();
            btn.disabled = true;
            try {
                const res = await fetch(`${bookmarkBase}/${qId}`, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        [csrf.header]: csrf.token,
                    },
                });
                const data = await res.json();
                updateCsrf(data.csrf_hash);
                if (res.ok && data.status === 'ok') {
                    const marked = Boolean(data.bookmarked);
                    btn.className = `btn btn-sm ${marked ? 'btn-warning text-dark' : 'btn-outline-warning text-dark'} btn-bookmark-q`;
                    btn.innerHTML = `<i class="bi bi-${marked ? 'bookmark-fill' : 'bookmark'}"></i>`;
                } else if (window.CpnsUI) {
                    window.CpnsUI.alert({ title: 'Bookmark', message: data.message || 'Gagal memperbarui bookmark.', variant: 'warning' });
                }
            } catch (e) {
            } finally {
                btn.disabled = false;
            }
        });
    });
});
</script>
<?= $this->endSection() ?>
