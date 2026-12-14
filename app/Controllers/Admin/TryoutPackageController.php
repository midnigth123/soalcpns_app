<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\CategoryModel;
use App\Models\QuestionModel;
use App\Models\TryoutPackageModel;
use App\Models\TryoutPackageQuestionModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\I18n\Time;
use Config\Database;

class TryoutPackageController extends BaseController
{
    public function index(): string
    {
        $packageModel  = new TryoutPackageModel();
        $categoryModel = new CategoryModel();

        $packages = $packageModel
            ->select('tryout_packages.*, categories.code AS category_code')
            ->join('categories', 'categories.id = tryout_packages.category_id', 'left')
            ->orderBy('tryout_packages.id', 'DESC')
            ->findAll();

        return view('admin/packages/index', [
            'title'      => 'Kelola Paket Try Out & Passing Grade',
            'packages'   => $packages,
            'categories' => $categoryModel->getAllOrdered(),
        ]);
    }

    public function create(): string
    {
        $categoryModel = new CategoryModel();

        return view('admin/packages/create', [
            'title'      => 'Buat Paket Try Out Baru',
            'categories' => $categoryModel->getAllOrdered(),
        ]);
    }

    public function store(): RedirectResponse
    {
        $rules = [
            'title'            => 'required|min_length[3]|max_length[180]',
            'package_type'     => 'required|in_list[tryout_akbar,latihan_kategori]',
            'duration_minutes' => 'required|is_natural_no_zero',
            'category_id'      => 'permit_empty|is_natural_no_zero',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        helper('text');
        $packageModel = new TryoutPackageModel();
        $title        = trim((string) $this->request->getPost('title'));
        $slug         = url_title($title, '-', true) . '-' . time();
        $packageType  = (string) $this->request->getPost('package_type');
        $categoryId   = $packageType === 'latihan_kategori'
            ? ((int) $this->request->getPost('category_id') ?: null)
            : null;

        $packageId = $packageModel->insert([
            'title'            => $title,
            'slug'             => $slug,
            'description'      => trim((string) $this->request->getPost('description')),
            'package_type'     => $packageType,
            'category_id'      => $categoryId,
            'duration_minutes' => (int) $this->request->getPost('duration_minutes'),
            'total_questions'  => 0,
            'is_active'        => $this->request->getPost('is_active') ? 1 : 0,
            'access_level'     => $this->request->getPost('access_level') === 'free' ? 'free' : 'premium',
            'price'            => max(0, (int) ($this->request->getPost('price') ?? 49000)),
        ], true);

        return redirect()->to('/admin/packages/' . $packageId . '/questions')
            ->with('success', 'Paket berhasil dibuat. Silakan pilih soal untuk paket ini.');
    }

    public function manageQuestions(int $packageId): string
    {
        $packageModel         = new TryoutPackageModel();
        $questionModel        = new QuestionModel();
        $packageQuestionModel = new TryoutPackageQuestionModel();

        $package = $packageModel->find($packageId);
        if ($package === null) {
            throw PageNotFoundException::forPageNotFound('Paket try out tidak ditemukan.');
        }

        $allQuestions = $questionModel->getWithCategory(
            $package['package_type'] === 'latihan_kategori' ? (int) $package['category_id'] : null
        );

        $assignedRows = $packageQuestionModel
            ->where('tryout_package_id', $packageId)
            ->orderBy('question_order', 'ASC')
            ->findAll();

        $assignedIds = array_map(static fn (array $r): int => (int) $r['question_id'], $assignedRows);

        return view('admin/packages/questions', [
            'title'        => 'Atur Soal Paket: ' . $package['title'],
            'package'      => $package,
            'allQuestions' => $allQuestions,
            'assignedIds'  => $assignedIds,
        ]);
    }

    public function syncQuestions(int $packageId): RedirectResponse
    {
        $packageModel         = new TryoutPackageModel();
        $packageQuestionModel = new TryoutPackageQuestionModel();
        $questionModel        = new QuestionModel();

        $package = $packageModel->find($packageId);
        if ($package === null) {
            throw PageNotFoundException::forPageNotFound('Paket try out tidak ditemukan.');
        }

        $selectedIds = array_values(array_unique(array_map('intval', (array) $this->request->getPost('question_ids'))));
        $selectedIds = array_filter($selectedIds, static fn (int $id): bool => $id > 0);

        $db  = Database::connect();
        $now = Time::now('Asia/Jakarta')->toDateTimeString();

        $db->transStart();

        $packageQuestionModel->where('tryout_package_id', $packageId)->delete();

        $composition = ['TWK' => 0, 'TIU' => 0, 'TKP' => 0];
        if ($selectedIds !== []) {
            $questions = $questionModel
                ->select('questions.id, categories.code AS category_code')
                ->join('categories', 'categories.id = questions.category_id')
                ->whereIn('questions.id', $selectedIds)
                ->findAll();

            $order = 1;
            foreach ($questions as $q) {
                $packageQuestionModel->insert([
                    'tryout_package_id' => $packageId,
                    'question_id'       => (int) $q['id'],
                    'question_order'    => $order++,
                    'created_at'        => $now,
                ]);
                $code = strtoupper((string) $q['category_code']);
                if (isset($composition[$code])) {
                    $composition[$code]++;
                }
            }
        }

        $packageModel->update($packageId, [
            'total_questions'   => count($selectedIds),
            'composition_rules' => json_encode($composition),
        ]);

        $db->transComplete();

        return redirect()->to('/admin/packages')->with('success', 'Komposisi soal paket berhasil diperbarui.');
    }

    public function updatePassingGrades(): RedirectResponse
    {
        $grades        = (array) $this->request->getPost('passing_grade');
        $categoryModel = new CategoryModel();

        foreach ($grades as $catId => $value) {
            $categoryModel->update((int) $catId, [
                'passing_grade' => max(0, (int) $value),
            ]);
        }

        cache()->delete('categories_ordered');

        return redirect()->to('/admin/packages')->with('success', 'Ambang batas (passing grade) berhasil diperbarui.');
    }

    public function update(int $packageId): RedirectResponse
    {
        $packageModel = new TryoutPackageModel();
        $package      = $packageModel->find($packageId);

        if ($package === null) {
            return redirect()->to('/admin/packages')->with('error', 'Paket tidak ditemukan.');
        }

        $durationMinutes = (int) $this->request->getPost('duration_minutes');
        if ($durationMinutes < 1 || $durationMinutes > 600) {
            return redirect()->to('/admin/packages')->with('error', 'Durasi harus antara 1 sampai 600 menit.');
        }

        $updateData = [
            'duration_minutes' => $durationMinutes,
        ];

        $title = trim((string) ($this->request->getPost('title') ?? ''));
        if ($title !== '') {
            if (mb_strlen($title) < 3 || mb_strlen($title) > 180) {
                return redirect()->to('/admin/packages')->with('error', 'Judul paket harus 3–180 karakter.');
            }
            $updateData['title']       = $title;
            $updateData['description'] = trim((string) ($this->request->getPost('description') ?? ''));

            $pkgType = (string) ($this->request->getPost('package_type') ?? $package['package_type']);
            if (in_array($pkgType, ['tryout_akbar', 'latihan_kategori'], true)) {
                $updateData['package_type'] = $pkgType;
                $updateData['category_id']  = $pkgType === 'latihan_kategori'
                    ? ((int) $this->request->getPost('category_id') ?: null)
                    : null;
            }

            $access = (string) ($this->request->getPost('access_level') ?? $package['access_level']);
            if (in_array($access, ['free', 'premium'], true)) {
                $updateData['access_level'] = $access;
            }

            $updateData['is_active'] = $this->request->getPost('is_active') ? 1 : 0;
        }

        $packageModel->update($packageId, $updateData);

        return redirect()->to('/admin/packages')
            ->with('success', 'Pengaturan paket "' . ($updateData['title'] ?? $package['title']) . "\" ({$durationMinutes} menit) berhasil diperbarui.");
    }

    public function toggleAccess(int $packageId): RedirectResponse
    {
        $packageModel = new TryoutPackageModel();
        $package      = $packageModel->find($packageId);

        if ($package === null) {
            return redirect()->back()->with('error', 'Paket tidak ditemukan.');
        }

        $newLevel = ($package['access_level'] ?? 'free') === 'premium' ? 'free' : 'premium';
        $packageModel->update($packageId, ['access_level' => $newLevel]);

        return redirect()->to('/admin/packages')->with('success', "Paket \"{$package['title']}\" diubah menjadi " . strtoupper($newLevel) . '.');
    }
}
