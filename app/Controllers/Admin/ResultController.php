<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\ExamAnswerModel;
use App\Models\ExamAttemptModel;
use App\Models\QuestionOptionModel;
use App\Models\TryoutPackageModel;
use App\Models\TryoutPackageQuestionModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\ResponseInterface;

class ResultController extends BaseController
{
    public function index(): string
    {
        $attemptModel = new ExamAttemptModel();
        $search       = trim((string) ($this->request->getGet('q') ?? ''));
        $attempts     = $attemptModel->getPaginatedWithUserAndPackage($search !== '' ? $search : null, 50);

        return view('admin/results/index', [
            'title'    => 'Rekap Hasil Try Out Peserta',
            'attempts' => $attempts,
            'pager'    => $attemptModel->pager,
            'search'   => $search,
        ]);
    }

    public function detail(int $attemptId): ResponseInterface
    {
        $attemptModel = new ExamAttemptModel();
        $attempt      = $attemptModel->find($attemptId);

        if ($attempt === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => 'Data hasil try out tidak ditemukan.',
            ]);
        }

        $userModel            = new UserModel();
        $packageModel         = new TryoutPackageModel();
        $packageQuestionModel = new TryoutPackageQuestionModel();
        $optionModel          = new QuestionOptionModel();
        $answerModel          = new ExamAnswerModel();

        $user      = $userModel->find((int) $attempt['user_id']);
        $package   = $packageModel->find((int) $attempt['tryout_package_id']);
        $questions = $packageQuestionModel->getQuestionsForAttempt($attemptId, (int) $attempt['tryout_package_id']);
        $qIds      = array_map(static fn (array $q): int => (int) $q['id'], $questions);
        $options   = $optionModel->getGroupedByQuestionIds($qIds);
        $answers   = $answerModel->getMapByAttempt($attemptId);

        $items = [];
        foreach ($questions as $idx => $q) {
            $qId     = (int) $q['id'];
            $ans     = $answers[$qId] ?? null;
            $selId   = (int) ($ans['selected_option_id'] ?? 0);
            $qOpts   = $options[$qId] ?? [];
            $selText = '-';
            $bestText = '-';

            foreach ($qOpts as $opt) {
                if ((int) $opt['id'] === $selId) {
                    $selText = $opt['option_label'] . '. ' . $opt['option_text'];
                }
                if ((int) $opt['is_correct'] === 1) {
                    $bestText = $opt['option_label'] . '. ' . $opt['option_text'];
                }
            }

            $items[] = [
                'number'         => $idx + 1,
                'category_code'  => $q['category_code'],
                'question_text'  => $q['question_text'],
                'selected_text'  => $selText,
                'best_text'      => $bestText,
                'score_earned'   => (int) ($ans['score_earned'] ?? 0),
                'max_score'      => ($q['scoring_type'] ?? 'fixed') === 'scale' ? 5 : (int) ($q['correct_score'] ?? 5),
                'explanation'    => $q['explanation'] ?? '',
            ];
        }

        $passingSnapshot = json_decode((string) ($attempt['passing_snapshot'] ?? ''), true);

        return $this->response->setJSON([
            'status'           => 'ok',
            'user_name'        => $user['name'] ?? '-',
            'user_email'       => $user['email'] ?? '-',
            'package_title'    => $package['title'] ?? '-',
            'attempt_status'   => $attempt['status'],
            'started_at'       => $attempt['started_at'],
            'submitted_at'     => $attempt['submitted_at'],
            'twk_score'        => (int) $attempt['twk_score'],
            'tiu_score'        => (int) $attempt['tiu_score'],
            'tkp_score'        => (int) $attempt['tkp_score'],
            'total_score'      => (int) $attempt['total_score'],
            'is_passed'        => (int) $attempt['is_passed'] === 1,
            'passing_snapshot' => is_array($passingSnapshot) ? $passingSnapshot : [],
            'items'            => $items,
        ]);
    }
}
