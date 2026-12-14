<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="mb-3">
    <a href="<?= site_url('materi') ?>" class="btn btn-sm btn-light border">&larr; Kembali ke Daftar Materi</a>
</div>

<div class="card">
    <div class="card-body p-4 p-lg-5">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4 pb-3 border-bottom">
            <div>
                <div class="d-flex gap-2 align-items-center mb-2">
                    <span class="badge rounded-pill bg-primary px-3 py-2"><?= esc($material['category_code']) ?> - <?= esc($material['category_name']) ?></span>
                    <?php if (! empty($material['estimated_minutes'])): ?>
                        <span class="badge rounded-pill bg-light text-dark border px-3 py-2">
                            <i class="bi bi-clock me-1"></i>Estimasi <?= esc($material['estimated_minutes']) ?> menit
                        </span>
                    <?php endif; ?>
                </div>
                <h2 class="fw-bold mb-0"><?= esc($material['title']) ?></h2>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <?php if (! empty($material['pdf_path'])): ?>
                    <a href="<?= site_url('materi/' . $material['slug'] . '/pdf') ?>" class="btn btn-outline-danger">
                        <i class="bi bi-file-earmark-pdf-fill me-1"></i> Unduh Modul PDF
                    </a>
                <?php endif; ?>
                <form action="<?= site_url('materi/' . $material['id'] . '/toggle-complete') ?>" method="post">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn <?= $isCompleted ? 'btn-success' : 'btn-outline-success' ?>">
                        <i class="bi <?= $isCompleted ? 'bi-check-circle-fill' : 'bi-circle' ?> me-1"></i>
                        <?= $isCompleted ? 'Sudah Selesai Dibaca' : 'Tandai Selesai Dibaca' ?>
                    </button>
                </form>
            </div>
        </div>

        <?php if (! empty($material['summary'])): ?>
            <div class="p-3 p-lg-4 rounded-4 mb-4" style="background: rgba(79, 70, 229, 0.06); border: 1px solid rgba(79, 70, 229, 0.15);">
                <div class="fw-bold text-primary small text-uppercase mb-1">Ringkasan Konsep</div>
                <div class="text-dark"><?= esc($material['summary']) ?></div>
            </div>
        <?php endif; ?>

        <?php if ($keyPoints !== []): ?>
            <div class="p-3 p-lg-4 rounded-4 bg-light border mb-4">
                <h6 class="fw-bold mb-2"><i class="bi bi-lightbulb-fill text-warning me-1"></i> Poin Penting &amp; Rumus Cepat</h6>
                <ul class="mb-0 lh-lg">
                    <?php foreach ($keyPoints as $point): ?>
                        <li><?= esc($point) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="material-content lh-lg fs-6 text-dark">
            <?= $material['content'] ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
