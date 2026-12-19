<?php

namespace App\Controllers;

use App\Models\CategoryModel;
use App\Models\ExamAttemptModel;
use App\Models\PracticeLogModel;
use App\Models\QuestionBookmarkModel;
use App\Models\QuestionModel;
use App\Models\QuestionOptionModel;
use App\Models\TryoutPackageModel;
use App\Models\UserModel;
use App\Services\AnalyticsService;
use App\Services\ExamScoringService;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\I18n\Time;

class PracticeController extends BaseController
{
    public function index(): string
    {
        $userId        = (int) session()->get('user_id');
        $categoryModel = new CategoryModel();
        $packageModel  = new TryoutPackageModel();
        $attemptModel  = new ExamAttemptModel();
        $questionModel = new QuestionModel();
        $userModel     = new UserModel();

        $categories   = $categoryModel->getAllOrdered();
        $packages     = $packageModel->getActivePackages('latihan_kategori');
        $allHistory   = $attemptModel->getHistoryByUser($userId);
        $hasPremium   = $userModel->hasPremiumAccess($userId);

        $history             = [];
        $inProgressByPackage = [];
        foreach ($allHistory as $attempt) {
            if (($attempt['package_type'] ?? '') === 'latihan_kategori') {
                $history[] = $attempt;
                if ($attempt['status'] === 'in_progress') {
                    $inProgressByPackage[(int) $attempt['tryout_package_id']] = $attempt;
                }
            }
        }

        $analyticsSvc  = new AnalyticsService();
        $bookmarkModel = new QuestionBookmarkModel();
        $onlyCatId     = null;
        if (! $hasPremium) {
            $tiuCat    = $categoryModel->where('code', 'TIU')->first();
            $onlyCatId = $tiuCat !== null ? (int) $tiuCat['id'] : 0;
        }

        return view('practice/index', [
            'title'               => 'Latihan Soal Per Sub-Materi',
            'categories'          => $categories,
            'packages'            => $packages,
            'history'             => $history,
            'inProgressByPackage' => $inProgressByPackage,
            'subCategories'       => $questionModel->getSubCategoriesByCategory(),
            'hasPremium'          => $hasPremium,
            'wrongCount'          => $analyticsSvc->getWrongQuestionCount($userId, $onlyCatId),
            'bookmarkCount'       => $bookmarkModel->getBookmarkedCountForUser($userId, $onlyCatId),
        ]);
    }

    public function session(): string|RedirectResponse
    {
        $userId      = (int) session()->get('user_id');
        $categoryId  = (int) ($this->request->getGet('category_id') ?? 0);
        $subCategory = trim((string) ($this->request->getGet('sub_category') ?? ''));
        $limit       = max(1, min(30, (int) ($this->request->getGet('limit') ?? 10)));

        $questionModel = new QuestionModel();
        $optionModel   = new QuestionOptionModel();
        $categoryModel = new CategoryModel();
        $userModel     = new UserModel();

        $hasPremium = $userModel->hasPremiumAccess($userId);
        $tiuCat     = $categoryModel->where('code', 'TIU')->first();
        $tiuCatId   = $tiuCat !== null ? (int) $tiuCat['id'] : 0;

        // Akun gratis hanya dapat mengakses latihan kategori TIU ringan (maks 5 soal per sesi)
        if (! $hasPremium) {
            if ($categoryId !== 0 && $categoryId !== $tiuCatId) {
                return redirect()->to('/upgrade')->with('info', 'Latihan kategori TWK & TKP khusus akun Premium. Akun gratis tersedia untuk latihan khusus TIU.');
            }
            $categoryId = $tiuCatId;
            $limit      = min($limit, 5);
        }

        $questions = $questionModel->getForPractice(
            $categoryId > 0 ? $categoryId : null,
            $subCategory !== '' ? $subCategory : null,
            $limit
        );

        $qIds    = array_map(static fn (array $q): int => (int) $q['id'], $questions);
        $options = $optionModel->getGroupedByQuestionIds($qIds);

        foreach ($questions as &$q) {
            $q['options'] = $options[(int) $q['id']] ?? [];
        }
        unset($q);

        $bookmarkModel = new QuestionBookmarkModel();

        return view('practice/session', [
            'title'           => 'Mode Latihan Interaktif',
            'questions'       => $questions,
            'categories'      => $categoryModel->getAllOrdered(),
            'subCategory'     => $subCategory,
            'categoryId'      => $categoryId,
            'hasPremium'      => $hasPremium,
            'reviewMode'      => null,
            'bookmarkedMap'   => $bookmarkModel->getBookmarkedMapForUser($userId),
            'bookmarkedNotes' => $bookmarkModel->getBookmarkedNotesMapForUser($userId),
        ]);
    }

    public function review(): string|RedirectResponse
    {
        $userId = (int) session()->get('user_id');
        $mode   = strtolower(trim((string) ($this->request->getGet('mode') ?? 'wrong')));
        if (! in_array($mode, ['wrong', 'bookmark', 'history'], true)) {
            $mode = 'wrong';
        }

        $categoryModel = new CategoryModel();
        $questionModel = new QuestionModel();
        $optionModel   = new QuestionOptionModel();
        $bookmarkModel = new QuestionBookmarkModel();
        $userModel     = new UserModel();

        $hasPremium     = $userModel->hasPremiumAccess($userId);
        $onlyCategoryId = null;
        if (! $hasPremium) {
            $tiuCat         = $categoryModel->where('code', 'TIU')->first();
            $onlyCategoryId = $tiuCat !== null ? (int) $tiuCat['id'] : 0;
        }

        if ($mode === 'bookmark') {
            $questions = $bookmarkModel->getBookmarkedQuestionsForUser($userId, $onlyCategoryId, 20);
        } elseif ($mode === 'history') {
            $questions = $questionModel->getCompletedExamHistoryForReview($userId, $onlyCategoryId, 20);
        } else {
            $questions = $questionModel->getWrongQuestionsForUser($userId, $onlyCategoryId, 20);
        }

        $qIds    = array_map(static fn (array $q): int => (int) $q['id'], $questions);
        $options = $optionModel->getGroupedByQuestionIds($qIds);

        foreach ($questions as &$q) {
            $q['options'] = $options[(int) $q['id']] ?? [];
        }
        unset($q);

        $titleMap = [
            'bookmark' => 'Soal Tersimpan & Catatan Pribadi',
            'history'  => 'Histori Pembahasan Lintas Try Out',
            'wrong'    => 'Bank Kesalahan (Ulangi Soal Salah)',
        ];

        return view('practice/session', [
            'title'           => $titleMap[$mode],
            'questions'       => $questions,
            'categories'      => $categoryModel->getAllOrdered(),
            'subCategory'     => '',
            'categoryId'      => 0,
            'hasPremium'      => $hasPremium,
            'reviewMode'      => $mode,
            'bookmarkedMap'   => $bookmarkModel->getBookmarkedMapForUser($userId),
            'bookmarkedNotes' => $bookmarkModel->getBookmarkedNotesMapForUser($userId),
        ]);
    }

    public function toggleBookmark(int $questionId): ResponseInterface
    {
        $userId    = (int) session()->get('user_id');
        $throttler = \Config\Services::throttler();
        if ($throttler->check('bookmark_' . $userId, 60, MINUTE) === false) {
            return $this->response->setStatusCode(429)->setJSON([
                'status'    => 'error',
                'message'   => 'Terlalu banyak permintaan bookmark. Silakan tunggu beberapa detik.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $questionModel = new QuestionModel();
        $categoryModel = new CategoryModel();
        $userModel     = new UserModel();
        $bookmarkModel = new QuestionBookmarkModel();

        $question = $questionModel->find($questionId);
        if ($question === null || (int) ($question['is_active'] ?? 0) !== 1) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'    => 'error',
                'message'   => 'Soal tidak ditemukan.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        // Pastikan soal tryout tidak bisa di-bookmark sebelum peserta menyelesaikan tryout berisi soal tersebut
        $isTryoutQuestion = ($question['question_type'] ?? '') !== 'practice';
        if ($isTryoutQuestion && ! $questionModel->hasUserFinishedAttemptWithQuestion($userId, $questionId)) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'    => 'error',
                'message'   => 'Anda hanya dapat menandai soal try out setelah menyelesaikan simulasi.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        if (! $userModel->hasPremiumAccess($userId)) {
            $cat = $categoryModel->find((int) $question['category_id']);
            if ($cat === null || strtoupper((string) $cat['code']) !== 'TIU') {
                return $this->response->setStatusCode(403)->setJSON([
                    'status'    => 'error',
                    'message'   => 'Bookmark soal kategori TWK & TKP khusus akun Premium.',
                    'csrf_hash' => csrf_hash(),
                ]);
            }
        }

        $bookmarked = $bookmarkModel->toggleBookmark($userId, $questionId);
        AnalyticsService::invalidateUserCache($userId);

        return $this->response->setJSON([
            'status'     => 'ok',
            'bookmarked' => $bookmarked,
            'message'    => $bookmarked ? 'Soal disimpan ke Bookmark.' : 'Soal dihapus dari Bookmark.',
            'csrf_hash'  => csrf_hash(),
        ]);
    }

    public function saveBookmarkNote(int $questionId): ResponseInterface
    {
        $userId    = (int) session()->get('user_id');
        $throttler = \Config\Services::throttler();
        if ($throttler->check('bookmark_' . $userId, 60, MINUTE) === false) {
            return $this->response->setStatusCode(429)->setJSON([
                'status'    => 'error',
                'message'   => 'Terlalu banyak permintaan. Silakan tunggu sebentar.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $questionModel = new QuestionModel();
        $categoryModel = new CategoryModel();
        $userModel     = new UserModel();
        $bookmarkModel = new QuestionBookmarkModel();

        $question = $questionModel->find($questionId);
        if ($question === null || (int) ($question['is_active'] ?? 0) !== 1) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'    => 'error',
                'message'   => 'Soal tidak ditemukan.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $isTryoutQuestion = ($question['question_type'] ?? '') !== 'practice';
        if ($isTryoutQuestion && ! $questionModel->hasUserFinishedAttemptWithQuestion($userId, $questionId)) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'    => 'error',
                'message'   => 'Anda hanya dapat mencatat soal try out setelah menyelesaikan simulasi.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        if (! $userModel->hasPremiumAccess($userId)) {
            $cat = $categoryModel->find((int) $question['category_id']);
            if ($cat === null || strtoupper((string) $cat['code']) !== 'TIU') {
                return $this->response->setStatusCode(403)->setJSON([
                    'status'    => 'error',
                    'message'   => 'Catatan bookmark kategori TWK & TKP khusus akun Premium.',
                    'csrf_hash' => csrf_hash(),
                ]);
            }
        }

        $note = trim((string) ($this->request->getPost('note') ?? ''));
        $bookmarkModel->saveNote($userId, $questionId, $note);
        AnalyticsService::invalidateUserCache($userId);

        return $this->response->setJSON([
            'status'    => 'ok',
            'note'      => $note !== '' ? mb_substr($note, 0, 255) : '',
            'message'   => 'Catatan soal tersimpan.',
            'csrf_hash' => csrf_hash(),
        ]);
    }

    public function checkAnswer(): ResponseInterface
    {
        $rules = [
            'question_id'        => 'required|is_natural_no_zero',
            'selected_option_id' => 'required|is_natural_no_zero',
        ];

        if (! $this->validate($rules)) {
            return $this->response->setStatusCode(422)->setJSON([
                'status'    => 'error',
                'message'   => 'Pilih salah satu opsi jawaban terlebih dahulu.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $userId     = (int) session()->get('user_id');
        $questionId = (int) $this->request->getPost('question_id');
        $optionId   = (int) $this->request->getPost('selected_option_id');

        $questionModel = new QuestionModel();
        $optionModel   = new QuestionOptionModel();
        $categoryModel = new CategoryModel();
        $userModel     = new UserModel();
        $logModel      = new PracticeLogModel();
        $scoringSvc    = new ExamScoringService();

        $question = $questionModel->find($questionId);
        $option   = $optionModel->where('id', $optionId)->where('question_id', $questionId)->first();

        if ($question === null || $option === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'    => 'error',
                'message'   => 'Soal atau opsi tidak ditemukan.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        if ((int) ($question['is_active'] ?? 0) !== 1) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'    => 'error',
                'message'   => 'Soal tidak tersedia.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $isPracticeQuestion = ($question['question_type'] ?? '') === 'practice';
        if (! $isPracticeQuestion && ! $questionModel->hasUserFinishedAttemptWithQuestion($userId, $questionId)) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'    => 'error',
                'message'   => 'Soal ini hanya tersedia pada simulasi ujian CAT dan tidak dapat diperiksa melalui endpoint latihan.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        if (! $userModel->hasPremiumAccess($userId)) {
            $cat = $categoryModel->find((int) $question['category_id']);
            if ($cat === null || strtoupper((string) $cat['code']) !== 'TIU') {
                return $this->response->setStatusCode(403)->setJSON([
                    'status'    => 'error',
                    'message'   => 'Soal kategori ini khusus akun Premium.',
                    'csrf_hash' => csrf_hash(),
                ]);
            }
        }

        $scoreEarned = $scoringSvc->computeQuestionScore($question, $option);
        $isCorrect   = (int) $option['is_correct'] === 1;

        $logModel->insert([
            'user_id'            => $userId,
            'question_id'        => $questionId,
            'selected_option_id' => $optionId,
            'is_correct'         => $isCorrect ? 1 : 0,
            'score_earned'       => $scoreEarned,
            'created_at'         => Time::now('Asia/Jakarta')->toDateTimeString(),
        ]);

        AnalyticsService::invalidateUserCache($userId);

        $allOptions = $optionModel->getByQuestionId($questionId);
        $bestOption = null;
        foreach ($allOptions as $opt) {
            if ((int) $opt['is_correct'] === 1) {
                $bestOption = $opt;
                break;
            }
        }

        return $this->response->setJSON([
            'status'         => 'ok',
            'is_correct'     => $isCorrect,
            'score_earned'   => $scoreEarned,
            'scoring_type'   => $question['scoring_type'],
            'correct_label'  => $bestOption['option_label'] ?? '-',
            'explanation'    => $question['explanation'] ?? 'Belum ada pembahasan untuk soal ini.',
            'option_weights' => array_map(static fn (array $o): array => [
                'id'           => (int) $o['id'],
                'label'        => $o['option_label'],
                'score_weight' => (int) $o['score_weight'],
                'is_correct'   => (int) $o['is_correct'] === 1,
            ], $allOptions),
            'csrf_hash'      => csrf_hash(),
        ]);
    }
}
