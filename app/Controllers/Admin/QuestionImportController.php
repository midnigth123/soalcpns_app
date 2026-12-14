<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\CategoryModel;
use App\Models\QuestionModel;
use App\Models\QuestionOptionModel;
use App\Models\TryoutPackageModel;
use App\Models\TryoutPackageQuestionModel;
use App\Services\PdfQuestionParserService;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\I18n\Time;
use Config\Database;
use Throwable;

class QuestionImportController extends BaseController
{
    public function index(): string
    {
        $categoryModel = new CategoryModel();

        return view('admin/questions/import', [
            'title'          => 'Import Bank Soal dari PDF',
            'categories'     => $categoryModel->getAllOrdered(),
            'hasPdfParser'   => class_exists(\Smalot\PdfParser\Parser::class),
        ]);
    }

    public function parse(): string|RedirectResponse
    {
        $rawDefaultCat    = strtoupper(trim((string) ($this->request->getPost('default_category') ?? 'AUTO')));
        $defaultSubCat    = trim((string) ($this->request->getPost('default_sub_category') ?? ''));
        $customTitle      = trim((string) ($this->request->getPost('package_title') ?? ''));

        $parserService = new PdfQuestionParserService();
        $rawText       = trim((string) ($this->request->getPost('raw_text') ?? ''));
        $pdfFile       = $this->request->getFile('pdf_file');
        $fileMeta      = ['category' => null, 'sub_category' => '', 'title' => ''];

        if ($pdfFile !== null && $pdfFile->isValid() && ! $pdfFile->hasMoved()) {
            $ext = strtolower($pdfFile->getClientExtension());
            if ($ext !== 'pdf') {
                return redirect()->back()->with('error', 'File harus berformat .pdf.');
            }

            if (! class_exists(\Smalot\PdfParser\Parser::class)) {
                return redirect()->back()->with(
                    'error',
                    'Library smalot/pdfparser belum terpasang. Jalankan: docker compose exec app composer install (atau tempel teks PDF pada tab Tempel Teks).'
                );
            }

            $fileMeta = $parserService->inferMetaFromFilename($pdfFile->getClientName());

            try {
                $rawText = $parserService->extractTextFromPdf($pdfFile->getTempName());
            } catch (Throwable $e) {
                return redirect()->back()->with('error', 'Gagal membaca PDF: ' . $e->getMessage());
            }
        }

        if (trim($rawText) === '') {
            return redirect()->back()->with('error', 'Unggah file PDF atau tempel teks soal terlebih dahulu.');
        }

        $defaultCategory = in_array($rawDefaultCat, ['TWK', 'TIU', 'TKP'], true)
            ? $rawDefaultCat
            : ($fileMeta['category'] ?? 'AUTO');

        if ($defaultSubCat === '' && $fileMeta['sub_category'] !== '') {
            $defaultSubCat = $fileMeta['sub_category'];
        }

        $parsed = $parserService->parseText($rawText, $defaultCategory, $defaultSubCat);
        if ($parsed['questions'] === []) {
            return redirect()->back()->with('error', 'Tidak ada soal bernomor (format 1. ... A. ... E. ...) yang berhasil dikenali dari PDF/teks.');
        }

        $resolvedTitle = $customTitle;
        if ($resolvedTitle === '') {
            $parsedTitle   = (string) ($parsed['meta']['title'] ?? '');
            $isGeneric     = $parsedTitle === '' || $parsedTitle === 'Try Out SKD CPNS (Import PDF)';
            $resolvedTitle = ($isGeneric && $fileMeta['title'] !== '') ? $fileMeta['title'] : $parsedTitle;
        }

        $targetPool = strtolower(trim((string) ($this->request->getPost('target_pool') ?? 'auto')));
        if (! in_array($targetPool, ['auto', 'tryout', 'practice'], true)) {
            $targetPool = 'auto';
        }

        $activeCategoryCount = 0;
        foreach (['TWK', 'TIU', 'TKP'] as $catKey) {
            if (($parsed['summary']['by_category'][$catKey] ?? 0) > 0) {
                $activeCategoryCount++;
            }
        }

        $defaultQuestionType = match ($targetPool) {
            'tryout'   => 'tryout',
            'practice' => 'practice',
            default    => ($activeCategoryCount >= 2 || preg_match('/\b(try\s*out|paket|simulasi\s+skd)\b/i', $resolvedTitle))
                ? 'tryout'
                : 'practice',
        };

        foreach ($parsed['questions'] as &$qItem) {
            $qItem['question_type'] = $defaultQuestionType;
        }
        unset($qItem);

        $importDir = WRITEPATH . 'uploads/imports';
        if (! is_dir($importDir)) {
            mkdir($importDir, 0775, true);
        }

        $token    = bin2hex(random_bytes(16));
        $jsonPath = $importDir . '/' . $token . '.json';
        file_put_contents($jsonPath, json_encode($parsed, JSON_UNESCAPED_UNICODE));

        return view('admin/questions/import_preview', [
            'title'               => 'Preview Hasil Import PDF',
            'token'               => $token,
            'parsed'              => $parsed,
            'defaultQuestionType' => $defaultQuestionType,
            'packageTitle'        => $resolvedTitle,
            'durationMins'        => (int) ($this->request->getPost('duration_minutes') ?: $parsed['meta']['duration_minutes']),
        ]);
    }

    public function commit(): RedirectResponse
    {
        $token = preg_replace('/[^a-f0-9]/', '', (string) $this->request->getPost('import_token'));
        $path  = WRITEPATH . 'uploads/imports/' . $token . '.json';

        if ($token === '' || ! is_file($path)) {
            return redirect()->to('/admin/questions/import')->with('error', 'Sesi preview import sudah kedaluwarsa. Silakan unggah ulang PDF.');
        }

        $payload = json_decode((string) file_get_contents($path), true);
        if (! is_array($payload) || empty($payload['questions'])) {
            return redirect()->to('/admin/questions/import')->with('error', 'Data soal preview tidak valid.');
        }

        $categoryModel = new CategoryModel();
        $catMap        = [];
        foreach ($categoryModel->findAll() as $cat) {
            $catMap[strtoupper((string) $cat['code'])] = (int) $cat['id'];
        }

        $selectedIndices     = array_map('intval', (array) $this->request->getPost('include'));
        $overrides           = (array) $this->request->getPost('items');
        $tkpOtherWeight      = max(0, min(4, (int) ($this->request->getPost('tkp_other_weight') ?? 3)));
        $defaultQuestionType = $this->request->getPost('default_question_type') === 'tryout' ? 'tryout' : 'practice';
        $packageMode         = (string) ($this->request->getPost('package_mode') ?? 'auto_split');
        $packageTitle        = trim((string) ($this->request->getPost('package_title') ?? 'Paket Import PDF'));
        $durationMinutes     = max(1, (int) ($this->request->getPost('duration_minutes') ?: 100));

        if ($selectedIndices === []) {
            return redirect()->to('/admin/questions/import')->with('error', 'Tidak ada soal yang dipilih untuk disimpan.');
        }

        $db            = Database::connect();
        $questionModel = new QuestionModel();
        $optionModel   = new QuestionOptionModel();
        $now           = Time::now('Asia/Jakarta')->toDateTimeString();

        $importedIds         = [];
        $tryoutIds           = [];
        $practiceIds         = [];
        $tryoutComposition   = ['TWK' => 0, 'TIU' => 0, 'TKP' => 0];
        $practiceComposition = ['TWK' => 0, 'TIU' => 0, 'TKP' => 0];
        $composition         = ['TWK' => 0, 'TIU' => 0, 'TKP' => 0];

        $db->transStart();

        foreach ($selectedIndices as $idx) {
            $item = $payload['questions'][$idx] ?? null;
            if ($item === null) {
                continue;
            }

            $ov           = $overrides[$idx] ?? [];
            $catCode      = strtoupper((string) ($ov['category_code'] ?? $item['category_code']));
            $categoryId   = $catMap[$catCode] ?? reset($catMap);
            $subCategory  = trim((string) ($ov['sub_category'] ?? $item['sub_category'] ?? ''));
            $scoringType  = $catCode === 'TKP' ? 'scale' : 'fixed';
            $correctOpt   = strtoupper((string) ($ov['correct_option'] ?? $item['correct_option']));
            $qText        = trim((string) ($ov['question_text'] ?? $item['question_text']));
            $explanation  = trim((string) ($ov['explanation'] ?? $item['explanation']));
            $rawQType     = strtolower(trim((string) ($ov['question_type'] ?? $item['question_type'] ?? $defaultQuestionType)));
            $questionType = in_array($rawQType, ['tryout', 'practice'], true) ? $rawQType : $defaultQuestionType;

            if ($packageMode === 'combined') {
                $questionType = 'tryout';
            }

            if ($qText === '') {
                continue;
            }

            $difficulty  = in_array($item['difficulty'] ?? 'medium', ['easy', 'medium', 'hard'], true) ? $item['difficulty'] : 'medium';

            $questionId = $questionModel->insert([
                'category_id'   => $categoryId,
                'question_type' => $questionType,
                'sub_category'  => $subCategory,
                'difficulty'    => $difficulty,
                'question_text' => $qText,
                'scoring_type'  => $scoringType,
                'correct_score' => 5,
                'wrong_score'   => $scoringType === 'scale' ? $tkpOtherWeight : 0,
                'explanation'   => $explanation,
                'is_active'     => 1,
            ], true);

            foreach (['A', 'B', 'C', 'D', 'E'] as $label) {
                $optText   = trim((string) ($item['options'][$label] ?? ''));
                $isCorrect = ($correctOpt === $label) ? 1 : 0;

                if ($scoringType === 'scale') {
                    $weight = $isCorrect === 1 ? 5 : $tkpOtherWeight;
                } else {
                    $weight = $isCorrect === 1 ? 5 : 0;
                }

                $optionModel->insert([
                    'question_id'  => $questionId,
                    'option_label' => $label,
                    'option_text'  => $optText !== '' ? $optText : "Opsi {$label}",
                    'score_weight' => $weight,
                    'is_correct'   => $isCorrect,
                ]);
            }

            $importedIds[] = (int) $questionId;
            if (isset($composition[$catCode])) {
                $composition[$catCode]++;
            }

            if ($questionType === 'tryout') {
                $tryoutIds[] = (int) $questionId;
                if (isset($tryoutComposition[$catCode])) {
                    $tryoutComposition[$catCode]++;
                }
            } else {
                $practiceIds[] = (int) $questionId;
                if (isset($practiceComposition[$catCode])) {
                    $practiceComposition[$catCode]++;
                }
            }
        }

        $createdPackages = [];
        $accessLevel     = $this->request->getPost('access_level') === 'free' ? 'free' : 'premium';
        $targetTryoutIds = $packageMode === 'combined' ? $importedIds : $tryoutIds;
        $targetTryoutComp = $packageMode === 'combined' ? $composition : $tryoutComposition;

        if (in_array($packageMode, ['auto_split', 'combined'], true) && ($targetTryoutIds !== [] || ($packageMode === 'auto_split' && $practiceIds !== []))) {
            helper('text');
            $packageModel         = new TryoutPackageModel();
            $packageQuestionModel = new TryoutPackageQuestionModel();

            // 1. Paket Try Out CAT SKD (/tryout)
            if ($targetTryoutIds !== []) {
                $pkgId = $packageModel->insert([
                    'title'             => $packageTitle,
                    'slug'              => url_title($packageTitle, '-', true) . '-' . time(),
                    'description'       => 'Paket Try Out SKD lengkap hasil import PDF (' . count($targetTryoutIds) . ' soal).',
                    'package_type'      => 'tryout_akbar',
                    'category_id'       => null,
                    'duration_minutes'  => $durationMinutes,
                    'total_questions'   => count($targetTryoutIds),
                    'composition_rules' => json_encode($targetTryoutComp),
                    'is_active'         => 1,
                    'is_featured'       => 1,
                    'access_level'      => $accessLevel,
                    'price'             => 49000,
                ], true);

                foreach ($targetTryoutIds as $orderIdx => $qId) {
                    $packageQuestionModel->insert([
                        'tryout_package_id' => $pkgId,
                        'question_id'       => $qId,
                        'question_order'    => $orderIdx + 1,
                        'created_at'        => $now,
                    ]);
                }
                $createdPackages[] = $packageTitle . ' (Try Out)';
            }

            // 2. Paket Latihan Sub-Materi (/latihan) - satu paket per PDF latihan yang diupload
            if ($packageMode === 'auto_split' && $practiceIds !== []) {
                $compCopy = $practiceComposition;
                arsort($compCopy);
                $dominantCatCode = (string) array_key_first($compCopy);
                $dominantCatId   = $catMap[$dominantCatCode] ?? null;

                $practiceTitle = $targetTryoutIds !== [] ? ($packageTitle . ' - Latihan') : $packageTitle;
                $pracPkgId     = $packageModel->insert([
                    'title'             => $practiceTitle,
                    'slug'              => url_title($practiceTitle, '-', true) . '-' . time() . '-latihan',
                    'description'       => 'Paket latihan khusus ' . $dominantCatCode . ' hasil import PDF (' . count($practiceIds) . ' soal).',
                    'package_type'      => 'latihan_kategori',
                    'category_id'       => $dominantCatId,
                    'duration_minutes'  => $durationMinutes,
                    'total_questions'   => count($practiceIds),
                    'composition_rules' => json_encode($practiceComposition),
                    'is_active'         => 1,
                    'is_featured'       => 0,
                    'access_level'      => $accessLevel,
                    'price'             => 25000,
                ], true);

                foreach ($practiceIds as $orderIdx => $qId) {
                    $packageQuestionModel->insert([
                        'tryout_package_id' => $pracPkgId,
                        'question_id'       => $qId,
                        'question_order'    => $orderIdx + 1,
                        'created_at'        => $now,
                    ]);
                }
                $createdPackages[] = $practiceTitle . ' (Latihan)';
            }
        }

        $db->transComplete();
        @unlink($path);

        if (! $db->transStatus()) {
            return redirect()->to('/admin/questions/import')->with('error', 'Gagal menyimpan soal hasil import ke database.');
        }

        $tryoutCount   = count($tryoutIds);
        $practiceCount = count($practiceIds);
        $msg = count($importedIds) . " soal berhasil diimpor: {$tryoutCount} soal Try Out & {$practiceCount} soal Latihan Sub-Materi";

        if ($createdPackages !== []) {
            $msg .= ' serta dibuatkan paket: ' . implode(', ', $createdPackages) . '.';
            return redirect()->to('/admin/packages')->with('success', $msg);
        }

        return redirect()->to('/admin/questions?question_type=practice')->with('success', $msg . '.');
    }
}
