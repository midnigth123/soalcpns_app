<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use CodeIgniter\I18n\Time;

class InitialSeeder extends Seeder
{
    public function run(): void
    {
        $now = Time::now('Asia/Jakarta')->toDateTimeString();

        // 1. Seed Users (Admin & Peserta) - baca override dari .env bila tersedia
        $adminPassword   = trim((string) env('SEED_ADMIN_PASSWORD', 'admin123'));
        $pesertaPassword = trim((string) env('SEED_PESERTA_PASSWORD', 'peserta123'));

        $users = [
            [
                'name'          => 'Administrator CPNS',
                'email'         => 'admin@cpns.test',
                'password_hash' => password_hash($adminPassword !== '' ? $adminPassword : 'admin123', PASSWORD_DEFAULT),
                'role'          => 'admin',
                'is_active'     => 1,
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
            [
                'name'          => 'Budi Santoso',
                'email'         => 'peserta@cpns.test',
                'password_hash' => password_hash($pesertaPassword !== '' ? $pesertaPassword : 'peserta123', PASSWORD_DEFAULT),
                'role'          => 'peserta',
                'is_active'     => 1,
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
        ];

        foreach ($users as $user) {
            $exists = $this->db->table('users')->where('email', $user['email'])->countAllResults();
            if ($exists === 0) {
                $this->db->table('users')->insert($user);
            }
        }

        // 2. Seed Categories (TWK, TIU, TKP)
        $categories = [
            [
                'code'          => 'TWK',
                'name'          => 'Tes Wawasan Kebangsaan',
                'slug'          => 'twk',
                'description'   => 'Mengukur penguasaan pengetahuan dan kemampuan mengimplementasikan nasionalisme, integritas, bela negara, pilar negara, dan bahasa negara.',
                'scoring_type'  => 'fixed',
                'passing_grade' => 65,
                'sort_order'    => 1,
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
            [
                'code'          => 'TIU',
                'name'          => 'Tes Intelegensia Umum',
                'slug'          => 'tiu',
                'description'   => 'Mengukur kemampuan verbal (analogi, silogisme, analitis), numerik (berhitung, deret angka, perbandingan), dan figural.',
                'scoring_type'  => 'fixed',
                'passing_grade' => 80,
                'sort_order'    => 2,
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
            [
                'code'          => 'TKP',
                'name'          => 'Tes Karakteristik Pribadi',
                'slug'          => 'tkp',
                'description'   => 'Mengukur pelayanan publik, jejaring kerja, sosial budaya, teknologi informasi dan komunikasi, profesionalisme, serta anti radikalisme.',
                'scoring_type'  => 'scale',
                'passing_grade' => 166,
                'sort_order'    => 3,
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
        ];

        $categoryIds = [];
        foreach ($categories as $cat) {
            $row = $this->db->table('categories')->where('code', $cat['code'])->get()->getRowArray();
            if ($row === null) {
                $this->db->table('categories')->insert($cat);
                $categoryIds[$cat['code']] = (int) $this->db->insertID();
            } else {
                $categoryIds[$cat['code']] = (int) $row['id'];
            }
        }

        // 3. Seed Materials
        $materials = [
            [
                'category_id' => $categoryIds['TWK'],
                'title'       => 'Pilar Negara: Pancasila & UUD NRI Tahun 1945',
                'slug'        => 'pilar-negara-pancasila-uud-1945',
                'summary'     => 'Memahami kedudukan Pancasila sebagai dasar negara, ideologi terbuka, serta sistematika & pasal-pasal kunci UUD 1945 pasca amandemen.',
                'key_points'  => json_encode([
                    'Pancasila ditetapkan sebagai dasar negara pada sidang PPKI 18 Agustus 1945.',
                    'Pasal 1 ayat (3) UUD 1945 menegaskan Indonesia adalah negara hukum.',
                    'Pasal 27–34 UUD 1945 memuat hak dan kewajiban warga negara serta kesejahteraan sosial.',
                ], JSON_UNESCAPED_UNICODE),
                'content'     => '<h5>1. Kedudukan Pancasila</h5><p>Pancasila berfungsi sebagai dasar negara (<em>philosophische grondslag</em>) dan pandangan hidup bangsa. Sebagai ideologi terbuka, nilai dasar Pancasila bersifat tetap, sedangkan nilai instrumental dan praksis dapat berkembang sesuai dinamika masyarakat.</p><h5>2. UUD NRI Tahun 1945</h5><p>Setelah empat kali amandemen (1999–2002), UUD 1945 terdiri atas Pembukaan dan Pasal-Pasal. Pembukaan UUD 1945 alinea ke-4 memuat tujuan negara dan rumusan Pancasila yang sah.</p>',
                'sort_order'  => 1,
                'status'      => 'published',
                'created_at'  => $now,
                'updated_at'  => $now,
            ],
            [
                'category_id' => $categoryIds['TIU'],
                'title'       => 'Penalaran Logis: Silogisme & Penarikan Kesimpulan',
                'slug'        => 'penalaran-logis-silogisme',
                'summary'     => 'Rumus cepat penarikan kesimpulan Modus Ponens, Modus Tollens, dan Silogisme Hipotetis.',
                'key_points'  => json_encode([
                    'Modus Ponens: Jika P → Q, dan P benar, maka Q benar.',
                    'Modus Tollens: Jika P → Q, dan ~Q benar, maka ~P benar.',
                    'Ekuivalensi implikasi: (P → Q) ≡ (~Q → ~P) ≡ (~P ∨ Q).',
                ], JSON_UNESCAPED_UNICODE),
                'content'     => '<h5>Aturan Dasar Logika</h5><p>Dalam soal TIU CPNS, perhatikan kata kunci kuantor: <strong>semua</strong> berlawanan dengan <strong>beberapa/ada ... yang tidak</strong>. Jika premis menyebut "Sebagian A adalah B" dan "Semua B adalah C", maka kesimpulan sah adalah "Sebagian A adalah C".</p>',
                'sort_order'  => 1,
                'status'      => 'published',
                'created_at'  => $now,
                'updated_at'  => $now,
            ],
            [
                'category_id' => $categoryIds['TKP'],
                'title'       => 'Pelayanan Publik & Profesionalisme ASN',
                'slug'        => 'pelayanan-publik-profesionalisme-asn',
                'summary'     => 'Prinsip memilih jawaban bernilai poin 5 pada aspek Pelayanan Publik, Jejaring Kerja, dan TIK.',
                'key_points'  => json_encode([
                    'Prioritaskan kepentingan publik/pelayanan di atas kepentingan pribadi.',
                    'Pilih opsi yang solutif, proaktif, taat prosedur, dan kolaboratif.',
                    'Dalam aspek TIK, pilih adaptasi teknologi yang meningkatkan efisiensi kerja.',
                ], JSON_UNESCAPED_UNICODE),
                'content'     => '<h5>Strategi Menjawab Soal TKP</h5><p>Setiap opsi jawaban TKP memiliki bobot 1 hingga 5. Opsi bernilai 5 mencerminkan sikap ASN berAKHLAK: Berorientasi Pelayanan, Akuntabel, Kompeten, Harmonis, Loyal, Adaptif, dan Kolaboratif.</p>',
                'sort_order'  => 1,
                'status'      => 'published',
                'created_at'  => $now,
                'updated_at'  => $now,
            ],
        ];

        foreach ($materials as $mat) {
            $exists = $this->db->table('materials')->where('slug', $mat['slug'])->countAllResults();
            if ($exists === 0) {
                $this->db->table('materials')->insert($mat);
            }
        }

        // 4. Seed Sample Question Bank (TWK, TIU, TKP)
        $sampleQuestions = [
            // TWK 1
            [
                'category_id'   => $categoryIds['TWK'],
                'sub_category'  => 'Pilar Negara',
                'difficulty'    => 'easy',
                'question_text' => 'Pasal dalam UUD NRI Tahun 1945 yang menegaskan bahwa Negara Indonesia adalah negara hukum adalah...',
                'scoring_type'  => 'fixed',
                'correct_score' => 5,
                'wrong_score'   => 0,
                'explanation'   => 'Pasal 1 ayat (3) UUD NRI Tahun 1945 hasil Amandemen Ketiga menegaskan bahwa "Negara Indonesia adalah negara hukum".',
                'options'       => [
                    ['A', 'Pasal 1 ayat (1)', 0, 0],
                    ['B', 'Pasal 1 ayat (2)', 0, 0],
                    ['C', 'Pasal 1 ayat (3)', 5, 1],
                    ['D', 'Pasal 2 ayat (1)', 0, 0],
                    ['E', 'Pasal 3 ayat (1)', 0, 0],
                ],
            ],
            // TWK 2
            [
                'category_id'   => $categoryIds['TWK'],
                'sub_category'  => 'Nasionalisme',
                'difficulty'    => 'medium',
                'question_text' => 'Semboyan Bhinneka Tunggal Ika yang tercantum pada lambang negara Garuda Pancasila berasal dari kitab Sutasoma karya...',
                'scoring_type'  => 'fixed',
                'correct_score' => 5,
                'wrong_score'   => 0,
                'explanation'   => 'Semboyan Bhinneka Tunggal Ika berasal dari Kakawin Sutasoma karangan Mpu Tantular pada masa Kerajaan Majapahit.',
                'options'       => [
                    ['A', 'Mpu Prapanca', 0, 0],
                    ['B', 'Mpu Tantular', 5, 1],
                    ['C', 'Mpu Gandring', 0, 0],
                    ['D', 'Mpu Sedah', 0, 0],
                    ['E', 'Mpu Panuluh', 0, 0],
                ],
            ],
            // TIU 1
            [
                'category_id'   => $categoryIds['TIU'],
                'sub_category'  => 'Silogisme',
                'difficulty'    => 'medium',
                'question_text' => 'Semua ASN wajib mengikuti pelatihan dasar. Sebagian peserta ujian hari ini adalah ASN. Kesimpulan yang paling tepat adalah...',
                'scoring_type'  => 'fixed',
                'correct_score' => 5,
                'wrong_score'   => 0,
                'explanation'   => 'Karena semua ASN wajib mengikuti pelatihan dasar dan sebagian peserta adalah ASN, maka sebagian peserta ujian hari ini wajib mengikuti pelatihan dasar.',
                'options'       => [
                    ['A', 'Semua peserta ujian hari ini wajib mengikuti pelatihan dasar', 0, 0],
                    ['B', 'Sebagian peserta ujian hari ini wajib mengikuti pelatihan dasar', 5, 1],
                    ['C', 'Semua yang mengikuti pelatihan dasar adalah peserta ujian hari ini', 0, 0],
                    ['D', 'Tidak ada peserta ujian hari ini yang wajib mengikuti pelatihan dasar', 0, 0],
                    ['E', 'Sebagian ASN tidak wajib mengikuti pelatihan dasar', 0, 0],
                ],
            ],
            // TIU 2
            [
                'category_id'   => $categoryIds['TIU'],
                'sub_category'  => 'Deret Angka',
                'difficulty'    => 'easy',
                'question_text' => 'Tentukan angka selanjutnya dari deret berikut: 3, 6, 11, 18, 27, ...',
                'scoring_type'  => 'fixed',
                'correct_score' => 5,
                'wrong_score'   => 0,
                'explanation'   => 'Selisih antar suku adalah bilangan ganjil berurutan: +3, +5, +7, +9. Maka suku berikutnya adalah 27 + 11 = 38.',
                'options'       => [
                    ['A', '35', 0, 0],
                    ['B', '36', 0, 0],
                    ['C', '37', 0, 0],
                    ['D', '38', 5, 1],
                    ['E', '39', 0, 0],
                ],
            ],
            // TKP 1
            [
                'category_id'   => $categoryIds['TKP'],
                'sub_category'  => 'Pelayanan Publik',
                'difficulty'    => 'medium',
                'question_text' => 'Saat jam istirahat kantor hampir berakhir, seorang warga lansia datang ke loket layanan Anda dengan kebingungan mengisi formulir permohonan. Sikap Anda adalah...',
                'scoring_type'  => 'scale',
                'correct_score' => 5,
                'wrong_score'   => 1,
                'explanation'   => 'Opsi terbaik (skor 5) menunjukkan empati, kesiapsiagaan melayani tanpa menunda, serta memberikan panduan ramah kepada masyarakat rentan/lansia.',
                'options'       => [
                    ['A', 'Menyuruh warga tersebut menunggu sampai jam istirahat selesai sepenuhnya', 2, 0],
                    ['B', 'Menjelaskan secara singkat bahwa formulir harus diisi sendiri sebelum ke loket', 1, 0],
                    ['C', 'Segera menyambut dengan ramah, membantu membacakan dan memandu pengisian formulir hingga selesai', 5, 1],
                    ['D', 'Meminta petugas keamanan untuk mengarahkan warga tersebut ke meja informasi', 3, 0],
                    ['E', 'Menerima berkasnya dan meminta warga kembali besok agar tidak antre', 4, 0],
                ],
            ],
            // TKP 2
            [
                'category_id'   => $categoryIds['TKP'],
                'sub_category'  => 'Teknologi Informasi dan Komunikasi',
                'difficulty'    => 'medium',
                'question_text' => 'Instansi Anda baru saja menerapkan aplikasi persuratan digital baru, namun beberapa rekan senior kesulitan menggunakannya sehingga pekerjaan tim melambat. Tindakan Anda adalah...',
                'scoring_type'  => 'scale',
                'correct_score' => 5,
                'wrong_score'   => 1,
                'explanation'   => 'Opsi bernilai 5 mencerminkan sikap adaptif terhadap teknologi, kolaboratif membantu rekan kerja, dan proaktif membuat panduan sederhana agar tim cepat menguasai sistem.',
                'options'       => [
                    ['A', 'Fokus menyelesaikan tugas pribadi karena setiap pegawai bertanggung jawab atas kemampuannya', 1, 0],
                    ['B', 'Mengajak rekan-rekan membuat sesi belajar singkat dan panduan langkah demi langkah penggunaan aplikasi', 5, 1],
                    ['C', 'Membantu jika rekan tersebut secara khusus meminta tolong kepada saya', 3, 0],
                    ['D', 'Melaporkan kepada atasan agar rekan senior diberikan pelatihan resmi terlebih dahulu', 4, 0],
                    ['E', 'Mengusulkan kembali ke sistem manual sampai semua pegawai siap', 2, 0],
                ],
            ],
        ];

        $insertedQuestionIds = [
            'TWK' => [],
            'TIU' => [],
            'TKP' => [],
        ];

        if ($this->db->table('questions')->countAllResults() === 0) {
            foreach ($sampleQuestions as $q) {
                $options = $q['options'];
                unset($q['options']);
                $q['is_active']  = 1;
                $q['created_at'] = $now;
                $q['updated_at'] = $now;

                $this->db->table('questions')->insert($q);
                $qId = (int) $this->db->insertID();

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

                if ($q['category_id'] === $categoryIds['TWK']) {
                    $insertedQuestionIds['TWK'][] = $qId;
                } elseif ($q['category_id'] === $categoryIds['TIU']) {
                    $insertedQuestionIds['TIU'][] = $qId;
                } else {
                    $insertedQuestionIds['TKP'][] = $qId;
                }
            }
        } else {
            foreach ($this->db->table('questions')->get()->getResultArray() as $row) {
                if ((int) $row['category_id'] === $categoryIds['TWK']) {
                    $insertedQuestionIds['TWK'][] = (int) $row['id'];
                } elseif ((int) $row['category_id'] === $categoryIds['TIU']) {
                    $insertedQuestionIds['TIU'][] = (int) $row['id'];
                } else {
                    $insertedQuestionIds['TKP'][] = (int) $row['id'];
                }
            }
        }

        // 5. Seed Try Out Packages
        if ($this->db->table('tryout_packages')->countAllResults() === 0) {
            $allQuestionIds = array_merge(
                $insertedQuestionIds['TWK'],
                $insertedQuestionIds['TIU'],
                $insertedQuestionIds['TKP']
            );

            $this->db->table('tryout_packages')->insert([
                'title'             => 'Try Out Mini SKD CPNS (TWK + TIU + TKP)',
                'slug'              => 'tryout-mini-skd-cpns',
                'description'       => 'Simulasi CAT SKD CPNS gabungan TWK, TIU, dan TKP dengan timer otomatis dan evaluasi passing grade.',
                'package_type'      => 'tryout_akbar',
                'category_id'       => null,
                'duration_minutes'  => 15,
                'total_questions'   => count($allQuestionIds),
                'composition_rules' => json_encode([
                    'TWK' => count($insertedQuestionIds['TWK']),
                    'TIU' => count($insertedQuestionIds['TIU']),
                    'TKP' => count($insertedQuestionIds['TKP']),
                ]),
                'is_active'         => 1,
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);
            $pkg1Id = (int) $this->db->insertID();

            foreach ($allQuestionIds as $idx => $qId) {
                $this->db->table('tryout_package_questions')->insert([
                    'tryout_package_id' => $pkg1Id,
                    'question_id'       => $qId,
                    'question_order'    => $idx + 1,
                    'created_at'        => $now,
                ]);
            }

            // Paket Latihan Khusus TIU
            $this->db->table('tryout_packages')->insert([
                'title'             => 'Latihan Fokus TIU (Penalaran & Numerik)',
                'slug'              => 'latihan-fokus-tiu',
                'description'       => 'Mode latihan terfokus khusus subtes Tes Intelegensia Umum (TIU).',
                'package_type'      => 'latihan_kategori',
                'category_id'       => $categoryIds['TIU'],
                'duration_minutes'  => 10,
                'total_questions'   => count($insertedQuestionIds['TIU']),
                'composition_rules' => json_encode(['TIU' => count($insertedQuestionIds['TIU'])]),
                'is_active'         => 1,
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);
            $pkg2Id = (int) $this->db->insertID();

            foreach ($insertedQuestionIds['TIU'] as $idx => $qId) {
                $this->db->table('tryout_package_questions')->insert([
                    'tryout_package_id' => $pkg2Id,
                    'question_id'       => $qId,
                    'question_order'    => $idx + 1,
                    'created_at'        => $now,
                ]);
            }
        }

        $this->call(CompleteContentSeeder::class);
    }
}
