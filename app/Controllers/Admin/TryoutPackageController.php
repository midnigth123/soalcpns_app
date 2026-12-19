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
            'duration_minutes' => 'required|is_natural_no_zero|less_than_equal_to[600]',
            'category_id'      => 'permit_empty|is_natural_no_zero|is_not_unique[categories.id]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $packageType = (string) $this->request->getPost('package_type');
        $rawCatId    = (int) ($this->request->getPost('category_id') ?? 0);
        if ($packageType === 'latihan_kategori' && $rawCatId <= 0) {
            return redirect()->back()->withInput()->with('error', 'Kategori wajib dipilih untuk paket mode Latihan Sub-Materi.');
        }

        helper('text');
        $packageModel = new TryoutPackageModel();
        $title        = mb_substr(trim((string) $this->request->getPost('title')), 0, 180);
        $slugBase     = mb_substr(url_title($title, '-', true), 0, 160);
        $slug         = ($slugBase !== '' ? $slugBase : 'paket') . '-' . time() . '-' . bin2hex(random_bytes(3));
        $categoryId   = $packageType === 'latihan_kategori' ? $rawCatId : null;

        $startsAt = $this->parseScheduleDatetime($this->request->getPost('starts_at'));
        $endsAt   = $this->parseScheduleDatetime($this->request->getPost('ends_at'));
        if ($startsAt !== null && $endsAt !== null && strtotime($endsAt) <= strtotime($startsAt)) {
            return redirect()->back()->withInput()->with('error', 'Waktu selesai jadwal event harus lebih akhir dari waktu mulai.');
        }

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
            'starts_at'        => $startsAt,
            'ends_at'          => $endsAt,
        ], true);

        if (! $packageId) {
            return redirect()->back()->withInput()->with('error', 'Gagal membuat paket try out.');
        }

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
            $package['package_type'] === 'latihan_kategori' ? (int) $package['category_id'] : null,
            null,
            0,
            null,
            true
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

        $packedRaw = $this->request->getPost('packed_question_ids');
        $rawIds    = is_string($packedRaw) && $packedRaw !== ''
            ? json_decode($packedRaw, true)
            : $this->request->getPost('question_ids');

        $selectedIds = array_values(array_unique(array_map('intval', is_array($rawIds) ? $rawIds : [])));
        $selectedIds = array_filter($selectedIds, static fn (int $id): bool => $id > 0);

        $db  = Database::connect();
        $now = Time::now('Asia/Jakarta')->toDateTimeString();

        $db->transStart();

        $packageQuestionModel->where('tryout_package_id', $packageId)->delete();

        $composition   = ['TWK' => 0, 'TIU' => 0, 'TKP' => 0];
        $insertedCount = 0;
        if ($selectedIds !== []) {
            $qBuilder = $questionModel
                ->select('questions.id, categories.code AS category_code')
                ->join('categories', 'categories.id = questions.category_id')
                ->where('questions.is_active', 1)
                ->whereIn('questions.id', $selectedIds);

            if (($package['package_type'] ?? '') === 'latihan_kategori' && (int) ($package['category_id'] ?? 0) > 0) {
                $qBuilder->where('questions.category_id', (int) $package['category_id']);
            }

            $questions = $qBuilder->orderBy('questions.id', 'ASC')->findAll();

            $order           = 1;
            $pkgQuestionRows = [];
            foreach ($questions as $q) {
                $pkgQuestionRows[] = [
                    'tryout_package_id' => $packageId,
                    'question_id'       => (int) $q['id'],
                    'question_order'    => $order++,
                    'created_at'        => $now,
                ];
                $insertedCount++;
                $code = strtoupper((string) $q['category_code']);
                if (isset($composition[$code])) {
                    $composition[$code]++;
                }
            }

            if ($pkgQuestionRows !== []) {
                $batchOk = $packageQuestionModel->insertBatch($pkgQuestionRows, null, 200);
                if ($batchOk === false) {
                    $db->transRollback();
                    return redirect()->to('/admin/packages')->with('error', 'Gagal menyisipkan daftar soal paket ke database.');
                }
            }
        }

        $packageModel->update($packageId, [
            'total_questions'   => $insertedCount,
            'composition_rules' => json_encode($composition),
        ]);

        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->to('/admin/packages')->with('error', 'Gagal memperbarui komposisi soal paket.');
        }

        return redirect()->to('/admin/packages')->with('success', 'Komposisi soal paket berhasil diperbarui (' . $insertedCount . ' soal aktif).');
    }

    public function updatePassingGrades(): RedirectResponse
    {
        $grades = $this->request->getPost('passing_grade');
        if (! is_array($grades) || $grades === []) {
            return redirect()->back()->with('error', 'Data ambang batas tidak valid.');
        }

        $categoryModel = new CategoryModel();
        $validCatIds   = [];
        foreach ($categoryModel->findAll() as $cat) {
            $validCatIds[(int) $cat['id']] = true;
        }

        $updates = [];
        foreach ($grades as $catId => $value) {
            $id = (int) $catId;
            if ($id <= 0 || ! isset($validCatIds[$id])) {
                continue;
            }
            if (! is_scalar($value) || preg_match('/^\d+$/', trim((string) $value)) !== 1) {
                return redirect()->back()->withInput()->with('error', 'Nilai ambang batas harus berupa bilangan bulat non-negatif.');
            }
            $intVal = (int) trim((string) $value);
            if ($intVal < 0 || $intVal > 550) {
                return redirect()->back()->withInput()->with('error', 'Nilai ambang batas harus berada di rentang 0 hingga 550.');
            }
            $updates[$id] = $intVal;
        }

        if ($updates === []) {
            return redirect()->back()->with('error', 'Tidak ada kategori valid yang diperbarui.');
        }

        $db = Database::connect();
        $db->transStart();
        foreach ($updates as $id => $intVal) {
            $categoryModel->update($id, ['passing_grade' => $intVal]);
        }
        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->back()->with('error', 'Gagal menyimpan pembaruan ambang batas.');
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

        $postData = (array) $this->request->getPost();
        if (array_key_exists('title', $postData)) {
            $title = is_string($postData['title']) ? trim($postData['title']) : '';
            if (mb_strlen($title) < 3 || mb_strlen($title) > 180) {
                return redirect()->to('/admin/packages')->with('error', 'Judul paket harus 3–180 karakter.');
            }
            $updateData['title']       = $title;
            $updateData['description'] = is_string($postData['description'] ?? null) ? trim($postData['description']) : '';

            $pkgType = is_string($postData['package_type'] ?? null) ? $postData['package_type'] : $package['package_type'];
            if (in_array($pkgType, ['tryout_akbar', 'latihan_kategori'], true)) {
                $updateData['package_type'] = $pkgType;
                if ($pkgType === 'latihan_kategori') {
                    $catId = (int) ($postData['category_id'] ?? 0);
                    if ($catId <= 0 || (new CategoryModel())->find($catId) === null) {
                        return redirect()->to('/admin/packages')->with('error', 'Pilih kategori valid untuk mode Latihan Sub-Materi.');
                    }
                    $updateData['category_id'] = $catId;
                } else {
                    $updateData['category_id'] = null;
                }
            }

            $access = is_string($postData['access_level'] ?? null) ? $postData['access_level'] : $package['access_level'];
            if (in_array($access, ['free', 'premium'], true)) {
                $updateData['access_level'] = $access;
            }

            $updateData['is_active'] = ! empty($postData['is_active']) ? 1 : 0;

            if (array_key_exists('starts_at', $postData) || array_key_exists('ends_at', $postData)) {
                $startsAt = $this->parseScheduleDatetime($postData['starts_at'] ?? null);
                $endsAt   = $this->parseScheduleDatetime($postData['ends_at'] ?? null);
                if ($startsAt !== null && $endsAt !== null && strtotime($endsAt) <= strtotime($startsAt)) {
                    return redirect()->to('/admin/packages')->with('error', 'Waktu selesai jadwal event harus lebih akhir dari waktu mulai.');
                }
                $updateData['starts_at'] = $startsAt;
                $updateData['ends_at']   = $endsAt;
            }
        }

        $db = Database::connect();
        $db->transStart();

        $updated = $packageModel->update($packageId, $updateData);
        if (! $updated) {
            $db->transRollback();
            return redirect()->to('/admin/packages')->with('error', 'Gagal memperbarui pengaturan paket.');
        }

        // Jika mode berubah ke latihan_kategori (atau category_id berubah), bersihkan soal lintas kategori
        $effectiveType  = (string) ($updateData['package_type'] ?? $package['package_type']);
        $effectiveCatId = (int) ($updateData['category_id'] ?? $package['category_id'] ?? 0);
        if ($effectiveType === 'latihan_kategori' && $effectiveCatId > 0) {
            $packageQuestionModel = new TryoutPackageQuestionModel();
            $attached             = $packageQuestionModel
                ->select('tryout_package_questions.id, tryout_package_questions.question_id, questions.category_id, questions.is_active, categories.code AS category_code')
                ->join('questions', 'questions.id = tryout_package_questions.question_id')
                ->join('categories', 'categories.id = questions.category_id')
                ->where('tryout_package_questions.tryout_package_id', $packageId)
                ->orderBy('tryout_package_questions.question_order', 'ASC')
                ->findAll();

            $removeIds   = [];
            $keptActive  = 0;
            $composition = ['TWK' => 0, 'TIU' => 0, 'TKP' => 0];
            foreach ($attached as $row) {
                if ((int) $row['category_id'] !== $effectiveCatId) {
                    $removeIds[] = (int) $row['id'];
                    continue;
                }
                if ((int) $row['is_active'] === 1) {
                    $keptActive++;
                    $code = strtoupper((string) $row['category_code']);
                    if (isset($composition[$code])) {
                        $composition[$code]++;
                    }
                }
            }

            if ($removeIds !== []) {
                $packageQuestionModel->whereIn('id', $removeIds)->delete();
                $packageModel->update($packageId, [
                    'total_questions'   => $keptActive,
                    'composition_rules' => json_encode($composition),
                ]);
            }
        }

        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->to('/admin/packages')->with('error', 'Gagal menyinkronkan perubahan pengaturan paket.');
        }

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

    private function parseScheduleDatetime(mixed $raw): ?string
    {
        $val = is_scalar($raw) ? trim((string) $raw) : '';
        if ($val === '') {
            return null;
        }

        try {
            return Time::parse(str_replace('T', ' ', $val), 'Asia/Jakarta')->toDateTimeString();
        } catch (\Throwable $e) {
            return null;
        }
    }
}
