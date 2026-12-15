<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\CategoryModel;
use App\Models\QuestionModel;
use App\Models\QuestionOptionModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use Config\Database;

class QuestionController extends BaseController
{
    public function index(): string
    {
        $categoryId   = (int) ($this->request->getGet('category_id') ?? 0);
        $difficulty   = trim((string) ($this->request->getGet('difficulty') ?? ''));
        $questionType = trim((string) ($this->request->getGet('question_type') ?? ''));
        $search       = trim((string) ($this->request->getGet('q') ?? ''));

        $questionModel = new QuestionModel();
        $categoryModel = new CategoryModel();

        $questions = $questionModel->getPaginatedWithCategory(
            $categoryId ?: null,
            $difficulty ?: null,
            $questionType ?: null,
            $search !== '' ? $search : null,
            50
        );

        return view('admin/questions/index', [
            'title'                => 'Bank Soal CPNS',
            'questions'            => $questions,
            'pager'                => $questionModel->pager,
            'categories'           => $categoryModel->getAllOrdered(),
            'selectedCategoryId'   => $categoryId,
            'selectedDifficulty'   => $difficulty,
            'selectedQuestionType' => $questionType,
            'search'               => $search,
        ]);
    }

    public function create(): string
    {
        $categoryModel = new CategoryModel();

        return view('admin/questions/form', [
            'title'      => 'Tambah Soal Baru',
            'categories' => $categoryModel->getAllOrdered(),
            'question'   => null,
            'options'    => [],
            'action'     => site_url('admin/questions/store'),
        ]);
    }

    public function store(): RedirectResponse
    {
        $rules = [
            'category_id'   => 'required|is_natural_no_zero|is_not_unique[categories.id]',
            'sub_category'  => 'permit_empty|max_length[100]',
            'difficulty'    => 'required|in_list[easy,medium,hard]',
            'question_text' => 'required|min_length[5]',
            'scoring_type'  => 'required|in_list[fixed,scale]',
            'correct_score' => 'required|integer',
            'wrong_score'   => 'required|integer',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $optionTexts  = (array) $this->request->getPost('option_text');
        $scoringType  = (string) $this->request->getPost('scoring_type');
        $correctLabel = strtoupper(trim((string) ($this->request->getPost('correct_option') ?? '')));
        $weights      = (array) $this->request->getPost('option_weight');

        if (($optErr = $this->validateQuestionOptions($optionTexts, $scoringType, $correctLabel, $weights)) !== null) {
            return redirect()->back()->withInput()->with('error', $optErr);
        }

        $db            = Database::connect();
        $questionModel = new QuestionModel();
        $optionModel   = new QuestionOptionModel();

        $correctScore = (int) $this->request->getPost('correct_score');
        $wrongScore   = (int) $this->request->getPost('wrong_score');
        $questionType = $this->request->getPost('question_type') === 'tryout' ? 'tryout' : 'practice';
        $subCategory  = mb_substr(trim((string) ($this->request->getPost('sub_category') ?? '')), 0, 100);

        $db->transStart();

        $questionId = $questionModel->insert([
            'category_id'   => (int) $this->request->getPost('category_id'),
            'question_type' => $questionType,
            'sub_category'  => $subCategory,
            'difficulty'    => (string) $this->request->getPost('difficulty'),
            'question_text' => trim((string) $this->request->getPost('question_text')),
            'scoring_type'  => $scoringType,
            'correct_score' => $correctScore,
            'wrong_score'   => $wrongScore,
            'explanation'   => trim((string) $this->request->getPost('explanation')),
            'is_active'     => $this->request->getPost('is_active') ? 1 : 0,
        ], true);

        if (! $questionId) {
            $db->transRollback();
            return redirect()->back()->withInput()->with('error', 'Gagal menyimpan data soal ke database.');
        }

        $optionRows = [];
        foreach (['A', 'B', 'C', 'D', 'E'] as $label) {
            if ($scoringType === 'scale') {
                $weight    = max(0, min(5, (int) ($weights[$label] ?? 1)));
                $isCorrect = $weight === 5 ? 1 : 0;
            } else {
                $isCorrect = ($correctLabel === $label) ? 1 : 0;
                $weight    = $isCorrect === 1 ? $correctScore : $wrongScore;
            }

            $optionRows[] = [
                'question_id'  => $questionId,
                'option_label' => $label,
                'option_text'  => trim((string) $optionTexts[$label]),
                'score_weight' => $weight,
                'is_correct'   => $isCorrect,
            ];
        }

        $optionModel->insertBatch($optionRows);

        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->back()->withInput()->with('error', 'Gagal menyimpan soal ke database.');
        }

        return redirect()->to('/admin/questions')->with('success', 'Soal beserta opsi jawaban berhasil disimpan.');
    }

    public function edit(int $id): string
    {
        $questionModel = new QuestionModel();
        $optionModel   = new QuestionOptionModel();
        $categoryModel = new CategoryModel();

        $question = $questionModel->find($id);
        if ($question === null) {
            throw PageNotFoundException::forPageNotFound('Soal tidak ditemukan.');
        }

        $optionsRaw = $optionModel->getByQuestionId($id);
        $options    = [];
        foreach ($optionsRaw as $opt) {
            $options[$opt['option_label']] = $opt;
        }

        return view('admin/questions/form', [
            'title'      => 'Edit Soal #' . $id,
            'categories' => $categoryModel->getAllOrdered(),
            'question'   => $question,
            'options'    => $options,
            'action'     => site_url('admin/questions/' . $id . '/update'),
        ]);
    }

    public function update(int $id): RedirectResponse
    {
        $questionModel = new QuestionModel();
        $optionModel   = new QuestionOptionModel();
        $question      = $questionModel->find($id);

        if ($question === null) {
            throw PageNotFoundException::forPageNotFound('Soal tidak ditemukan.');
        }

        $rules = [
            'category_id'   => 'required|is_natural_no_zero|is_not_unique[categories.id]',
            'sub_category'  => 'permit_empty|max_length[100]',
            'difficulty'    => 'required|in_list[easy,medium,hard]',
            'question_text' => 'required|min_length[5]',
            'scoring_type'  => 'required|in_list[fixed,scale]',
            'correct_score' => 'required|integer',
            'wrong_score'   => 'required|integer',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $optionTexts  = (array) $this->request->getPost('option_text');
        $scoringType  = (string) $this->request->getPost('scoring_type');
        $correctLabel = strtoupper(trim((string) ($this->request->getPost('correct_option') ?? '')));
        $weights      = (array) $this->request->getPost('option_weight');

        if (($optErr = $this->validateQuestionOptions($optionTexts, $scoringType, $correctLabel, $weights)) !== null) {
            return redirect()->back()->withInput()->with('error', $optErr);
        }

        $correctScore = (int) $this->request->getPost('correct_score');
        $wrongScore   = (int) $this->request->getPost('wrong_score');
        $questionType = $this->request->getPost('question_type') === 'tryout' ? 'tryout' : 'practice';
        $subCategory  = mb_substr(trim((string) ($this->request->getPost('sub_category') ?? '')), 0, 100);

        $db = Database::connect();
        $db->transStart();

        $questionModel->update($id, [
            'category_id'   => (int) $this->request->getPost('category_id'),
            'question_type' => $questionType,
            'sub_category'  => $subCategory,
            'difficulty'    => (string) $this->request->getPost('difficulty'),
            'question_text' => trim((string) $this->request->getPost('question_text')),
            'scoring_type'  => $scoringType,
            'correct_score' => $correctScore,
            'wrong_score'   => $wrongScore,
            'explanation'   => trim((string) $this->request->getPost('explanation')),
            'is_active'     => $this->request->getPost('is_active') ? 1 : 0,
        ]);

        foreach (['A', 'B', 'C', 'D', 'E'] as $label) {
            if ($scoringType === 'scale') {
                $weight    = max(0, min(5, (int) ($weights[$label] ?? 1)));
                $isCorrect = $weight === 5 ? 1 : 0;
            } else {
                $isCorrect = ($correctLabel === $label) ? 1 : 0;
                $weight    = $isCorrect === 1 ? $correctScore : $wrongScore;
            }

            $existingOpt = $optionModel
                ->where('question_id', $id)
                ->where('option_label', $label)
                ->first();

            $optData = [
                'option_text'  => trim((string) $optionTexts[$label]),
                'score_weight' => $weight,
                'is_correct'   => $isCorrect,
            ];

            if ($existingOpt !== null) {
                $optionModel->update((int) $existingOpt['id'], $optData);
            } else {
                $optData['question_id']  = $id;
                $optData['option_label'] = $label;
                $optionModel->insert($optData);
            }
        }

        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->back()->withInput()->with('error', 'Gagal memperbarui soal di database.');
        }

        $this->syncAffectedPackageTotals($db, $id);

        return redirect()->to('/admin/questions')->with('success', 'Soal berhasil diperbarui.');
    }

    /**
     * Validasi opsi jawaban dan kunci/bobot soal agar tidak tersimpan tanpa kunci aktif.
     */
    private function validateQuestionOptions(array $optionTexts, string $scoringType, string $correctLabel, array $weights): ?string
    {
        foreach (['A', 'B', 'C', 'D', 'E'] as $label) {
            if (trim((string) ($optionTexts[$label] ?? '')) === '') {
                return "Opsi {$label} wajib diisi.";
            }
        }

        if ($scoringType === 'fixed') {
            if (! in_array($correctLabel, ['A', 'B', 'C', 'D', 'E'], true)) {
                return 'Pilih salah satu kunci jawaban (A–E) untuk tipe skoring Fixed.';
            }

            return null;
        }

        $hasWeightFive = false;
        foreach (['A', 'B', 'C', 'D', 'E'] as $label) {
            $w = (int) ($weights[$label] ?? -1);
            if ($w < 0 || $w > 5) {
                return "Bobot TKP untuk opsi {$label} harus antara 0 hingga 5.";
            }
            if ($w === 5) {
                $hasWeightFive = true;
            }
        }

        if (! $hasWeightFive) {
            return 'Minimal satu opsi TKP harus memiliki bobot tertinggi 5.';
        }

        return null;
    }

    public function delete(int $id): RedirectResponse
    {
        $questionModel = new QuestionModel();
        $db            = Database::connect();

        $affectedPkgRows = $db->table('tryout_package_questions')
            ->select('tryout_package_id')
            ->where('question_id', $id)
            ->get()
            ->getResultArray();
        $affectedPkgIds = array_values(array_unique(array_map(
            static fn (array $r): int => (int) $r['tryout_package_id'],
            $affectedPkgRows
        )));

        try {
            $questionModel->delete($id);
            $this->recountPackages($db, $affectedPkgIds);
            return redirect()->to('/admin/questions')->with('success', 'Soal berhasil dihapus.');
        } catch (\Throwable $e) {
            // Jika soal sudah pernah dipakai pada exam_answers, nonaktifkan agar riwayat peserta tetap utuh
            $questionModel->update($id, ['is_active' => 0]);
            $this->recountPackages($db, $affectedPkgIds);
            return redirect()->to('/admin/questions')->with('info', 'Soal sudah tercatat pada riwayat ujian peserta, sehingga statusnya dinonaktifkan.');
        }
    }

    private function syncAffectedPackageTotals(\CodeIgniter\Database\BaseConnection $db, int $questionId): void
    {
        $rows = $db->table('tryout_package_questions')
            ->select('tryout_package_id')
            ->where('question_id', $questionId)
            ->get()
            ->getResultArray();

        $pkgIds = array_values(array_unique(array_map(
            static fn (array $r): int => (int) $r['tryout_package_id'],
            $rows
        )));

        $this->recountPackages($db, $pkgIds);
    }

    /**
     * Sinkronkan kolom total_questions pada paket try out saat soal dihapus atau dinonaktifkan.
     *
     * @param list<int> $packageIds
     */
    private function recountPackages(\CodeIgniter\Database\BaseConnection $db, array $packageIds): void
    {
        foreach ($packageIds as $pkgId) {
            if ($pkgId <= 0) {
                continue;
            }
            $activeCount = $db->table('tryout_package_questions')
                ->join('questions', 'questions.id = tryout_package_questions.question_id')
                ->where('tryout_package_questions.tryout_package_id', $pkgId)
                ->where('questions.is_active', 1)
                ->countAllResults();

            $db->table('tryout_packages')
                ->where('id', $pkgId)
                ->update(['total_questions' => $activeCount]);
        }
    }

    public function clearAll(): RedirectResponse
    {
        $db = Database::connect();

        if ($db->tableExists('exam_attempts')) {
            $activeAttempts = $db->table('exam_attempts')->where('status', 'in_progress')->countAllResults();
            if ($activeAttempts > 0) {
                return redirect()->to('/admin/questions')->with(
                    'error',
                    "Tidak dapat membersihkan bank soal karena masih ada {$activeAttempts} sesi ujian peserta yang sedang berlangsung."
                );
            }
        }

        $db->transStart();

        foreach (['exam_answers', 'exam_attempts', 'practice_logs', 'tryout_package_questions', 'tryout_packages', 'question_options', 'questions'] as $table) {
            if ($db->tableExists($table)) {
                $db->table($table)->where('1 = 1', null, false)->delete();
            }
        }

        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->to('/admin/questions')->with('error', 'Gagal membersihkan bank soal secara transaksional.');
        }

        return redirect()->to('/admin/questions/import')->with('success', 'Seluruh bank soal dan paket try out berhasil dibersihkan. Silakan import bank soal Anda.');
    }
}
