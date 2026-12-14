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

        $questionModel = new QuestionModel();
        $categoryModel = new CategoryModel();

        return view('admin/questions/index', [
            'title'                => 'Bank Soal CPNS',
            'questions'            => $questionModel->getWithCategory($categoryId ?: null, $difficulty ?: null, 200, $questionType ?: null),
            'categories'           => $categoryModel->getAllOrdered(),
            'selectedCategoryId'   => $categoryId,
            'selectedDifficulty'   => $difficulty,
            'selectedQuestionType' => $questionType,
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
            'category_id'   => 'required|is_natural_no_zero',
            'difficulty'    => 'required|in_list[easy,medium,hard]',
            'question_text' => 'required|min_length[5]',
            'scoring_type'  => 'required|in_list[fixed,scale]',
            'correct_score' => 'required|integer',
            'wrong_score'   => 'required|integer',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $optionTexts = (array) $this->request->getPost('option_text');
        foreach (['A', 'B', 'C', 'D', 'E'] as $label) {
            if (trim((string) ($optionTexts[$label] ?? '')) === '') {
                return redirect()->back()->withInput()->with('error', "Opsi {$label} wajib diisi.");
            }
        }

        $db            = Database::connect();
        $questionModel = new QuestionModel();
        $optionModel   = new QuestionOptionModel();

        $scoringType  = (string) $this->request->getPost('scoring_type');
        $correctScore = (int) $this->request->getPost('correct_score');
        $wrongScore   = (int) $this->request->getPost('wrong_score');
        $correctLabel = (string) $this->request->getPost('correct_option');
        $weights      = (array) $this->request->getPost('option_weight');
        $questionType = $this->request->getPost('question_type') === 'tryout' ? 'tryout' : 'practice';

        $db->transStart();

        $questionId = $questionModel->insert([
            'category_id'   => (int) $this->request->getPost('category_id'),
            'question_type' => $questionType,
            'sub_category'  => trim((string) $this->request->getPost('sub_category')),
            'difficulty'    => (string) $this->request->getPost('difficulty'),
            'question_text' => trim((string) $this->request->getPost('question_text')),
            'scoring_type'  => $scoringType,
            'correct_score' => $correctScore,
            'wrong_score'   => $wrongScore,
            'explanation'   => trim((string) $this->request->getPost('explanation')),
            'is_active'     => $this->request->getPost('is_active') ? 1 : 0,
        ], true);

        foreach (['A', 'B', 'C', 'D', 'E'] as $label) {
            if ($scoringType === 'scale') {
                $weight    = (int) ($weights[$label] ?? 1);
                $isCorrect = $weight === 5 ? 1 : 0;
            } else {
                $isCorrect = ($correctLabel === $label) ? 1 : 0;
                $weight    = $isCorrect === 1 ? $correctScore : $wrongScore;
            }

            $optionModel->insert([
                'question_id'  => $questionId,
                'option_label' => $label,
                'option_text'  => trim((string) $optionTexts[$label]),
                'score_weight' => $weight,
                'is_correct'   => $isCorrect,
            ]);
        }

        $db->transComplete();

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
            'category_id'   => 'required|is_natural_no_zero',
            'difficulty'    => 'required|in_list[easy,medium,hard]',
            'question_text' => 'required|min_length[5]',
            'scoring_type'  => 'required|in_list[fixed,scale]',
            'correct_score' => 'required|integer',
            'wrong_score'   => 'required|integer',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $optionTexts = (array) $this->request->getPost('option_text');
        foreach (['A', 'B', 'C', 'D', 'E'] as $label) {
            if (trim((string) ($optionTexts[$label] ?? '')) === '') {
                return redirect()->back()->withInput()->with('error', "Opsi {$label} wajib diisi.");
            }
        }

        $scoringType  = (string) $this->request->getPost('scoring_type');
        $correctScore = (int) $this->request->getPost('correct_score');
        $wrongScore   = (int) $this->request->getPost('wrong_score');
        $correctLabel = (string) $this->request->getPost('correct_option');
        $weights      = (array) $this->request->getPost('option_weight');
        $questionType = $this->request->getPost('question_type') === 'tryout' ? 'tryout' : 'practice';

        $db = Database::connect();
        $db->transStart();

        $questionModel->update($id, [
            'category_id'   => (int) $this->request->getPost('category_id'),
            'question_type' => $questionType,
            'sub_category'  => trim((string) $this->request->getPost('sub_category')),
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
                $weight    = (int) ($weights[$label] ?? 1);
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

        return redirect()->to('/admin/questions')->with('success', 'Soal berhasil diperbarui.');
    }

    public function delete(int $id): RedirectResponse
    {
        $questionModel = new QuestionModel();

        try {
            $questionModel->delete($id);
            return redirect()->to('/admin/questions')->with('success', 'Soal berhasil dihapus.');
        } catch (\Throwable $e) {
            // Jika soal sudah pernah dipakai pada exam_answers, nonaktifkan agar riwayat peserta tetap utuh
            $questionModel->update($id, ['is_active' => 0]);
            return redirect()->to('/admin/questions')->with('info', 'Soal sudah tercatat pada riwayat ujian peserta, sehingga statusnya dinonaktifkan.');
        }
    }

    public function clearAll(): RedirectResponse
    {
        $db = Database::connect();

        $db->query('SET FOREIGN_KEY_CHECKS = 0');
        foreach (['exam_answers', 'exam_attempts', 'practice_logs', 'tryout_package_questions', 'tryout_packages', 'question_options', 'questions'] as $table) {
            if ($db->tableExists($table)) {
                $db->table($table)->truncate();
            }
        }
        $db->query('SET FOREIGN_KEY_CHECKS = 1');

        return redirect()->to('/admin/questions/import')->with('success', 'Seluruh bank soal dan paket try out berhasil dibersihkan. Silakan import bank soal Anda.');
    }
}
