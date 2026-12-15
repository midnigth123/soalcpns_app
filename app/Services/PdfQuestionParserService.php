<?php

namespace App\Services;

use Smalot\PdfParser\Parser;

class PdfQuestionParserService
{
    /**
     * Ekstrak teks mentah dari file PDF menggunakan smalot/pdfparser.
     */
    public function extractTextFromPdf(string $filePath): string
    {
        $parser = new Parser();
        $pdf    = $parser->parseFile($filePath);

        return $pdf->getText();
    }

    /**
     * Deteksi kategori, sub-materi, dan judul default dari nama file PDF.
     *
     * @return array{category: ?string, sub_category: string, title: string}
     */
    public function inferMetaFromFilename(string $filename): array
    {
        $base = pathinfo($filename, PATHINFO_FILENAME);
        $base = trim((string) preg_replace('/\s+/', ' ', str_replace(['_', '-'], ' ', $base)));

        $category    = null;
        $subCategory = '';

        if (preg_match('/^(TWK|TIU|TKP)\b(?:\s+(.*))?$/i', $base, $m)) {
            $category  = strtoupper($m[1]);
            $remainder = trim((string) ($m[2] ?? ''));
            if ($remainder !== '' && ! preg_match('/^\d+$/', $remainder)) {
                $subCategory = $this->formatSubCategoryTitle($remainder);
            }
        }

        return [
            'category'     => $category,
            'sub_category' => $subCategory,
            'title'        => $base !== '' ? $base : 'Try Out SKD CPNS (Import PDF)',
        ];
    }

    private function formatSubCategoryTitle(string $raw): string
    {
        $clean = trim((string) preg_replace('/\s+/', ' ', $raw));
        if ($clean === '') {
            return '';
        }

        if (stripos($clean, 'TEKNOLOGI INFORMASI DAN KOMUNIKASI') !== false) {
            return 'Adaptasi TIK';
        }
        if (stripos($clean, 'PILAR NEGARA DAN EMPAT KONSENSUS') !== false) {
            return 'Pilar Negara & Empat Konsensus';
        }

        $titled = mb_convert_case(mb_strtolower($clean), MB_CASE_TITLE, 'UTF-8');
        $titled = preg_replace_callback(
            '/\b(Dan|Atau|Yang|Di|Ke|Dari|Terhadap)\b/u',
            static fn (array $m): string => mb_strtolower($m[1]),
            $titled
        );
        $titled = preg_replace('/\bTik\b/u', 'TIK', (string) $titled);

        return trim((string) $titled);
    }

    /**
     * Bersihkan notasi LaTeX sederhana (misal \(\frac{2}{3}\), \times, \div, \pi) menjadi teks matematika terbaca.
     */
    private function cleanMathText(string $text): string
    {
        if (! str_contains($text, '\\')) {
            return $text;
        }

        $cleaned = str_replace(['\\(', '\\)', '\\[', '\\]', '\\%'], ['', '', '', '', '%'], $text);
        $cleaned = preg_replace('/\\\\text\{([^}]*)\}/', '$1', $cleaned);

        // Tangani \frac{a}{b} (termasuk jika sudah dibuka \text{})
        for ($i = 0; $i < 3; $i++) {
            $cleaned = preg_replace('/\\\\frac\{([^}]*)\}\{([^}]*)\}/', '$1/$2', (string) $cleaned);
        }

        $cleaned = str_replace(
            ['\\times', '\\div', '\\pi', '\\cdot', '\\leq', '\\geq', '\\neq', '\\pm'],
            ['×', '÷', 'π', '·', '≤', '≥', '≠', '±'],
            (string) $cleaned
        );

        return trim((string) preg_replace('/\s{2,}/', ' ', $cleaned));
    }

    /**
     * Parse teks bank soal CPNS dari berbagai variasi format PDF menjadi array terstruktur.
     *
     * @return array{
     *     meta: array{title: string, duration_minutes: int},
     *     questions: list<array<string, mixed>>,
     *     summary: array{total: int, by_category: array<string, int>, missing_keys: int}
     * }
     */
    public function parseText(string $rawText, string $defaultCategory = 'TWK', string $defaultSubCategory = ''): array
    {
        $text = str_replace(["\r\n", "\r"], "\n", $rawText);
        $text = str_replace(["\u{00A0}", "\u{2013}", "\u{2014}"], [' ', '-', '-'], $text);

        $title           = 'Try Out SKD CPNS (Import PDF)';
        $durationMinutes = 100;

        if (preg_match('/^\s*(TRY\s*OUT[^\n]+)/im', $text, $mTitle)) {
            $title = trim($mTitle[1]);
        }
        if (preg_match('/Waktu\s*:\s*(\d+)\s*menit/i', $text, $mDur)) {
            $durationMinutes = max(1, (int) $mDur[1]);
        }

        // Cari heading bagian Kunci Jawaban / Rekapitulasi (mendukung awalan A./B./C./D. atau BAGIAN I/II/III/IV serta akhiran seksi)
        $splitPos   = null;
        $splitRegex = '/^\s*(?:(?:[A-Z]\.|BAGIAN\s+[IVX0-9]+\s*[-–])\s*)?(?:(?:Rekap(?:itulasi)?\s+)?Kunci\s+Jawaban(?:\s+(?:dan|&)\s+Pembahasan(?:\s+Lengkap)?)?|Pembahasan\s+Lengkap)(?:\s*[-–:(].{0,60}|\s+(?:Paket\s+\d+|TWK|TIU|TKP|SKD)[^\n]{0,40})?\s*$/im';
        if (preg_match($splitRegex, $text, $mSplit, PREG_OFFSET_CAPTURE)) {
            $splitPos = (int) $mSplit[0][1];
        }

        $questionsText = $splitPos !== null ? substr($text, 0, $splitPos) : $text;
        $answerKeyText = $splitPos !== null ? substr($text, $splitPos) : '';

        $parsedAnswers = $this->parseAnswersSection($answerKeyText);
        $questions     = $this->parseQuestionsSection($questionsText, $defaultCategory, $defaultSubCategory, $parsedAnswers);

        $byCategory  = ['TWK' => 0, 'TIU' => 0, 'TKP' => 0];
        $missingKeys = 0;

        foreach ($questions as $q) {
            $cat = $q['category_code'];
            if (isset($byCategory[$cat])) {
                $byCategory[$cat]++;
            }
            if (empty($q['correct_option'])) {
                $missingKeys++;
            }
        }

        return [
            'meta' => [
                'title'            => $title,
                'duration_minutes' => $durationMinutes,
            ],
            'questions' => $questions,
            'summary'   => [
                'total'        => count($questions),
                'by_category'  => $byCategory,
                'missing_keys' => $missingKeys,
            ],
        ];
    }

    /**
     * Parse bagian soal bernomor (1..N) beserta opsi A..E dan deteksi kategori/sub-kategori/kesulitan otomatis.
     */
    private function parseQuestionsSection(string $text, string $defaultCategory, string $defaultSubCategory, array $parsedAnswers): array
    {
        $lines = explode("\n", $text);

        $autoDetectCat         = strtoupper($defaultCategory) === 'AUTO';
        $currentCategory       = $autoDetectCat ? 'TWK' : strtoupper($defaultCategory);
        $defaultSubCategory    = trim($defaultSubCategory);
        $currentSubCategory    = $defaultSubCategory;
        $currentDifficulty     = 'medium';
        $questions             = [];
        $currentQ              = null;
        $currentOptLabel       = null;
        $hasOptInCurrent       = false;
        $inStemList            = false;
        $inIntro               = true;
        $sharedOptions         = [];
        $capturingSharedOption = false;
        $qSectionIdx           = 0;
        $lastQNum              = 0;

        $flushQuestion = function () use (&$currentQ, &$questions, $parsedAnswers, &$sharedOptions, &$hasOptInCurrent, &$inStemList): void {
            if ($currentQ === null) {
                return;
            }
            $num       = (int) $currentQ['number'];
            $cat       = (string) ($currentQ['category_code'] ?? '');
            $secIdx    = (int) ($currentQ['_sec_idx'] ?? 0);
            unset($currentQ['_sec_idx']);

            $ansInfo   = ($cat !== '' ? ($parsedAnswers['by_cat'][$cat][$num] ?? null) : null)
                ?? ($parsedAnswers['by_sec'][$secIdx][$num] ?? null)
                ?? ($parsedAnswers['flat'][$num] ?? null);
            $keyLetter = $ansInfo['key'] ?? '';

            $currentQ['question_text']  = $this->cleanMathText(trim($currentQ['question_text']));
            $currentQ['correct_option'] = $keyLetter;
            $currentQ['explanation']    = $this->cleanMathText(trim((string) ($ansInfo['explanation'] ?? '')));

            $hasAnyOption = false;
            foreach (['A', 'B', 'C', 'D', 'E'] as $lbl) {
                $optVal = $this->cleanMathText(trim((string) ($currentQ['options'][$lbl] ?? '')));
                if ($optVal !== '') {
                    $hasAnyOption = true;
                }
                $currentQ['options'][$lbl] = $optVal;
            }

            if (! $hasAnyOption && $sharedOptions !== []) {
                foreach (['A', 'B', 'C', 'D', 'E'] as $lbl) {
                    $currentQ['options'][$lbl] = $this->cleanMathText(trim((string) ($sharedOptions[$lbl] ?? '')));
                }
                $hasAnyOption = true;
            }

            if ($currentQ['question_text'] === '' && $hasAnyOption) {
                $subLower = mb_strtolower((string) ($currentQ['sub_category'] ?? ''));
                $currentQ['question_text'] = str_contains($subLower, 'pengelompokan')
                    ? 'Pilih satu kata yang tidak termasuk dalam kelompok kata lainnya.'
                    : 'Pilih satu jawaban yang paling tepat berdasarkan opsi berikut.';
            }

            if ($currentQ['question_text'] !== '') {
                $questions[] = $currentQ;
            }
            $currentQ        = null;
            $hasOptInCurrent = false;
            $inStemList      = false;
        };

        $knownSubPattern = '/^(?:(?:[A-Z]\.\s*)?|(?:Sub\s*-?\s*Materi|Materi|Subtes)\s*:\s*)('
            . 'Verbal|Numerik|Figural\s+dan\s+Analitis|Figural|Analitis|'
            . 'Analogi\s+Figural|Serial\s+Figural|Penalaran\s+Matriks|'
            . 'Penalaran\s+Induktif|Penalaran\s+Analitis|Penalaran\s+Logis|'
            . 'Berhitung|Soal\s+Cerita|Deret\s+Angka|Deret\s+Huruf|Perbandingan\s+Kuantitatif|Perbandingan|Aritmatika(?:\s+Sosial)?|'
            . 'Analogi|Silogisme|Sinonim\s+dan\s+Antonim|Sinonim|Antonim|'
            . 'Makna\s+Kata(?:\s*,\s*Pengelompokan\s+Kata)?|Pengelompokan\s+Kata|Hubungan\s+Antarkata|'
            . 'Pelayanan\s+Publik|Jejaring\s+Kerja|Sosial\s+Budaya|Profesionalisme|TIK|Anti\s+Radikalisme|'
            . 'Nasionalisme|Integritas|Bela\s+Negara|Pilar\s+Negara(?:\s+dan\s+Empat\s+Konsensus\s+Kebangsaan)?|Bahasa\s+(?:Indonesia|Negara)'
            . ')(?:\s*\((?:Nomor|No\.?|Soal)\s*\d+[^)]*\))?$/i';

        $totalLines = count($lines);
        $nextNonEmptyLine = static function (int $fromIdx) use ($lines, $totalLines): string {
            for ($j = $fromIdx + 1; $j < $totalLines; $j++) {
                $cand = trim($lines[$j]);
                if ($cand !== '' && ! preg_match('/^(==.*==|page\s+\d+)/i', $cand)) {
                    return $cand;
                }
            }

            return '';
        };

        foreach ($lines as $lineIdx => $rawLine) {
            $line = trim($rawLine);
            if ($line === '') {
                continue;
            }

            // Abaikan marker halaman OCR jika ada
            if (preg_match('/^(==.*==|page\s+\d+)/i', $line)) {
                continue;
            }

            $isOptionPrefix   = preg_match('/^[A-E]\.\s+/', $line) === 1;
            $hasRangeSuffix   = preg_match('/\((?:Nomor|No\.?|Soal)\s*\d+/i', $line) === 1;
            $canSwitchHeading = ! $isOptionPrefix
                || $currentQ === null
                || $hasRangeSuffix
                || ($currentOptLabel === 'E')
                || preg_match('/^Nomor\s+\d+\s*[-–]\s*\d+$/i', $nextNonEmptyLine($lineIdx)) === 1;

            // Deteksi judul dokumen tunggal sebelum soal dimulai (TWK / TIU / TKP)
            if ($inIntro && $autoDetectCat) {
                if (preg_match('/^(?:TES\s+INTELEGENSIA\s+UMUM|TIU\b|BANK\s+SOAL\s+TIU\b)/i', $line)) {
                    $currentCategory = 'TIU';
                } elseif (preg_match('/^(?:TES\s+KARAKTERISTIK\s+PRIBADI|TKP\b|BANK\s+SOAL\s+TKP\b)/i', $line)) {
                    $currentCategory = 'TKP';
                } elseif (preg_match('/^(?:TES\s+WAWASAN\s+KEBANGSAAN|TWK\b|BANK\s+SOAL\s+TWK\b)/i', $line)) {
                    $currentCategory = 'TWK';
                }
            }

            // Deteksi perubahan bagian kategori utama: A. TWK, B. TIU, C. TKP
            if ($canSwitchHeading && preg_match('/^[A-C]\.\s*(TWK|TIU|TKP)(?:\s*(?:[-–:(]|$))/i', $line, $mCat)) {
                $flushQuestion();
                $currentCategory       = strtoupper($mCat[1]);
                $currentSubCategory    = $currentCategory === strtoupper($defaultCategory) ? $defaultSubCategory : '';
                $currentOptLabel       = null;
                $inIntro               = false;
                $sharedOptions         = [];
                $capturingSharedOption = false;
                continue;
            }

            // Abaikan sub-heading tingkat kesulitan ("Soal 1–10: Tingkat mudah"), cukup ambil difficulty-nya
            if (preg_match('/^Soal\s+\d+\s*[-–]\s*\d+\s*:\s*Tingkat\s+(mudah|sedang|sulit)/i', $line, $mDiff)) {
                $flushQuestion();
                $diffWord = strtolower($mDiff[1]);
                $currentDifficulty = match ($diffWord) {
                    'mudah' => 'easy',
                    'sulit' => 'hard',
                    default => 'medium',
                };
                $inIntro = false;
                continue;
            }

            // Abaikan sub-heading pembuka / pengantar yang bukan sub-materi soal
            if (preg_match('/^(?:[A-E]\.\s*(?:Pembagian\s+\d+|Dasar\s+penyusunan)|BAGIAN\s+[IVX0-9]+\s*[-–]\s*Soal\s+latihan)/i', $line)) {
                continue;
            }

            // Header BAGIAN I – SINONIM (15 SOAL), BAGIAN II – ANTONIM (15 SOAL), BAGIAN I – KEMAMPUAN VERBAL
            if (preg_match('/^BAGIAN\s+[IVX0-9]+\s*[-–]\s*(.+?)(?:\s*\(\d+\s*SOAL\))?$/i', $line, $mBagian)) {
                $flushQuestion();
                $bagianTitle = trim($mBagian[1]);
                if (preg_match('/^KEMAMPUAN\s+(VERBAL|NUMERIK|FIGURAL)/i', $bagianTitle, $mKem)) {
                    $currentSubCategory = $this->formatSubCategoryTitle($mKem[1]);
                } else {
                    $currentSubCategory = $this->formatSubCategoryTitle($bagianTitle);
                }
                $currentOptLabel       = null;
                $inIntro               = false;
                $sharedOptions         = [];
                $capturingSharedOption = false;
                continue;
            }

            // Deteksi sub-kategori dikenal (Verbal, Numerik, Silogisme, A. Silogisme (Nomor 1–12), dll.)
            if ($canSwitchHeading && preg_match($knownSubPattern, $line, $mSub)) {
                $flushQuestion();
                $currentSubCategory    = $this->formatSubCategoryTitle($mSub[1]);
                $currentOptLabel       = null;
                $inIntro               = false;
                $sharedOptions         = [];
                $capturingSharedOption = false;
                continue;
            }

            // Deteksi heading sub-materi umum (ALL CAPS atau huruf F..V atau punya "(Nomor ...)")
            $isLetteredUpperHeading = $canSwitchHeading
                && preg_match('/^[A-V]\.\s+([A-Z0-9][A-Z0-9\s,&\/-]{2,75}?)(?:\s*\((?:Nomor|No\.?|Soal)\s*\d+[^)]*\))?$/', $line, $mHeading)
                && ($line === mb_strtoupper($line, 'UTF-8') || $hasRangeSuffix || $line[0] >= 'F');
            if ($isLetteredUpperHeading && ! preg_match('/^([A-E])\.\s*(?:[A-Z]\s|Rp|\d)/', $line)) {
                $headingName = trim($mHeading[1]);
                // Pastikan bukan soal pilihan A-E dengan opsi akronim/kapital (BPK, KPK, DPR, DPD, MPR, dll.)
                if (! preg_match('/^(ABSURD|AKURAT|AMBIGU|BPK|KPK|DPR|DPD|MPR|UUD|NKRI|ASN|PNS|SKD|CAT)$/i', $headingName)) {
                    $flushQuestion();
                    $currentSubCategory    = $this->formatSubCategoryTitle($headingName);
                    $currentOptLabel       = null;
                    $inIntro               = false;
                    $sharedOptions         = [];
                    $capturingSharedOption = false;
                    continue;
                }
            }

            // Baris keterangan rentang nomor ("Nomor 1–5") di bawah judul sub-materi
            if ($currentQ === null && preg_match('/^Nomor\s+\d+\s*[-–]\s*\d+$/i', $line)) {
                continue;
            }

            // Deteksi blok opsi bersama (mis. Perbandingan Kuantitatif "Pilihan jawaban:")
            if (preg_match('/^Pilihan\s+jawaban\s*:?$/i', $line)) {
                $flushQuestion();
                $currentOptLabel       = null;
                $sharedOptions         = [];
                $capturingSharedOption = true;
                continue;
            }

            if ($capturingSharedOption && $currentQ === null && preg_match('/^([A-E])\.\s*(.+)$/', $line, $mSharedOpt)) {
                $sharedOptions[$mSharedOpt[1]] = $mSharedOpt[2];
                continue;
            }

            // Abaikan catatan & daftar ringkasan pengantar (mis. "1. Nasionalisme (21 soal).") sebelum soal nomor 1
            if ($inIntro) {
                $isIntroOutlineItem = preg_match('/^\d{1,3}\.\s+.+\(\d+\s*soal\)/i', $line) === 1;
                if ($isIntroOutlineItem || ! preg_match('/^\d{1,3}\.(?:\s+(.+))?$/', $line)) {
                    continue;
                }
            }

            // Abaikan kalimat pengantar di dalam section sebelum soal berikutnya
            if ($currentQ === null && preg_match('/^(Nasionalisme,|Untuk soal figural|Untuk soal berikut|Untuk memudahkan pengerjaan|Pilih tindakan yang paling tepat|Pilih gambar yang tepat|Pilih satu kata|Pilih pasangan kata|Petunjuk\s*:|\d+\s+Soal$|Materi\s*:|Tabel\s+jumlah|Perhatikan\s+tabel)/i', $line)) {
                continue;
            }

            // Deteksi awal soal baru atau daftar pernyataan bernomor di dalam batang soal
            if (preg_match('/^(\d{1,3})\.(?:\s+(.+))?$/', $line, $mQ)) {
                $qNum = (int) $mQ[1];
                $isStemNumberedItem = $currentQ !== null
                    && ! $hasOptInCurrent
                    && $sharedOptions === []
                    && trim($currentQ['question_text']) !== ''
                    && (
                        $inStemList
                        || $qNum === 1
                        || ($qNum < (int) $currentQ['number'] && $qNum <= 10)
                        || ($qNum <= 5 && preg_match('/:\s*$/', trim($currentQ['question_text'])) === 1)
                    );

                if ($isStemNumberedItem) {
                    $inStemList = true;
                    $currentQ['question_text'] .= "\n" . $line;
                    continue;
                }

                $inIntro               = false;
                $capturingSharedOption = false;
                $flushQuestion();

                if ($lastQNum >= 5 && $qNum === 1) {
                    $qSectionIdx++;
                }
                $lastQNum = $qNum;

                $currentOptLabel = null;
                $hasOptInCurrent = false;
                $inStemList      = false;
                $currentQ        = [
                    'number'        => $qNum,
                    '_sec_idx'      => $qSectionIdx,
                    'category_code' => $currentCategory,
                    'sub_category'  => $currentSubCategory,
                    'difficulty'    => $currentDifficulty,
                    'scoring_type'  => $currentCategory === 'TKP' ? 'scale' : 'fixed',
                    'question_text' => trim((string) ($mQ[2] ?? '')),
                    'options'       => [
                        'A' => '',
                        'B' => '',
                        'C' => '',
                        'D' => '',
                        'E' => '',
                    ],
                ];
                continue;
            }

            // Deteksi opsi jawaban: "A. Teks opsi..."
            if ($currentQ !== null && preg_match('/^([A-E])\.\s*(.+)$/', $line, $mOpt)) {
                $currentOptLabel = $mOpt[1];
                $hasOptInCurrent = true;
                $inStemList      = false;
                $currentQ['options'][$currentOptLabel] = $mOpt[2];
                continue;
            }

            // Baris lanjutan: sambungkan ke opsi aktif atau teks pertanyaan
            if ($currentQ !== null) {
                if ($currentOptLabel !== null) {
                    $currentQ['options'][$currentOptLabel] .= ' ' . $line;
                } else {
                    $currentQ['question_text'] = $currentQ['question_text'] === ''
                        ? $line
                        : ($currentQ['question_text'] . "\n" . $line);
                }
            }
        }

        $flushQuestion();

        return $questions;
    }

    /**
     * Parse semua variasi bagian Kunci Jawaban, Pembahasan Lengkap, dan Rekapitulasi
     * dengan isolasi per kategori (TWK/TIU/TKP) dan per seksi apabila penomoran diulang dari 1.
     *
     * @return array{
     *     by_cat: array<string, array<int, array{key: string, explanation: string}>>,
     *     by_sec: array<int, array<int, array{key: string, explanation: string}>>,
     *     flat: array<int, array{key: string, explanation: string}>
     * }
     */
    private function parseAnswersSection(string $text): array
    {
        $empty = ['by_cat' => [], 'by_sec' => [], 'flat' => []];
        if (trim($text) === '') {
            return $empty;
        }

        $byCat             = [];
        $bySec             = [];
        $flat              = [];
        $lines             = explode("\n", $text);
        $currentCat        = null;
        $currentSecIdx     = 0;
        $inPembahasanPass  = false;
        $lastSeenNum       = 0;
        $currentNum        = null;
        $currentTargetCat  = null;
        $currentTargetSec  = 0;
        $pendingNum        = null;
        $pendingRangeStart = null;
        $stopped           = false;

        $writeBucket = static function (array &$bucket, int $num, string $key, string $explanation, bool $overwriteExp): void {
            if (! isset($bucket[$num])) {
                $bucket[$num] = [
                    'key'         => $key,
                    'explanation' => $explanation,
                ];
                return;
            }
            if ($bucket[$num]['key'] === '') {
                $bucket[$num]['key'] = $key;
            }
            if ($explanation !== '' && ($overwriteExp || $bucket[$num]['explanation'] === '')) {
                $bucket[$num]['explanation'] = $explanation;
            }
        };

        $setAnswer = static function (int $num, string $key, string $explanation = '', bool $overwriteExp = true) use (
            &$byCat,
            &$bySec,
            &$flat,
            &$currentCat,
            &$currentSecIdx,
            &$inPembahasanPass,
            &$lastSeenNum,
            &$currentTargetCat,
            &$currentTargetSec,
            $writeBucket
        ): void {
            $key = strtoupper(trim($key));
            if ($key === '') {
                return;
            }

            if ($currentCat === null && $lastSeenNum >= 5 && $num === 1) {
                $currentSecIdx = $inPembahasanPass ? 0 : ($currentSecIdx + 1);
            }
            $lastSeenNum      = $num;
            $currentTargetCat = $currentCat;
            $currentTargetSec = $currentSecIdx;

            if ($currentCat !== null) {
                $byCat[$currentCat] ??= [];
                $writeBucket($byCat[$currentCat], $num, $key, $explanation, $overwriteExp);
            }
            $bySec[$currentSecIdx] ??= [];
            $writeBucket($bySec[$currentSecIdx], $num, $key, $explanation, $overwriteExp);
            $writeBucket($flat, $num, $key, $explanation, $overwriteExp);
        };

        foreach ($lines as $rawLine) {
            $line = trim($rawLine);
            if ($line === '' || preg_match('/^(==.*==|page\s+\d+)/i', $line)) {
                continue;
            }

            // Hentikan bagian pembahasan/rekap bila masuk catatan penutup, rumus umum, atau daftar pustaka
            if (preg_match('/^(?:(?:[A-Z]\.\s*)?Sumber\s+acuan|Daftar\s+Pustaka|Pedoman\s+Penilaian|Strategi\s+menghadapi|Catatan\s+(?:belajar|sumber)\s*:|Selamat\s+mengerjakan|[A-Z]\.\s*Rumus\s+Cepat)/i', $line)) {
                $currentNum        = null;
                $pendingNum        = null;
                $pendingRangeStart = null;
                $stopped           = true;
                continue;
            }

            if ($stopped) {
                continue;
            }

            // Deteksi pergantian blok kategori (TWK / TIU / TKP) di bagian kunci jawaban atau pembahasan
            if (preg_match('/^(?:(?:[A-Z]\.|BAGIAN\s+[IVX0-9]+\s*[-–])\s*)?(?:Kunci(?:\s+Jawaban)?\s+)?(TWK|TIU|TKP)(?:\s*(?:[-–:(].*|$))?$/i', $line, $mAnsCat)) {
                $currentCat        = strtoupper($mAnsCat[1]);
                $lastSeenNum       = 0;
                $currentNum        = null;
                $pendingNum        = null;
                $pendingRangeStart = null;
                continue;
            }
            if (preg_match('/^(?:(?:[A-Z]\.|BAGIAN\s+[IVX0-9]+\s*[-–])\s*)?(?:Kunci(?:\s+Jawaban)?\s+)?(Tes\s+Wawasan\s+Kebangsaan|Tes\s+Intelegens(?:ia|i)\s+Umum|Tes\s+Karakteristik\s+Pribadi)(?:\s*(?:[-–:(].{0,40}|$))?$/i', $line, $mFullCat)) {
                $fullLower = strtolower($mFullCat[1]);
                $currentCat = str_contains($fullLower, 'wawasan')
                    ? 'TWK'
                    : (str_contains($fullLower, 'karakteristik') ? 'TKP' : 'TIU');
                $lastSeenNum       = 0;
                $currentNum        = null;
                $pendingNum        = null;
                $pendingRangeStart = null;
                continue;
            }

            // Deteksi masuk blok Pembahasan Lengkap setelah blok rekapitulasi kunci
            if (preg_match('/^(?:(?:[A-Z]\.|BAGIAN\s+[IVX0-9]+\s*[-–])\s*)?Pembahasan\s+Lengkap\b/i', $line)) {
                $inPembahasanPass  = true;
                $currentSecIdx     = 0;
                $lastSeenNum       = 0;
                $currentNum        = null;
                $pendingNum        = null;
                $pendingRangeStart = null;
                continue;
            }

            // Abaikan header bagian kunci jawaban, sub-pembahasan, kotak tips/rumus, dan catatan koreksi
            if (preg_match('/^(?:(?:[A-Z]\.|BAGIAN\s+[IVX0-9]+\s*[-–])\s*(?:Kunci|Pembahasan|Rekap)|(?:Rekap(?:itulasi)?\s+)?Kunci\s+Jawaban|\d{1,3}\.\s*Pembahasan\b|No\.\s*(?:Kunci|Jawaban)|Berikut\s+(?:kunci\s+jawaban|pembahasan)|Untuk\s+memudahkan\s+pemeriksaan|Bagian\s+ini\s+sengaja|Kerjakan\s+seluruh|Catatan\s+(?:koreksi|penting)|(?:TWK|TIU|TKP)\s*[\(\d]|Verbal$|Numerik$|Figural|Pilihan\s+di\s+bawah|tetap\s+dapat\s+memperoleh|Tips(?:\s+TIU)?\s*:|Rumus(?:\s+penting|\s+skala|\s+peluang|\s+wajib)?\s*:|Materi\s+yang\s+harus|Bangun\s+datar\s+Rumus|Keterangan\s*:|Saran\s*:|Nomor\s+\d+\s*(?:dan\s+\d+)?\s*:)/i', $line)) {
                $currentNum        = null;
                $pendingNum        = null;
                $pendingRangeStart = null;
                continue;
            }

            // Format range rekap TKP: "Nomor 1–17" diikuti baris huruf "C A B D ..."
            if (preg_match('/^Nomor\s+(\d{1,3})\s*[-–]\s*(\d{1,3})$/i', $line, $mRangeHdr)) {
                $currentNum        = null;
                $pendingNum        = null;
                $pendingRangeStart = (int) $mRangeHdr[1];
                continue;
            }

            if ($pendingRangeStart !== null && preg_match('/^([A-E](?:\s+[A-E])+)$/', $line)) {
                $letters = preg_split('/\s+/', trim($line));
                foreach ($letters as $offset => $ltr) {
                    $setAnswer($pendingRangeStart + $offset, $ltr, '', false);
                }
                $pendingRangeStart = null;
                continue;
            }
            $pendingRangeStart = null;

            // Format range rekap TWK: "1–21 A, C, D, B, E, ..."
            if (preg_match('/^(\d{1,3})\s*[-–]\s*(\d{1,3})\s+([A-E](?:\s*,\s*[A-E])+)$/i', $line, $mCsvRange)) {
                $start   = (int) $mCsvRange[1];
                $letters = preg_split('/\s*,\s*/', strtoupper(trim($mCsvRange[3])));
                foreach ($letters as $offset => $ltr) {
                    $setAnswer($start + $offset, $ltr, '', false);
                }
                $currentNum = null;
                continue;
            }

            // Format pembahasan terpisah:
            // "1. ABSURD – Jawaban C (Tidak masuk akal)"
            // "1. Jawaban C – Pengacara : Klien"
            // "1. Jawaban B"
            if (preg_match('/^(\d{1,3})\.\s+(?:([^-\n]{1,65}?)\s*[-–]\s*)?Jawaban\s+([A-E])(?:\s*[-–(]\s*(.+?)\)?)?\s*$/i', $line, $mSep)) {
                $pendingNum = null;
                $num        = (int) $mSep[1];
                $key        = strtoupper($mSep[3]);
                $headWord   = trim((string) ($mSep[2] ?? ''));
                $tailNote   = trim((string) ($mSep[4] ?? ''));
                $leadExp    = '';

                if ($headWord !== '' && $tailNote !== '') {
                    $leadExp = "{$headWord}: {$tailNote}.";
                } elseif ($tailNote !== '') {
                    $leadExp = "{$tailNote}.";
                }

                $setAnswer($num, $key, $leadExp, true);
                $currentNum = $num;
                continue;
            }

            // Format multi-kolom / pipe dalam satu baris ("1 C 16 B", "1 C 13 A 25 B", "1 B | 2 C | 3 B")
            if (preg_match_all('/(?:^|[\s|])(\d{1,3})\s+([A-E])\*?(?=$|[\s|])/', $line, $mPairs, PREG_SET_ORDER) && count($mPairs) >= 2) {
                $pendingNum = null;
                $currentNum = null;
                foreach ($mPairs as $pair) {
                    $setAnswer((int) $pair[1], $pair[2], '', false);
                }
                continue;
            }

            // Format baris tunggal tabel pembahasan: "12 D Pelanggaran harus..." atau "3 D" atau "93 A*"
            if (preg_match('/^(\d{1,3})\s+([A-E])\*?(?:\s+(.*))?$/', $line, $mAns)) {
                $pendingNum = null;
                $num        = (int) $mAns[1];
                $exp        = trim((string) ($mAns[3] ?? ''));
                $setAnswer($num, $mAns[2], $exp, true);
                $currentNum = $num;
                continue;
            }

            // Antisipasi tabel PDF terpecah per kolom: baris angka saja ("1") diikuti baris kunci ("B ...")
            if (preg_match('/^(\d{1,3})$/', $line, $mOnlyNum)) {
                $pendingNum = (int) $mOnlyNum[1];
                continue;
            }

            if ($pendingNum !== null && preg_match('/^([A-E])\*?(?:\s+(.*))?$/', $line, $mOnlyKey)) {
                $num        = $pendingNum;
                $pendingNum = null;
                $exp        = trim((string) ($mOnlyKey[2] ?? ''));
                $setAnswer($num, $mOnlyKey[1], $exp, true);
                $currentNum = $num;
                continue;
            }
            $pendingNum = null;

            // Baris lanjutan pembahasan
            if ($currentNum !== null) {
                // Abaikan baris sub-revisi internal catatan editorial jika ada
                if (preg_match('/^Versi\s+revisi\s+soal/i', $line)) {
                    continue;
                }
                if ($currentTargetCat !== null && isset($byCat[$currentTargetCat][$currentNum])) {
                    $existingCat = $byCat[$currentTargetCat][$currentNum]['explanation'] ?? '';
                    $byCat[$currentTargetCat][$currentNum]['explanation'] = $existingCat === '' ? $line : ($existingCat . ' ' . $line);
                }
                if (isset($bySec[$currentTargetSec][$currentNum])) {
                    $existingSec = $bySec[$currentTargetSec][$currentNum]['explanation'] ?? '';
                    $bySec[$currentTargetSec][$currentNum]['explanation'] = $existingSec === '' ? $line : ($existingSec . ' ' . $line);
                }
                if (isset($flat[$currentNum])) {
                    $existingFlat = $flat[$currentNum]['explanation'] ?? '';
                    $flat[$currentNum]['explanation'] = $existingFlat === '' ? $line : ($existingFlat . ' ' . $line);
                }
            }
        }

        // Bersihkan notasi LaTeX pada seluruh pembahasan
        foreach ($byCat as &$catMap) {
            foreach ($catMap as &$ans) {
                $ans['explanation'] = $this->cleanMathText($ans['explanation']);
            }
            unset($ans);
        }
        unset($catMap);

        foreach ($bySec as &$secMap) {
            foreach ($secMap as &$ans) {
                $ans['explanation'] = $this->cleanMathText($ans['explanation']);
            }
            unset($ans);
        }
        unset($secMap);

        foreach ($flat as &$ans) {
            $ans['explanation'] = $this->cleanMathText($ans['explanation']);
        }
        unset($ans);

        return [
            'by_cat' => $byCat,
            'by_sec' => $bySec,
            'flat'   => $flat,
        ];
    }
}
