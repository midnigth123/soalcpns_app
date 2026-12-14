<?= $this->extend('layouts/main') ?>

<?= $this->section('styles') ?>
<style>
    .filter-pill-bar {
        position: relative;
        display: inline-flex;
        align-items: center;
        background: #ffffff;
        border: 1px solid var(--cpns-border);
        border-radius: 14px;
        padding: 0.3rem;
        box-shadow: 0 2px 10px -3px rgba(15, 23, 42, 0.06);
        gap: 0.2rem;
    }
    .filter-glide-bg {
        position: absolute;
        top: 4px;
        left: 0;
        height: calc(100% - 8px);
        border-radius: 10px;
        background: linear-gradient(135deg, #0d9488 0%, #0f766e 100%);
        box-shadow: 0 4px 12px -2px rgba(13, 148, 136, 0.42);
        transition: transform 0.38s cubic-bezier(0.22, 1, 0.36, 1), width 0.38s cubic-bezier(0.22, 1, 0.36, 1);
        z-index: 1;
        pointer-events: none;
    }
    .filter-tab-btn {
        position: relative;
        z-index: 2;
        border: none;
        background: transparent;
        color: #475569;
        font-weight: 600;
        font-size: 0.85rem;
        padding: 0.45rem 0.95rem;
        border-radius: 10px;
        cursor: pointer;
        transition: color 0.25s ease;
        text-decoration: none;
    }
    .filter-tab-btn:hover {
        color: #0f766e;
    }
    .filter-tab-btn.is-active {
        color: #ffffff;
    }
    .material-item-col {
        transition: opacity 0.28s cubic-bezier(0.22, 1, 0.36, 1), transform 0.32s cubic-bezier(0.22, 1, 0.36, 1);
    }
    .material-item-col.is-leaving {
        opacity: 0;
        transform: translateY(10px) scale(0.98);
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h3 class="fw-bold mb-1">Materi Belajar CPNS</h3>
        <p class="text-muted mb-0">Pelajari konsep inti, rumus cepat, poin penting, dan unduh modul PDF per subtes SKD.</p>
    </div>

    <div class="filter-pill-bar" id="materialFilterBar">
        <span class="filter-glide-bg" id="materialFilterGlide"></span>
        <a href="<?= site_url('materi') ?>"
           class="filter-tab-btn <?= empty($activeCategory) ? 'is-active' : '' ?>"
           data-filter="all">Semua</a>
        <?php foreach ($categories as $cat): ?>
            <a href="<?= site_url('materi?kategori=' . urlencode($cat['slug'])) ?>"
               class="filter-tab-btn <?= ($activeCategory === $cat['slug']) ? 'is-active' : '' ?>"
               data-filter="<?= esc($cat['slug']) ?>">
                <?= esc($cat['code']) ?>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<div class="row g-3" id="materialsGrid">
    <?php foreach ($materials as $mat): ?>
        <?php $hiddenOnLoad = ! empty($activeCategory) && $activeCategory !== $mat['category_slug']; ?>
        <div class="col-md-6 col-lg-4 material-item-col <?= $hiddenOnLoad ? 'd-none' : '' ?>"
             data-category="<?= esc($mat['category_slug']) ?>">
            <div class="card card-hover h-100">
                <div class="card-body p-4 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="badge rounded-pill bg-primary-subtle text-primary-emphasis px-3 py-2"><?= esc($mat['category_code']) ?></span>
                        <?php if ($mat['is_completed']): ?>
                            <span class="badge rounded-pill bg-success-subtle text-success-emphasis px-3 py-2">
                                <i class="bi bi-check-circle-fill me-1"></i>Selesai
                            </span>
                        <?php else: ?>
                            <span class="badge rounded-pill bg-light text-muted border px-3 py-2">Belum Dibaca</span>
                        <?php endif; ?>
                    </div>
                    <h5 class="fw-bold mb-2"><?= esc($mat['title']) ?></h5>
                    <p class="text-muted small flex-grow-1 mb-3"><?= esc($mat['summary']) ?></p>

                    <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                        <span class="small text-muted">
                            <i class="bi bi-clock me-1"></i><?= esc($mat['estimated_minutes'] ?? 10) ?> menit
                        </span>
                        <a href="<?= site_url('materi/' . $mat['slug']) ?>" class="btn btn-sm btn-outline-primary">
                            Baca Materi &rarr;
                        </a>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div id="materialsEmptyState" class="card mt-3 <?= $materials !== [] ? 'd-none' : '' ?>">
    <div class="card-body text-center text-muted py-5">Belum ada materi pada kategori ini.</div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const bar = document.getElementById('materialFilterBar');
    const glide = document.getElementById('materialFilterGlide');
    const tabs = Array.from(document.querySelectorAll('#materialFilterBar .filter-tab-btn'));
    const cards = Array.from(document.querySelectorAll('#materialsGrid .material-item-col'));
    const emptyState = document.getElementById('materialsEmptyState');

    function positionGlide(activeTab) {
        if (!bar || !glide || !activeTab) return;
        const barRect = bar.getBoundingClientRect();
        const tabRect = activeTab.getBoundingClientRect();
        glide.style.width = `${tabRect.width}px`;
        glide.style.transform = `translateX(${tabRect.left - barRect.left}px)`;
    }

    const initialTab = tabs.find(t => t.classList.contains('is-active')) || tabs[0];
    requestAnimationFrame(() => positionGlide(initialTab));
    window.addEventListener('resize', () => {
        const current = tabs.find(t => t.classList.contains('is-active')) || tabs[0];
        positionGlide(current);
    });

    let switchTimer = null;

    tabs.forEach((tab) => {
        tab.addEventListener('click', (e) => {
            e.preventDefault();
            const targetFilter = tab.dataset.filter;

            tabs.forEach(t => t.classList.remove('is-active'));
            tab.classList.add('is-active');
            positionGlide(tab);

            // Update URL tanpa reload
            if (window.history && window.history.replaceState) {
                window.history.replaceState({}, '', tab.getAttribute('href'));
            }

            if (switchTimer) clearTimeout(switchTimer);

            // Fade-out lembut kartu yang sedang tampil
            const visibleCards = cards.filter(c => !c.classList.contains('d-none'));
            visibleCards.forEach(c => c.classList.add('is-leaving'));

            switchTimer = setTimeout(() => {
                let shownCount = 0;

                cards.forEach((card) => {
                    const match = (targetFilter === 'all' || card.dataset.category === targetFilter);
                    if (match) {
                        card.classList.remove('d-none');
                        card.classList.add('is-leaving');
                        const delay = shownCount * 45;
                        shownCount++;
                        requestAnimationFrame(() => {
                            setTimeout(() => {
                                card.classList.remove('is-leaving');
                            }, delay);
                        });
                    } else {
                        card.classList.add('d-none');
                        card.classList.remove('is-leaving');
                    }
                });

                if (emptyState) {
                    emptyState.classList.toggle('d-none', shownCount > 0);
                }
            }, 170);
        });
    });
});
</script>
<?= $this->endSection() ?>
