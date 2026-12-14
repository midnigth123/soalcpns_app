<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div id="catApp"
     data-attempt-id="<?= esc($attempt['id']) ?>"
     data-remaining-seconds="<?= esc($remainingSeconds) ?>"
     data-save-url="<?= esc(site_url('exam/' . $attempt['id'] . '/save-answer')) ?>"
     data-sync-url="<?= esc(site_url('exam/' . $attempt['id'] . '/sync-time')) ?>"
     data-submit-url="<?= esc(site_url('exam/' . $attempt['id'] . '/submit')) ?>">

    <!-- Header Ujian + Timer -->
    <div class="card mb-3">
        <div class="card-body p-3 p-lg-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <span class="badge rounded-pill bg-primary-subtle text-primary-emphasis mb-1">Mode Ujian CAT</span>
                <h5 class="fw-bold mb-0"><?= esc($package['title'] ?? 'Simulasi CAT CPNS') ?></h5>
                <small id="autosaveStatus" class="text-muted">Siap menyimpan jawaban otomatis</small>
            </div>
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 w-100 w-md-auto">
                <div class="px-3 py-2 rounded-3 bg-danger-subtle border border-danger-subtle text-start text-sm-end">
                    <div class="small text-danger-emphasis fw-semibold" style="font-size: 0.7rem;">SISA WAKTU</div>
                    <div id="countdownTimer" class="fs-4 fw-bold font-mono-timer text-danger lh-sm">--:--:--</div>
                </div>
                <button type="button" id="btnFinishExam" class="btn btn-danger px-3 py-2 fw-semibold">
                    <i class="bi bi-check2-square me-1"></i> Selesai &amp; Kumpulkan
                </button>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <!-- Navigasi Nomor Soal (di atas & collapsible di HP/Tablet, sticky kanan di Desktop) -->
        <div class="col-lg-4 order-1 order-lg-2">
            <div class="card position-sticky" style="top: 84px;">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="fw-bold">Navigasi Nomor Soal</span>
                    <button class="btn btn-sm btn-light border d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#paletteCollapse">
                        <i class="bi bi-grid-3x3-gap me-1"></i> Pilih Nomor (<?= count($questions) ?>)
                    </button>
                </div>
                <div class="collapse d-lg-block" id="paletteCollapse">
                    <div class="card-body p-3 p-lg-4">
                        <div class="cat-palette-grid mb-3" id="questionPalette">
                            <?php foreach ($questions as $index => $q): ?>
                                <?php
                                $btnClass = 'btn-outline-secondary';
                                if ($q['is_doubtful']) {
                                    $btnClass = 'btn-warning text-dark';
                                } elseif (! empty($q['selected_option_id'])) {
                                    $btnClass = 'btn-success';
                                }
                                ?>
                                <button type="button"
                                        class="btn btn-sm cat-nav-btn <?= $btnClass ?> <?= $index === 0 ? 'active-question' : '' ?>"
                                        data-target-index="<?= $index ?>">
                                    <?= $index + 1 ?>
                                </button>
                            <?php endforeach; ?>
                        </div>

                        <hr>
                        <div class="small d-flex flex-wrap gap-3 text-muted">
                            <div class="d-flex align-items-center gap-1"><span class="badge bg-success rounded-2">&nbsp;&nbsp;</span> Terjawab</div>
                            <div class="d-flex align-items-center gap-1"><span class="badge bg-warning text-dark rounded-2">&nbsp;&nbsp;</span> Ragu-ragu</div>
                            <div class="d-flex align-items-center gap-1"><span class="badge bg-secondary rounded-2">&nbsp;&nbsp;</span> Kosong</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Area Soal -->
        <div class="col-lg-8 order-2 order-lg-1">
            <?php foreach ($questions as $index => $q): ?>
                <div class="card question-card <?= $index === 0 ? '' : 'd-none' ?>"
                     data-index="<?= $index ?>"
                     data-question-id="<?= esc($q['id']) ?>">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <span class="fw-bold">
                            Soal Nomor <?= $index + 1 ?> <span class="text-muted fw-normal">dari <?= count($questions) ?></span>
                        </span>
                        <span class="badge rounded-pill bg-primary-subtle text-primary-emphasis px-3 py-2">
                            <?= esc($q['category_code']) ?><?= ! empty($q['sub_category']) ? ' - ' . esc($q['sub_category']) : '' ?>
                        </span>
                    </div>
                    <div class="card-body p-3 p-sm-4">
                        <p class="fs-6 lh-lg mb-4 text-dark"><?= nl2br(esc($q['question_text'])) ?></p>

                        <div class="list-group border-0 mb-4">
                            <?php foreach ($q['options'] as $opt): ?>
                                <?php $isChecked = ((int) ($q['selected_option_id'] ?? 0) === (int) $opt['id']); ?>
                                <label class="list-group-item cat-option-item d-flex align-items-start gap-3 py-3 px-3">
                                    <input class="form-check-input mt-1 option-radio flex-shrink-0"
                                           type="radio"
                                           name="question_<?= esc($q['id']) ?>"
                                           value="<?= esc($opt['id']) ?>"
                                           data-question-id="<?= esc($q['id']) ?>"
                                           data-index="<?= $index ?>"
                                           <?= $isChecked ? 'checked' : '' ?>>
                                    <span class="lh-base">
                                        <strong class="me-1"><?= esc($opt['option_label']) ?>.</strong>
                                        <?= esc($opt['option_text']) ?>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </div>

                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-3 border-top">
                            <div class="form-check">
                                <input class="form-check-input doubtful-checkbox"
                                       type="checkbox"
                                       id="doubtful_<?= esc($q['id']) ?>"
                                       data-question-id="<?= esc($q['id']) ?>"
                                       data-index="<?= $index ?>"
                                       <?= $q['is_doubtful'] ? 'checked' : '' ?>>
                                <label class="form-check-label text-warning-emphasis fw-semibold" for="doubtful_<?= esc($q['id']) ?>">
                                    <i class="bi bi-flag-fill me-1"></i> Tandai Ragu-ragu
                                </label>
                            </div>

                            <div class="d-flex gap-2">
                                <button type="button"
                                        class="btn btn-light border btn-prev"
                                        <?= $index === 0 ? 'disabled' : '' ?>>
                                    &larr; Sebelumnya
                                </button>
                                <?php if ($index < count($questions) - 1): ?>
                                    <button type="button" class="btn btn-primary btn-next">
                                        Simpan &amp; Lanjutkan &rarr;
                                    </button>
                                <?php else: ?>
                                    <button type="button" class="btn btn-success btn-finish-trigger">
                                        <i class="bi bi-check2-circle me-1"></i> Selesai Ujian
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/js/cat-exam.js?v=20261214g') ?>"></script>
<?= $this->endSection() ?>
