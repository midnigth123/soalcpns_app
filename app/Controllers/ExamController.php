<?php

namespace App\Controllers;

use App\Models\ExamAnswerModel;
use App\Models\ExamAttemptModel;
use App\Models\QuestionBookmarkModel;
use App\Models\QuestionOptionModel;
use App\Models\TryoutPackageModel;
use App\Models\TryoutPackageQuestionModel;
use App\Models\UserModel;
use App\Services\AnalyticsService;
use App\Services\ExamScoringService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\I18n\Time;
use Throwable;

class ExamController extends BaseController
{
    private ExamScoringService $examService;

    public function __construct()
    {
        $this->examService = new ExamScoringService();
    }

    public function start(int $packageId): RedirectResponse
    {
        $userId = (int) session()->get('user_id');

        $throttler = \Config\Services::throttler();
        if ($throttler->check('exam_start_' . $userId, 15, MINUTE) === false) {
            return redirect()->back()->with('error', 'Terlalu banyak permintaan memulai ujian. Silakan tunggu beberapa detik.');
        }

        try {
            $attempt = $this->examService->startOrResumeAttempt($userId, $packageId);

            return redirect()->to('/exam/take/' . $attempt['id']);
        } catch (Throwable $e) {
            if (str_starts_with($e->getMessage(), 'PREMIUM_REQUIRED:')) {
                return redirect()->to('/upgrade')->with('info', 'Paket ini khusus akun Premium. Silakan aktifkan akses Premium terlebih dahulu.');
            }
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function take(int $attemptId): string|RedirectResponse
    {
        $userId       = (int) session()->get('user_id');
        $attemptModel = new ExamAttemptModel();
        $attempt      = $attemptModel->find($attemptId);

        if ($attempt === null || (int) $attempt['user_id'] !== $userId) {
            throw PageNotFoundException::forPageNotFound('Sesi ujian tidak ditemukan.');
        }

        if ($attempt['status'] !== 'in_progress') {
            return redirect()->to('/exam/' . $attemptId . '/result');
        }

        $remainingSeconds = $this->examService->getRemainingSeconds($attempt);
        if ($remainingSeconds <= 0) {
            $this->examService->finalizeAttempt($attemptId, 'expired');

            return redirect()->to('/exam/' . $attemptId . '/result')
                ->with('info', 'Waktu ujian telah habis. Jawaban Anda telah direkap secara otomatis.');
        }

        $packageModel         = new TryoutPackageModel();
        $packageQuestionModel = new TryoutPackageQuestionModel();
        $optionModel          = new QuestionOptionModel();
        $answerModel          = new ExamAnswerModel();

        $package   = $packageModel->find((int) $attempt['tryout_package_id']);
        if ($package !== null && ($package['access_level'] ?? 'free') === 'premium') {
            $userModel = new UserModel();
            if (! $userModel->hasPremiumAccess($userId)) {
                return redirect()->to('/upgrade')->with('info', 'Akses paket ini memerlukan status Premium aktif.');
            }
        }
        $questions = $packageQuestionModel->getQuestionsForAttemptTaking($attemptId, (int) $attempt['tryout_package_id']);
        $qIds      = array_map(static fn (array $q): int => (int) $q['id'], $questions);
        $options   = $optionModel->getOptionsForTaking($qIds);
        $answers   = $answerModel->getMapByAttempt($attemptId);

        foreach ($questions as &$q) {
            $qId             = (int) $q['id'];
            $q['options']    = $options[$qId] ?? [];
            $ans             = $answers[$qId] ?? null;
            $q['selected_option_id'] = $ans['selected_option_id'] ?? null;
            $q['is_doubtful']        = (int) ($ans['is_doubtful'] ?? 0) === 1;
        }
        unset($q);

        return view('exam/take', [
            'title'            => 'Simulasi CAT: ' . ($package['title'] ?? 'Try Out CPNS'),
            'attempt'          => $attempt,
            'package'          => $package,
            'questions'        => $questions,
            'remainingSeconds' => $remainingSeconds,
        ]);
    }

    public function saveAnswer(int $attemptId): ResponseInterface
    {
        $rules = [
            'question_id'        => 'required|is_natural_no_zero',
            'selected_option_id' => 'permit_empty|is_natural_no_zero',
            'is_doubtful'        => 'permit_empty|in_list[0,1]',
        ];

        if (! $this->validate($rules)) {
            return $this->response->setStatusCode(422)->setJSON([
                'status'    => 'error',
                'message'   => 'Data jawaban tidak valid.',
                'errors'    => $this->validator->getErrors(),
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $userId     = (int) session()->get('user_id');
        $questionId = (int) $this->request->getPost('question_id');
        $rawOpt     = $this->request->getPost('selected_option_id');
        $optionId   = ($rawOpt !== null && $rawOpt !== '') ? (int) $rawOpt : null;
        $isDoubtful = (int) $this->request->getPost('is_doubtful') === 1;

        try {
            $result = $this->examService->saveAnswer($attemptId, $userId, $questionId, $optionId, $isDoubtful);

            if ($result['expired']) {
                return $this->response->setJSON([
                    'status'            => 'expired',
                    'message'           => 'Waktu ujian telah habis. Jawaban otomatis disubmit.',
                    'remaining_seconds' => 0,
                    'redirect_url'      => site_url('exam/' . $attemptId . '/result'),
                    'csrf_hash'         => csrf_hash(),
                ]);
            }

            return $this->response->setJSON([
                'status'            => 'ok',
                'remaining_seconds' => $result['remaining_seconds'],
                'is_answered'       => $result['is_answered'],
                'is_doubtful'       => $result['is_doubtful'],
                'saved_at'          => Time::now('Asia/Jakarta')->format('H:i:s'),
                'csrf_hash'         => csrf_hash(),
            ]);
        } catch (Throwable $e) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'    => 'error',
                'message'   => $e->getMessage(),
                'csrf_hash' => csrf_hash(),
            ]);
        }
    }

    public function syncTime(int $attemptId): ResponseInterface
    {
        $userId       = (int) session()->get('user_id');
        $attemptModel = new ExamAttemptModel();
        $attempt      = $attemptModel->find($attemptId);

        if ($attempt === null || (int) $attempt['user_id'] !== $userId) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => 'Sesi ujian tidak ditemukan.',
            ]);
        }

        if ($attempt['status'] !== 'in_progress') {
            return $this->response->setJSON([
                'status'            => 'expired',
                'remaining_seconds' => 0,
                'redirect_url'      => site_url('exam/' . $attemptId . '/result'),
            ]);
        }

        $remaining = $this->examService->getRemainingSeconds($attempt);
        if ($remaining <= 0) {
            $this->examService->finalizeAttempt($attemptId, 'expired');

            return $this->response->setJSON([
                'status'            => 'expired',
                'remaining_seconds' => 0,
                'redirect_url'      => site_url('exam/' . $attemptId . '/result'),
            ]);
        }

        return $this->response->setJSON([
            'status'            => 'ok',
            'remaining_seconds' => $remaining,
        ]);
    }

    public function submit(int $attemptId): ResponseInterface|RedirectResponse
    {
        $userId       = (int) session()->get('user_id');
        $attemptModel = new ExamAttemptModel();
        $attempt      = $attemptModel->find($attemptId);

        if ($attempt === null || (int) $attempt['user_id'] !== $userId) {
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(404)->setJSON([
                    'status'    => 'error',
                    'message'   => 'Sesi ujian tidak ditemukan.',
                    'csrf_hash' => csrf_hash(),
                ]);
            }
            throw PageNotFoundException::forPageNotFound('Sesi ujian tidak ditemukan.');
        }

        $isServerExpired = $this->examService->getRemainingSeconds($attempt) <= 0;
        $reason          = ($isServerExpired || $this->request->getPost('reason') === 'expired') ? 'expired' : 'completed';
        $this->examService->finalizeAttempt($attemptId, $reason);

        $redirectUrl = site_url('exam/' . $attemptId . '/result');

        if ($this->request->isAJAX()) {
            return $this->response->setJSON([
                'status'       => 'ok',
                'redirect_url' => $redirectUrl,
                'csrf_hash'    => csrf_hash(),
            ]);
        }

        return redirect()->to($redirectUrl)->with('success', 'Ujian selesai. Berikut hasil dan pembahasan Anda.');
    }

    public function result(int $attemptId): string|RedirectResponse
    {
        $userId       = (int) session()->get('user_id');
        $userRole     = (string) session()->get('user_role');
        $attemptModel = new ExamAttemptModel();
        $attempt      = $attemptModel->find($attemptId);

        if ($attempt === null || ((int) $attempt['user_id'] !== $userId && $userRole !== 'admin')) {
            throw PageNotFoundException::forPageNotFound('Hasil ujian tidak ditemukan.');
        }

        if ($attempt['status'] === 'in_progress') {
            if ($this->examService->getRemainingSeconds($attempt) > 0) {
                return redirect()->to('/exam/take/' . $attemptId);
            }
            $attempt = $this->examService->finalizeAttempt($attemptId, 'expired');
        }

        $packageModel         = new TryoutPackageModel();
        $packageQuestionModel = new TryoutPackageQuestionModel();
        $optionModel          = new QuestionOptionModel();
        $answerModel          = new ExamAnswerModel();

        $package   = $packageModel->find((int) $attempt['tryout_package_id']);
        if ($package !== null && ($package['access_level'] ?? 'free') === 'premium') {
            $userModel = new UserModel();
            if (! $userModel->hasPremiumAccess($userId)) {
                return redirect()->to('/upgrade')->with('info', 'Akses paket ini memerlukan status Premium aktif.');
            }
        }
        $questions = $packageQuestionModel->getQuestionsForAttempt($attemptId, (int) $attempt['tryout_package_id']);
        $qIds      = array_map(static fn (array $q): int => (int) $q['id'], $questions);
        $options   = $optionModel->getGroupedByQuestionIds($qIds);
        $answers   = $answerModel->getMapByAttempt($attemptId);

        foreach ($questions as &$q) {
            $qId              = (int) $q['id'];
            $q['options']     = $options[$qId] ?? [];
            $q['user_answer'] = $answers[$qId] ?? null;
        }
        unset($q);

        $passingSnapshot   = json_decode((string) ($attempt['passing_snapshot'] ?? ''), true);
        $bookmarkModel     = new QuestionBookmarkModel();
        $bookmarkedMap     = $bookmarkModel->getBookmarkedMapForUser($userId);
        $bookmarkedNotes   = $bookmarkModel->getBookmarkedNotesMapForUser($userId);
        $timeAnalysis      = (new AnalyticsService())->getAttemptTimeAnalysis($attemptId);

        return view('exam/result', [
            'title'           => 'Hasil & Pembahasan - ' . ($package['title'] ?? 'Try Out CPNS'),
            'attempt'         => $attempt,
            'package'         => $package,
            'questions'       => $questions,
            'passingSnapshot' => is_array($passingSnapshot) ? $passingSnapshot : [],
            'bookmarkedMap'   => $bookmarkedMap,
            'bookmarkedNotes' => $bookmarkedNotes,
            'timeAnalysis'    => $timeAnalysis,
        ]);
    }
}
