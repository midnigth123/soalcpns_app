<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1">Import Bank Soal dari PDF</h3>
        <p class="text-muted mb-0">Unggah file PDF soal SKD beserta kunci &amp; pembahasannya untuk langsung dijadikan simulasi interaktif.</p>
    </div>
    <a href="<?= site_url('admin/questions') ?>" class="btn btn-sm btn-light border">&larr; Kembali ke Bank Soal</a>
</div>

<?php if (! $hasPdfParser): ?>
<div class="alert alert-warning border-0 shadow-sm rounded-4 mb-4">
    <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Library PDF Parser Belum Terpasang</div>
    <div class="small mb-2">Untuk membaca file <code>.pdf</code> secara langsung, jalankan perintah ini di PowerShell:</div>
    <code class="d-block bg-dark text-white p-2 rounded-3 small">docker compose exec app composer require smalot/pdfparser</code>
    <div class="small mt-2 text-muted">Atau Anda tetap bisa langsung menggunakan kotak <strong>Tempel Teks Soal</strong> di bawah ini tanpa menunggu instalasi.</div>
</div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header fw-bold">Unggah File PDF atau Tempel Teks</div>
            <div class="card-body p-4">
                <form action="<?= site_url('admin/questions/import/parse') ?>" method="post" enctype="multipart/form-data">
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">File Bank Soal (.pdf)</label>
                        <input type="file" name="pdf_file" class="form-control" accept=".pdf,application/pdf">
                        <div class="form-text">Mendukung struktur bagian <code>A. TWK</code>, <code>B. TIU</code>, <code>C. TKP</code> dan bagian <code>Kunci Jawaban dan Pembahasan</code> di akhir PDF.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Atau Tempel Teks Soal (Opsional jika tidak mengunggah PDF)</label>
                        <textarea name="raw_text" rows="6" class="form-control" placeholder="Tempel teks soal + opsi A-E + kunci jawaban di sini..."></textarea>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Kategori Default</label>
                            <select name="default_category" class="form-select">
                                <option value="AUTO" selected>Otomatis (Deteksi dari PDF / Nama File)</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= esc($cat['code']) ?>"><?= esc($cat['code']) ?> - <?= esc($cat['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Sub-Materi Default (Opsional)</label>
                            <input type="text" name="default_sub_category" class="form-control" placeholder="Otomatis dari isi/nama file (mis. Analogi, Silogisme)">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold text-secondary">Judul Paket Try Out (Opsional)</label>
                            <input type="text" name="package_title" class="form-control" placeholder="Otomatis dari judul atau nama file PDF jika kosong">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-secondary">Durasi (Menit)</label>
                            <input type="number" name="duration_minutes" class="form-control" min="1" value="100">
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label small fw-semibold text-secondary">Tujuan / Tipe Bank Soal</label>
                        <select name="target_pool" class="form-select">
                            <option value="auto" selected>Otomatis (Paket Campuran SKD &rarr; Try Out &bull; Khusus TWK/TIU/TKP &rarr; Latihan Sub-Materi)</option>
                            <option value="tryout">Khusus Try Out CAT SKD (Buat Paket Try Out baru)</option>
                            <option value="practice">Khusus Latihan Sub-Materi (Masuk ke menu Latihan, tidak masuk daftar Try Out)</option>
                        </select>
                        <div class="form-text">Anda tetap bisa mengubah atau memecah tipe tiap soal secara fleksibel di halaman preview berikutnya.</div>
                    </div>

                    <button type="submit" class="btn btn-primary px-4">
                        <i class="bi bi-magic me-1"></i> Proses &amp; Preview Soal
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header fw-bold">Format yang Didukung Otomatis</div>
            <div class="card-body p-4 small text-muted lh-lg">
                <ul class="ps-3 mb-0">
                    <li><strong>Semua variasi header kategori &amp; sub-materi:</strong> <code>A. TWK / B. TIU / C. TKP</code>, <code>BAGIAN I–III</code>, maupun sub-materi seperti <code>A. Silogisme (Nomor 1–12)</code> atau dari nama file PDF.</li>
                    <li><strong>Semua model Kunci &amp; Pembahasan:</strong> tabel gabungan (<code>1 B Pembahasan</code>), tabel terpisah (<code>BAGIAN III – KUNCI JAWABAN</code> + <code>1. Jawaban B / 1. KATA – Jawaban C</code>), maupun rekap multi-kolom (<code>1 B | 2 C</code> / <code>1–21 A, C, ...</code>).</li>
                    <li><strong>Soal khusus:</strong> opsi bersama <code>Pilihan jawaban: A..E</code> (Perbandingan Kuantitatif), nomor baris terpisah (Matriks Figural), serta notasi pecahan LaTeX (<code>\frac{2}{3}</code> &rarr; <code>2/3</code>).</li>
                    <li>Untuk soal <strong>TKP</strong>, kunci otomatis mendapat bobot <strong>5</strong> dan bobot opsi lain dapat dipilih di halaman preview.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
