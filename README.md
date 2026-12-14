# Simulasi & Try Out CAT CPNS

Aplikasi web **Simulasi & Try Out CAT CPNS** berbasis **CodeIgniter 4 (PHP 8.4)**, **MySQL 8.4**, dan **Docker Compose**. Mendukung manajemen materi belajar, bank soal (import langsung dari berbagai format PDF), simulasi CAT dengan timer server-validated & auto-save, latihan per sub-materi berbasis paket, penilaian resmi SKD CPNS (TWK, TIU, TKP bobot 1–5), serta aktivasi Premium otomatis melalui **Midtrans Snap Payment Gateway**.

---

## Fitur Utama

1. **Simulasi & Try Out CAT SKD (`/tryout`):**
   - Timer mundur di sisi klien yang disinkronkan secara berkala dengan batas waktu server (`ends_at`).
   - Penyimpanan jawaban otomatis per klik opsi via AJAX + penanda **Ragu-ragu** dan navigasi nomor soal responsif.
   - Submit otomatis saat waktu habis dan rekap skor per subtes (`TWK`, `TIU`, `TKP`), status kelulusan *Passing Grade*, serta pembahasan lengkap.
2. **Latihan Soal Per Sub-Materi (`/latihan`):**
   - Paket latihan khusus per subtes (`TWK`, `TIU`, `TKP`) dengan mode simulasi CAT maupun mode latihan acak cepat per topik.
3. **Materi Belajar (`/materi`):**
   - Modul belajar terkelompok per kategori `TWK`, `TIU`, `TKP` beserta pelacakan progres selesai dan dukungan lampiran PDF.
4. **Import Bank Soal dari PDF & Manajemen Soal (`/admin/questions`):**
   - Ekstraksi PDF otomatis menggunakan `smalot/pdfparser` untuk berbagai format soal, kunci jawaban, pembahasan, notasi matematika, hingga deteksi sub-materi.
   - Pemisahan otomatis ke tipe **Try Out** (`tryout`) maupun **Latihan Sub-Materi** (`practice`) dalam satu kali proses import.
   - Skoring resmi CAT BKN: **TWK & TIU** (`+5` benar / `0` salah), **TKP** (skala bobot bertingkat `1–5` tiap opsi).
5. **Akses Premium & Pembayaran Otomatis Midtrans (`/upgrade` & `/admin/orders`):**
   - Mendukung **QRIS, ShopeePay, GoPay, DANA, OVO, dan Virtual Account Bank** via Midtrans Snap (Sandbox & Production).
   - Verifikasi otomatis melalui webhook SHA-512 (`/payment/webhook/midtrans`) maupun pengecekan status langsung server-to-server (`/upgrade/check/{orderCode}`), tanpa perlu unggah bukti transfer manual.
6. **Panel Administrator:**
   - Kelola Materi, Bank Soal, Paket & Passing Grade (termasuk edit durasi & kunci akses Free/Premium), Rekap Hasil Peserta, Verifikasi Pembayaran, serta Kelola Pengguna.

---

## Teknologi

- **Backend:** CodeIgniter 4, PHP 8.4 (`intl`, `mbstring`, `pdo_mysql`, `mysqli`, `zip`, `curl`, `opcache`)
- **Database:** MySQL 8.4 (Migrations & Seeders CodeIgniter 4)
- **Frontend:** HTML5, CSS3, Bootstrap 5, Chart.js, Vanilla JS / Fetch API
- **PDF Parser:** `smalot/pdfparser`
- **Payment Gateway:** Midtrans Snap & Core API v2
- **Containerization:** Docker & Docker Compose (`app`, `db`, `phpmyadmin`)

---

## Cara Menjalankan di Lokal (Docker)

1. **Clone repository dan masuk ke direktori proyek:**
   ```bash
   git clone https://github.com/midnigth123/soalcpns_app.git
   cd soalcpns_app
   ```

2. **Siapkan file `.env`:**
   ```bash
   cp .env.example .env
   ```
   *(Atur `app.baseURL` sesuai port lokal, default `http://localhost:8088/`).*

3. **Jalankan container Docker & install dependensi Composer:**
   ```bash
   docker compose up -d --build
   docker compose exec app composer install
   ```

4. **Jalankan Migrasi & Seeder awal:**
   ```bash
   docker compose exec app php spark migrate
   docker compose exec app php spark db:seed InitialSeeder
   ```

5. **Akses Aplikasi:**
   - Aplikasi Web: `http://localhost:8088`
   - phpMyAdmin: `http://localhost:8081`
   - MySQL Host Port: `127.0.0.1:3308` (`db`: `soalcpns_db`, `user`: `cpns_user`)

---

## Akun Default Seeder (`InitialSeeder`)

| Role | Email | Password |
| :--- | :--- | :--- |
| Administrator | `admin@cpns.test` | `admin123` |
| Peserta | `peserta@cpns.test` | `peserta123` |

> **Penting:** Segera ubah kata sandi default sebelum aplikasi dipublikasikan ke server produksi.

---

## Konfigurasi Midtrans (Pembayaran Otomatis)

Anda dapat mengatur kunci **Client Key** dan **Server Key** Midtrans langsung dari **Panel Administrator &rarr; Verifikasi Pembayaran** (`/admin/orders`), atau melalui variabel environment di `.env`:

```ini
MIDTRANS_IS_PRODUCTION = false
MIDTRANS_CLIENT_KEY = SB-Mid-client-xxxxxx
MIDTRANS_SERVER_KEY = SB-Mid-server-xxxxxx
```

- Gunakan **Mode Sandbox** (`MIDTRANS_IS_PRODUCTION = false`) saat uji coba di lokal menggunakan simulator `https://simulator.sandbox.midtrans.com`.
- Saat *go-live* di domain `https://...`, aktifkan **Mode Production** dan daftarkan URL webhook berikut pada Dashboard Midtrans (**Settings &rarr; Configuration &rarr; Payment Notification URL**):
  ```
  https://domainanda.com/payment/webhook/midtrans
  ```

---

## Lisensi

Proyek ini dilisensikan di bawah **MIT License** — lihat berkas [LICENSE](LICENSE) untuk detail lengkap.
