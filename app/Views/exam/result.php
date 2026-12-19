<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php $isPassed = (int) $attempt['is_passed'] === 1; ?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h3 class="fw-bold mb-1">Rekap Nilai &amp; Pembahasan</h3>
        <p class="text-muted mb-0"><?= esc($package['title'] ?? 'Try Out CPNS') ?></p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= site_url('latihan/review?mode=wrong') ?>" class="btn btn-outline-danger">
            <i class="bi bi-arrow-repeat me-1"></i> Ulangi Soal Salah
        </a>
        <a href="<?= site_url('ranking?package_id=' . ($attempt['tryout_package_id'] ?? '')) ?>" class="btn btn-light border">
            <i class="bi bi-trophy text-warning me-1"></i> Lihat Peringkat
        </a>
        <?php $isPracticePkg = ($package['package_type'] ?? '') === 'latihan_kategori'; ?>
        <a href="<?= site_url($isPracticePkg ? 'latihan' : 'tryout') ?>" class="btn btn-primary">
            &larr; <?= $isPracticePkg ? 'Daftar Latihan' : 'Daftar Try Out' ?>
        </a>
    </div>
</div>

<!-- Banner Kelulusan + Ringkasan Skor -->
<div class="card border-0 mb-4 text-white"
     style="background: <?= $isPassed ? 'linear-gradient(135deg, #065f46 0%, #059669 100%)' : 'linear-gradient(135deg, #7f1d1d 0%, #dc2626 100%)' ?>;">
    <div class="card-body p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <span class="badge text-white rounded-pill px-3 py-2 mb-2" style="background: rgba(255, 255, 255, 0.18);">
                <?= $isPassed ? 'LULUS AMBANG BATAS (PASSING GRADE)' : 'BELUM MEMENUHI AMBANG BATAS' ?>
            </span>
            <h3 class="fw-bold mb-1">Skor Total SKD Anda: <span class="font-mono-timer"><?= esc($attempt['total_score']) ?></span></h3>
            <p class="mb-0 opacity-75 small">Simak detail evaluasi per subtes dan pembahasan soal di bawah ini.</p>
        </div>
        <div class="d-flex gap-3 text-center">
            <div class="px-3 py-2 rounded-3 bg-white bg-opacity-10">
                <div class="small opacity-75">TWK</div>
                <div class="fs-4 fw-bold font-mono-timer"><?= esc($attempt['twk_score']) ?></div>
            </div>
            <div class="px-3 py-2 rounded-3 bg-white bg-opacity-10">
                <div class="small opacity-75">TIU</div>
                <div class="fs-4 fw-bold font-mono-timer"><?= esc($attempt['tiu_score']) ?></div>
            </div>
            <div class="px-3 py-2 rounded-3 bg-white bg-opacity-10">
                <div class="small opacity-75">TKP</div>
                <div class="fs-4 fw-bold font-mono-timer"><?= esc($attempt['tkp_score']) ?></div>
            </div>
        </div>
    </div>
</div>

<!-- Detail Ambang Batas -->
<?php if ($passingSnapshot !== []): ?>
<div class="card mb-4">
    <div class="card-header fw-bold">Evaluasi Ambang Batas (Passing Grade)</div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Subtes</th>
                    <th>Jumlah Soal</th>
                    <th>Skor Anda</th>
                    <th>Passing Grade</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($passingSnapshot as $code => $row): ?>
                    <?php if (! empty($row['relevant'])): ?>
                        <tr>
                            <td class="fw-semibold"><?= esc($code) ?> - <?= esc($row['name']) ?></td>
                            <td><?= esc($row['question_count']) ?></td>
                            <td class="fw-bold text-primary"><?= esc($row['achieved']) ?></td>
                            <td><?= esc($row['passing_grade']) ?></td>
                            <td>
                                <?php if ($row['passed']): ?>
                                    <span class="badge rounded-pill bg-success-subtle text-success-emphasis">Lulus</span>
                                <?php else: ?>
                                    <span class="badge rounded-pill bg-danger-subtle text-danger-emphasis">Tidak Lulus</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- Analisis Manajemen Waktu CAT -->
<?php if (! empty($timeAnalysis) && ($timeAnalysis['answered_count'] ?? 0) > 0): ?>
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span class="fw-bold"><i class="bi bi-speedometer2 text-primary me-1"></i> Analisis Manajemen Waktu CAT</span>
        <span class="small text-muted">
            Total durasi: <strong><?= esc(gmdate('H:i:s', max(0, (int) $timeAnalysis['total_duration_sec']))) ?></strong>
            &bull; Rata-rata: <strong><?= esc($timeAnalysis['avg_sec_per_q']) ?> detik/soal</strong>
        </span>
    </div>
    <div class="card-body p-3 p-lg-4">
        <div class="row g-3">
            <?php foreach (($timeAnalysis['by_category'] ?? []) as $cCode => $cStat): ?>
                <?php if (($cStat['answered'] ?? 0) > 0): ?>
                    <div class="col-md-4">
                        <div class="p-3 rounded-3 bg-light border d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fw-bold text-dark"><?= esc($cCode) ?></div>
                                <div class="small text-muted"><?= esc($cStat['answered']) ?> soal dijawab</div>
                            </div>
                            <div class="text-end">
                                <div class="fw-bold text-primary font-mono-timer"><?= esc($cStat['avg_sec']) ?> dtk/soal</div>
                                <div class="small text-muted">~<?= esc((int) ceil($cStat['total_sec'] / 60)) ?> menit</div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Pembahasan Soal -->
<h5 class="fw-bold mb-3">Pembahasan Per Soal</h5>
<?php foreach ($questions as $idx => $q): ?>
    <?php
    $userAns      = $q['user_answer'];
    $selectedId   = (int) ($userAns['selected_option_id'] ?? 0);
    $scoreEarned  = (int) ($userAns['score_earned'] ?? 0);
    $isBookmarked = ! empty($bookmarkedMap[(int) $q['id']]);
    $savedNote    = (string) ($bookmarkedNotes[(int) $q['id']] ?? '');
    ?>
    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span class="fw-bold">Nomor <?= $idx + 1 ?> <span class="badge bg-light text-dark border ms-1"><?= esc($q['category_code']) ?></span></span>
            <div class="d-flex align-items-center gap-2">
                <span class="badge rounded-pill bg-<?= $scoreEarned > 0 ? 'success-subtle text-success-emphasis' : 'secondary-subtle text-secondary-emphasis' ?> px-3 py-2">
                    Skor Diperoleh: +<?= esc($scoreEarned) ?>
                </span>
                <button type="button"
                        class="btn btn-sm <?= $isBookmarked ? 'btn-warning text-dark' : 'btn-outline-warning text-dark' ?> btn-bookmark-result"
                        data-question-id="<?= esc($q['id']) ?>"
                        title="Simpan ke Bookmark">
                    <i class="bi bi-<?= $isBookmarked ? 'bookmark-fill' : 'bookmark' ?> me-1"></i>
                    <span><?= $isBookmarked ? 'Tersimpan' : 'Bookmark' ?></span>
                </button>
            </div>
        </div>
        <div class="card-body p-4">
            <p class="mb-3 lh-lg"><?= nl2br(esc($q['question_text'])) ?></p>

            <ul class="list-group mb-3">
                <?php foreach ($q['options'] as $opt): ?>
                    <?php
                    $isSelected = ($selectedId === (int) $opt['id']);
                    $isBest     = ((int) $opt['is_correct'] === 1);
                    $itemClass  = '';
                    if ($isBest) {
                        $itemClass = 'list-group-item-success';
                    } elseif ($isSelected) {
                        $itemClass = 'list-group-item-warning';
                    }
                    ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center <?= $itemClass ?>">
                        <div>
                            <strong><?= esc($opt['option_label']) ?>.</strong> <?= esc($opt['option_text']) ?>
                            <?php if ($isSelected): ?>
                                <span class="badge bg-dark ms-2">Jawaban Anda</span>
                            <?php endif; ?>
                            <?php if ($isBest): ?>
                                <span class="badge bg-success ms-1">Kunci / Poin Tertinggi</span>
                            <?php endif; ?>
                        </div>
                        <span class="badge bg-light text-dark border">Bobot: <?= esc($opt['score_weight']) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>

            <?php if (! empty($q['explanation'])): ?>
                <div class="p-3 rounded-3 small mb-3" style="background: rgba(79, 70, 229, 0.06); border: 1px solid rgba(79, 70, 229, 0.15);">
                    <strong class="text-primary">Pembahasan:</strong> <?= nl2br(esc($q['explanation'])) ?>
                </div>
            <?php endif; ?>

            <div class="bookmark-note-box <?= $isBookmarked ? '' : 'd-none' ?>" id="noteBox_<?= esc($q['id']) ?>">
                <label class="form-label small fw-semibold text-secondary mb-1">
                    <i class="bi bi-journal-bookmark text-warning me-1"></i>Catatan Pribadi (Bookmark):
                </label>
                <div class="input-group input-group-sm">
                    <input type="text" class="form-control bookmark-note-input" data-question-id="<?= esc($q['id']) ?>"
                           maxlength="255" placeholder="Tulis rumus cepat atau ringkasan poin penting..." value="<?= esc($savedNote) ?>">
                    <button type="button" class="btn btn-outline-primary btn-save-note" data-question-id="<?= esc($q['id']) ?>">Simpan Catatan</button>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const bookmarkBase = <?= json_encode(rtrim(site_url('soal/bookmark'), '/')) ?>;
    document.querySelectorAll('.btn-bookmark-result').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const qId = btn.dataset.questionId;
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const csrfHeader = document.querySelector('meta[name="csrf-header"]')?.getAttribute('content') || 'X-CSRF-TOKEN';
            btn.disabled = true;
            try {
                const res = await fetch(`${bookmarkBase}/${qId}`, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        [csrfHeader]: csrfToken,
                    },
                });
                const data = await res.json();
                if (data.csrf_hash) {
                    document.querySelector('meta[name="csrf-token"]')?.setAttribute('content', data.csrf_hash);
                }
                if (res.ok && data.status === 'ok') {
                    const marked = Boolean(data.bookmarked);
                    btn.className = `btn btn-sm ${marked ? 'btn-warning text-dark' : 'btn-outline-warning text-dark'} btn-bookmark-result`;
                    btn.innerHTML = `<i class="bi bi-${marked ? 'bookmark-fill' : 'bookmark'} me-1"></i><span>${marked ? 'Tersimpan' : 'Bookmark'}</span>`;
                    document.getElementById(`noteBox_${qId}`)?.classList.toggle('d-none', !marked);
                } else if (window.CpnsUI) {
                    window.CpnsUI.alert({ title: 'Bookmark', message: data.message || 'Gagal memperbarui bookmark.', variant: 'warning' });
                }
            } catch (e) {
            } finally {
                btn.disabled = false;
            }
        });
    });

    document.querySelectorAll('.btn-save-note').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const qId = btn.dataset.questionId;
            const input = document.querySelector(`.bookmark-note-input[data-question-id="${qId}"]`);
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const csrfHeader = document.querySelector('meta[name="csrf-header"]')?.getAttribute('content') || 'X-CSRF-TOKEN';
            btn.disabled = true;
            try {
                const res = await fetch(`${bookmarkBase}/${qId}/note`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
                        'X-Requested-With': 'XMLHttpRequest',
                        [csrfHeader]: csrfToken,
                    },
                    body: new URLSearchParams({ note: input ? input.value : '' }).toString(),
                });
                const data = await res.json();
                if (data.csrf_hash) {
                    document.querySelector('meta[name="csrf-token"]')?.setAttribute('content', data.csrf_hash);
                }
                if (res.ok && data.status === 'ok') {
                    const old = btn.textContent;
                    btn.textContent = 'Tersimpan!';
                    setTimeout(() => { btn.textContent = old; }, 1400);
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
