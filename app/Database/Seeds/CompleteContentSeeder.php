<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use CodeIgniter\I18n\Time;

class CompleteContentSeeder extends Seeder
{
    public function run(): void
    {
        $now = Time::now('Asia/Jakarta')->toDateTimeString();

        // 1. Pastikan kategori TWK, TIU, TKP tersedia
        $categories = [];
        foreach ($this->db->table('categories')->get()->getResultArray() as $cat) {
            $categories[strtoupper($cat['code'])] = (int) $cat['id'];
        }
        if (! isset($categories['TWK'], $categories['TIU'], $categories['TKP'])) {
            return;
        }

        // 2. Tambah peserta simulasi untuk papan peringkat / leaderboard
        $extraUsers = [
            [
                'name'            => 'Siti Rahmawati',
                'email'           => 'siti@cpns.test',
                'password_hash'   => password_hash('peserta123', PASSWORD_DEFAULT),
                'role'            => 'peserta',
                'target_instansi' => 'Kementerian Keuangan',
                'is_active'       => 1,
                'created_at'      => $now,
                'updated_at'      => $now,
            ],
            [
                'name'            => 'Andi Pratama',
                'email'           => 'andi@cpns.test',
                'password_hash'   => password_hash('peserta123', PASSWORD_DEFAULT),
                'role'            => 'peserta',
                'target_instansi' => 'Kementerian Hukum & HAM',
                'is_active'       => 1,
                'created_at'      => $now,
                'updated_at'      => $now,
            ],
            [
                'name'            => 'Dewi Lestari',
                'email'           => 'dewi@cpns.test',
                'password_hash'   => password_hash('peserta123', PASSWORD_DEFAULT),
                'role'            => 'peserta',
                'target_instansi' => 'Pemerintah Provinsi DKI Jakarta',
                'is_active'       => 1,
                'created_at'      => $now,
                'updated_at'      => $now,
            ],
        ];

        $userIds = [];
        foreach ($extraUsers as $u) {
            $existing = $this->db->table('users')->where('email', $u['email'])->get()->getRowArray();
            if ($existing === null) {
                $this->db->table('users')->insert($u);
                $userIds[$u['email']] = (int) $this->db->insertID();
            } else {
                $userIds[$u['email']] = (int) $existing['id'];
            }
        }

        $demoPeserta = $this->db->table('users')->where('email', 'peserta@cpns.test')->get()->getRowArray();
        if ($demoPeserta !== null && empty($demoPeserta['target_instansi'])) {
            $this->db->table('users')->where('id', $demoPeserta['id'])->update([
                'target_instansi' => 'Badan Kepegawaian Negara (BKN)',
            ]);
        }

        // 3. Tambah materi belajar tambahan
        $extraMaterials = [
            [
                'category_id'       => $categories['TWK'],
                'title'             => 'Bela Negara, Integritas & Anti Korupsi ASN',
                'slug'              => 'bela-negara-integritas-asn',
                'summary'           => 'Nilai dasar bela negara sesuai UU No. 23 Tahun 2019 serta 9 nilai integritas KPK (Jumat Bersepeda KK).',
                'key_points'        => json_encode([
                    '5 nilai bela negara: Cinta tanah air, sadar berbangsa & bernegara, setia Pancasila, rela berkorban, kemampuan awal bela negara.',
                    '9 nilai integritas: Jujur, Mandiri, Tanggung jawab, Berani, Sederhana, Peduli, Disiplin, Adil, Kerja keras.',
                    'Integritas merupakan keselarasan antara hati, perkataan, dan perbuatan.',
                ], JSON_UNESCAPED_UNICODE),
                'content'           => '<h5>Konsep Bela Negara &amp; Integritas</h5><p>ASN sebagai perekat pemersatu bangsa wajib mengimplementasikan nilai bela negara dalam tugas sehari-hari, termasuk menolak segala bentuk gratifikasi dan konflik kepentingan.</p>',
                'estimated_minutes' => 8,
                'sort_order'        => 2,
                'status'            => 'published',
                'created_at'        => $now,
                'updated_at'        => $now,
            ],
            [
                'category_id'       => $categories['TIU'],
                'title'             => 'Aritmatika Sosial, Perbandingan & Kecepatan',
                'slug'              => 'aritmatika-sosial-perbandingan-kecepatan',
                'summary'           => 'Trik cepat soal berhitung diskon ganda, bunga tunggal, perbandingan senilai/berbalik nilai, serta waktu menyusul.',
                'key_points'        => json_encode([
                    'Perbandingan berbalik nilai (pekerja vs hari): O1 × W1 = O2 × W2.',
                    'Waktu menyusul = Jarak awal / (V_pengejar - V_dikejar).',
                    'Waktu berpapasan = Jarak total / (V1 + V2).',
                ], JSON_UNESCAPED_UNICODE),
                'content'           => '<h5>Rumus Praktis TIU Numerik</h5><p>Untuk soal pekerja proyek yang terhenti di tengah jalan: hitung sisa beban kerja <code>(hari sisa × pekerja awal)</code> lalu bagi dengan sisa hari efektif setelah terhenti.</p>',
                'estimated_minutes' => 12,
                'sort_order'        => 2,
                'status'            => 'published',
                'created_at'        => $now,
                'updated_at'        => $now,
            ],
            [
                'category_id'       => $categories['TKP'],
                'title'             => 'Jejaring Kerja, Sosial Budaya & Anti Radikalisme',
                'slug'              => 'jejaring-kerja-sosial-budaya-anti-radikalisme',
                'summary'           => 'Pendekatan menjawab studi kasus kerja tim lintas instansi, keberagaman budaya, dan pencegahan paham intoleran.',
                'key_points'        => json_encode([
                    'Jejaring kerja: bangun komunikasi terbuka, sinergi, dan saling mendukung tujuan organisasi.',
                    'Sosial budaya: hargai adat/budaya lokal tanpa diskriminasi serta tetap menjaga netralitas.',
                    'Anti radikalisme: utamakan tabayyun, edukasi moderasi beragama, dan lapor jalur resmi.',
                ], JSON_UNESCAPED_UNICODE),
                'content'           => '<h5>Kunci Skor 5 TKP Sosial &amp; Anti Radikalisme</h5><p>Hindari pilihan yang bersifat menghakimi, pasif, atau main hakim sendiri. Pilih langkah persuasif, kolaboratif, dan sesuai aturan kedinasan.</p>',
                'estimated_minutes' => 9,
                'sort_order'        => 2,
                'status'            => 'published',
                'created_at'        => $now,
                'updated_at'        => $now,
            ],
        ];

        foreach ($extraMaterials as $mat) {
            if ($this->db->table('materials')->where('slug', $mat['slug'])->countAllResults() === 0) {
                $this->db->table('materials')->insert($mat);
            }
        }

        // 4. Tambah soal bank soal hingga kaya sub-materi (TWK, TIU, TKP)
        $extraQuestions = [
            [
                'category_id'   => $categories['TWK'],
                'sub_category'  => 'Integritas',
                'difficulty'    => 'medium',
                'question_text' => 'Seorang pejabat pengadaan menolak hadiah parcel hari raya dari rekanan yang sedang mengikuti tender di instansinya. Sikap tersebut paling tepat mencerminkan nilai...',
                'scoring_type'  => 'fixed',
                'correct_score' => 5,
                'wrong_score'   => 0,
                'explanation'   => 'Menolak pemberian dari pihak yang memiliki benturan kepentingan merupakan wujud nyata integritas dan pencegahan gratifikasi.',
                'options'       => [
                    ['A', 'Nasionalisme', 0, 0],
                    ['B', 'Integritas', 5, 1],
                    ['C', 'Bela Negara', 0, 0],
                    ['D', 'Patriotisme', 0, 0],
                    ['E', 'Sovereignitas', 0, 0],
                ],
            ],
            [
                'category_id'   => $categories['TWK'],
                'sub_category'  => 'Bela Negara',
                'difficulty'    => 'easy',
                'question_text' => 'Membeli dan bangga menggunakan produk UMKM dalam negeri di tengah gempuran produk impor merupakan contoh implementasi nilai bela negara berupa...',
                'scoring_type'  => 'fixed',
                'correct_score' => 5,
                'wrong_score'   => 0,
                'explanation'   => 'Mendukung ekonomi nasional melalui penggunaan produk dalam negeri merupakan perwujudan cinta tanah air.',
                'options'       => [
                    ['A', 'Cinta tanah air', 5, 1],
                    ['B', 'Kemampuan awal bela negara', 0, 0],
                    ['C', 'Kesadaran hukum internasional', 0, 0],
                    ['D', 'Ketahanan militer', 0, 0],
                    ['E', 'Otonomi daerah', 0, 0],
                ],
            ],
            [
                'category_id'   => $categories['TWK'],
                'sub_category'  => 'Bahasa Negara',
                'difficulty'    => 'medium',
                'question_text' => 'Penulisan kalimat yang sesuai dengan kaidah EYD V adalah...',
                'scoring_type'  => 'fixed',
                'correct_score' => 5,
                'wrong_score'   => 0,
                'explanation'   => 'Kata depan "di" dipisah untuk keterangan tempat ("di kantor"), sedangkan awalan "di-" digabung ("dilaksanakan").',
                'options'       => [
                    ['A', 'Rapat itu di laksanakan dikantor pusat.', 0, 0],
                    ['B', 'Rapat itu dilaksanakan di kantor pusat.', 5, 1],
                    ['C', 'Rapat itu di laksanakan di kantor pusat.', 0, 0],
                    ['D', 'Rapat itu dilaksanakan dikantor pusat.', 0, 0],
                    ['E', 'Rapat itu di-laksanakan di kantor pusat.', 0, 0],
                ],
            ],
            [
                'category_id'   => $categories['TIU'],
                'sub_category'  => 'Analogi Verbal',
                'difficulty'    => 'easy',
                'question_text' => 'GURU : SEKOLAH = ... : ...',
                'scoring_type'  => 'fixed',
                'correct_score' => 5,
                'wrong_score'   => 0,
                'explanation'   => 'Hubungan profesi dan tempat kerja utamanya: Guru bekerja di Sekolah, Hakim bekerja di Pengadilan.',
                'options'       => [
                    ['A', 'DOKTER : OBAT', 0, 0],
                    ['B', 'HAKIM : PENGADILAN', 5, 1],
                    ['C', 'PETANI : CANGKUL', 0, 0],
                    ['D', 'KOKI : MASAKAN', 0, 0],
                    ['E', 'PILOT : PENUMPANG', 0, 0],
                ],
            ],
            [
                'category_id'   => $categories['TIU'],
                'sub_category'  => 'Perbandingan Kuantitatif',
                'difficulty'    => 'medium',
                'question_text' => 'Sebuah proyek perbaikan jalan dapat diselesaikan oleh 12 pekerja dalam waktu 20 hari. Jika proyek ingin diselesaikan dalam 15 hari, berapa tambahan pekerja yang dibutuhkan?',
                'scoring_type'  => 'fixed',
                'correct_score' => 5,
                'wrong_score'   => 0,
                'explanation'   => 'Perbandingan berbalik nilai: 12 × 20 = P × 15 → P = 240 / 15 = 16 pekerja. Tambahan pekerja = 16 - 12 = 4 orang.',
                'options'       => [
                    ['A', '3 orang', 0, 0],
                    ['B', '4 orang', 5, 1],
                    ['C', '5 orang', 0, 0],
                    ['D', '6 orang', 0, 0],
                    ['E', '8 orang', 0, 0],
                ],
            ],
            [
                'category_id'   => $categories['TIU'],
                'sub_category'  => 'Aritmatika Sosial',
                'difficulty'    => 'medium',
                'question_text' => 'Harga sebuah buku setelah mendapat diskon 20% adalah Rp64.000. Berapakah harga buku sebelum diskon?',
                'scoring_type'  => 'fixed',
                'correct_score' => 5,
                'wrong_score'   => 0,
                'explanation'   => '80% × Harga Awal = 64.000 → Harga Awal = 64.000 / 0,8 = Rp80.000.',
                'options'       => [
                    ['A', 'Rp76.800', 0, 0],
                    ['B', 'Rp78.000', 0, 0],
                    ['C', 'Rp80.000', 5, 1],
                    ['D', 'Rp82.000', 0, 0],
                    ['E', 'Rp84.000', 0, 0],
                ],
            ],
            [
                'category_id'   => $categories['TKP'],
                'sub_category'  => 'Jejaring Kerja',
                'difficulty'    => 'medium',
                'question_text' => 'Anda ditunjuk menjadi ketua tim lintas bidang yang anggotanya belum saling mengenal dan memiliki gaya kerja berbeda. Langkah awal yang paling efektif adalah...',
                'scoring_type'  => 'scale',
                'correct_score' => 5,
                'wrong_score'   => 1,
                'explanation'   => 'Membangun kejelasan peran, menyamakan visi, dan membuka ruang komunikasi tim sejak awal menghasilkan skor tertinggi (5).',
                'options'       => [
                    ['A', 'Mengadakan rapat koordinasi awal untuk menyamakan target, membagi peran secara adil, dan membuka kanal komunikasi', 5, 1],
                    ['B', 'Langsung membagikan daftar tugas lewat grup pesan agar cepat dikerjakan', 3, 0],
                    ['C', 'Membiarkan anggota beradaptasi sendiri sambil mengerjakan tugas masing-masing', 1, 0],
                    ['D', 'Meminta atasan menentukan siapa saja yang harus bekerja sama dengan siapa', 2, 0],
                    ['E', 'Mengobrol santai secara pribadi dengan beberapa anggota yang tampak aktif', 4, 0],
                ],
            ],
            [
                'category_id'   => $categories['TKP'],
                'sub_category'  => 'Anti Radikalisme',
                'difficulty'    => 'hard',
                'question_text' => 'Di grup komunikasi kantor, seorang rekan membagikan artikel provokatif yang menyudutkan kelompok masyarakat tertentu tanpa sumber jelas. Sikap Anda sebagai ASN adalah...',
                'scoring_type'  => 'scale',
                'correct_score' => 5,
                'wrong_score'   => 1,
                'explanation'   => 'Mengingatkan secara santun untuk verifikasi fakta/tabayyun serta menjaga ruang kerja bebas ujaran kebencian menunjukkan integritas dan sikap anti radikalisme (poin 5).',
                'options'       => [
                    ['A', 'Ikut membaca saja tanpa berkomentar agar tidak terjadi perdebatan', 2, 0],
                    ['B', 'Langsung keluar dari grup kantor karena tidak nyaman', 1, 0],
                    ['C', 'Mengingatkan secara bijak di grup untuk mengecek kebenaran informasi dan tidak menyebarkan konten yang berpotensi memecah belah', 5, 1],
                    ['D', 'Menegur rekan tersebut dengan kata-kata keras di depan umum', 3, 0],
                    ['E', 'Mengirim pesan pribadi ke admin grup untuk menghapus pesan tersebut secara diam-diam', 4, 0],
                ],
            ],
        ];

        $addedQuestionIds = [];
        foreach ($extraQuestions as $q) {
            $exists = $this->db->table('questions')
                ->where('question_text', $q['question_text'])
                ->countAllResults();

            if ($exists === 0) {
                $options = $q['options'];
                unset($q['options']);
                $q['is_active']  = 1;
                $q['created_at'] = $now;
                $q['updated_at'] = $now;
                $this->db->table('questions')->insert($q);
                $qId = (int) $this->db->insertID();
                $addedQuestionIds[] = $qId;

                foreach ($options as [$label, $text, $weight, $isCorrect]) {
                    $this->db->table('question_options')->insert([
                        'question_id'  => $qId,
                        'option_label' => $label,
                        'option_text'  => $text,
                        'score_weight' => $weight,
                        'is_correct'   => $isCorrect,
                        'created_at'   => $now,
                        'updated_at'   => $now,
                    ]);
                }
            }
        }

        // 5. Pastikan ada paket Try Out Lengkap yang memuat semua soal terbaru
        $akbarSlug = 'tryout-skd-lengkap-komprehensif';
        $akbarPkg  = $this->db->table('tryout_packages')->where('slug', $akbarSlug)->get()->getRowArray();

        $allActiveQuestions = $this->db->table('questions q')
            ->select('q.id, c.code AS category_code')
            ->join('categories c', 'c.id = q.category_id')
            ->where('q.is_active', 1)
            ->orderBy('c.sort_order', 'ASC')
            ->orderBy('q.id', 'ASC')
            ->get()
            ->getResultArray();

        if ($akbarPkg === null && $allActiveQuestions !== []) {
            $comp = ['TWK' => 0, 'TIU' => 0, 'TKP' => 0];
            foreach ($allActiveQuestions as $aq) {
                $code = strtoupper($aq['category_code']);
                if (isset($comp[$code])) {
                    $comp[$code]++;
                }
            }

            $this->db->table('tryout_packages')->insert([
                'title'             => 'Try Out Akbar SKD CPNS #1 (Komprehensif)',
                'slug'              => $akbarSlug,
                'description'       => 'Paket try out komprehensif mencakup seluruh sub-materi TWK, TIU, dan TKP dengan papan peringkat nasional.',
                'package_type'      => 'tryout_akbar',
                'category_id'       => null,
                'duration_minutes'  => 25,
                'total_questions'   => count($allActiveQuestions),
                'composition_rules' => json_encode($comp),
                'is_active'         => 1,
                'is_featured'       => 1,
                'access_level'      => 'free',
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);
            $akbarId = (int) $this->db->insertID();

            foreach ($allActiveQuestions as $idx => $aq) {
                $this->db->table('tryout_package_questions')->insert([
                    'tryout_package_id' => $akbarId,
                    'question_id'       => (int) $aq['id'],
                    'question_order'    => $idx + 1,
                    'created_at'        => $now,
                ]);
            }

            // 6. Seed riwayat skor simulasi untuk Leaderboard agar langsung informatif
            $seedAttempts = [
                [
                    'user_id' => $userIds['siti@cpns.test'] ?? null,
                    'twk' => 95, 'tiu' => 115, 'tkp' => 188, 'passed' => 1, 'mins' => 18,
                ],
                [
                    'user_id' => $userIds['andi@cpns.test'] ?? null,
                    'twk' => 80, 'tiu' => 95, 'tkp' => 172, 'passed' => 1, 'mins' => 21,
                ],
                [
                    'user_id' => $userIds['dewi@cpns.test'] ?? null,
                    'twk' => 60, 'tiu' => 85, 'tkp' => 169, 'passed' => 0, 'mins' => 23,
                ],
            ];

            foreach ($seedAttempts as $sa) {
                if ($sa['user_id'] === null) {
                    continue;
                }
                $started   = Time::now('Asia/Jakarta')->subHours(3)->toDateTimeString();
                $ends      = Time::now('Asia/Jakarta')->subHours(3)->addMinutes(25)->toDateTimeString();
                $submitted = Time::now('Asia/Jakarta')->subHours(3)->addMinutes($sa['mins'])->toDateTimeString();

                $this->db->table('exam_attempts')->insert([
                    'user_id'           => $sa['user_id'],
                    'tryout_package_id' => $akbarId,
                    'started_at'        => $started,
                    'ends_at'           => $ends,
                    'submitted_at'      => $submitted,
                    'status'            => 'completed',
                    'twk_score'         => $sa['twk'],
                    'tiu_score'         => $sa['tiu'],
                    'tkp_score'         => $sa['tkp'],
                    'total_score'       => $sa['twk'] + $sa['tiu'] + $sa['tkp'],
                    'is_passed'         => $sa['passed'],
                    'passing_snapshot'  => json_encode([
                        'TWK' => ['name' => 'Tes Wawasan Kebangsaan', 'passing_grade' => 65, 'achieved' => $sa['twk'], 'question_count' => $comp['TWK'], 'relevant' => true, 'passed' => $sa['twk'] >= 65],
                        'TIU' => ['name' => 'Tes Intelegensia Umum', 'passing_grade' => 80, 'achieved' => $sa['tiu'], 'question_count' => $comp['TIU'], 'relevant' => true, 'passed' => $sa['tiu'] >= 80],
                        'TKP' => ['name' => 'Tes Karakteristik Pribadi', 'passing_grade' => 166, 'achieved' => $sa['tkp'], 'question_count' => $comp['TKP'], 'relevant' => true, 'passed' => $sa['tkp'] >= 166],
                    ], JSON_UNESCAPED_UNICODE),
                    'created_at'        => $now,
                    'updated_at'        => $now,
                ]);
            }
        }
    }
}
