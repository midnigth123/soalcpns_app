<?php

namespace App\Services;

use App\Models\CategoryModel;
use App\Models\ExamAnswerModel;
use App\Models\ExamAttemptModel;
use App\Models\QuestionModel;
use App\Models\QuestionOptionModel;
use App\Models\TryoutPackageModel;
use App\Models\TryoutPackageQuestionModel;
use App\Models\UserModel;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\I18n\Time;
use Config\Database;
use RuntimeException;

class ExamScoringService
{
    private BaseConnection $db;
    private ExamAttemptModel $attemptModel;
    private ExamAnswerModel $answerModel;
    private TryoutPackageModel $packageModel;
    private TryoutPackageQuestionModel $packageQuestionModel;
    private QuestionModel $questionModel;
    private QuestionOptionModel $optionModel;
    private CategoryModel $categoryModel;

    public function __construct()
    {
        $this->db                   = Database::connect();
        $this->attemptModel         = new ExamAttemptModel();
        $this->answerModel          = new ExamAnswerModel();
        $this->packageModel         = new TryoutPackageModel();
        $this->packageQuestionModel = new TryoutPackageQuestionModel();
        $this->questionModel        = new QuestionModel();
        $this->optionModel          = new QuestionOptionModel();
        $this->categoryModel        = new CategoryModel();
    }

    /**
     * Memulai sesi try out baru atau melanjutkan sesi in_progress yang belum habis waktunya.
     */
    public function startOrResumeAttempt(int $userId, int $packageId): array
    {
        $package = $this->packageModel->where('is_active', 1)->find($packageId);
        if ($package === null) {
            throw new RuntimeException('Paket try out tidak ditemukan atau tidak aktif.');
        }

        if (($package['access_level'] ?? 'free') === 'premium') {
            $userModel = new UserModel();
            if (! $userModel->hasPremiumAccess($userId)) {
                throw new RuntimeException('PREMIUM_REQUIRED: Paket ini khusus akun Premium. Silakan upgrade untuk membuka seluruh Try Out SKD.');
            }
        }

        $questions = $this->packageQuestionModel->getPackageQuestions($packageId);
        if ($questions === []) {
            throw new RuntimeException('Paket try out belum memiliki soal aktif.');
        }

        $this->db->transStart();

        // Kunci baris user agar request start ganda tidak membuat sesi in_progress kembar
        if ($this->db->DBDriver === 'MySQLi') {
            $this->db->query(
                'SELECT id FROM ' . $this->db->prefixTable('users') . ' WHERE id = ? FOR UPDATE',
                [$userId]
            );
        }

        $activeAttempt = $this->attemptModel->getActiveAttempt($userId, $packageId);
        if ($activeAttempt !== null) {
            if ($this->getRemainingSeconds($activeAttempt) > 0) {
                $this->db->transComplete();
                return $activeAttempt;
            }
            // Jika sudah melewati batas waktu server, tutup sesi lama terlebih dahulu
            $this->finalizeAttempt((int) $activeAttempt['id'], 'expired');
        }

        // Validasi jadwal event (upcoming / ended) hanya saat membuat sesi baru
        $schedule = $this->packageModel->getScheduleState($package);
        if ($schedule['status'] === 'upcoming') {
            $this->db->transComplete();
            throw new RuntimeException('Paket Try Out terjadwal ini dibuka pada ' . Time::parse((string) $schedule['starts_at'], 'Asia/Jakarta')->format('d M Y H:i') . ' WIB.');
        }
        if ($schedule['status'] === 'ended') {
            $this->db->transComplete();
            throw new RuntimeException('Jadwal pengerjaan paket Try Out event ini telah berakhir.');
        }

        $now    = Time::now('Asia/Jakarta');
        $endsAt = $now->addMinutes((int) $package['duration_minutes']);

        $attemptId = $this->attemptModel->insert([
            'user_id'           => $userId,
            'tryout_package_id' => $packageId,
            'started_at'        => $now->toDateTimeString(),
            'ends_at'           => $endsAt->toDateTimeString(),
            'status'            => 'in_progress',
        ], true);

        $initialAnswerRows = [];
        foreach ($questions as $q) {
            $initialAnswerRows[] = [
                'exam_attempt_id'    => $attemptId,
                'question_id'        => (int) $q['id'],
                'selected_option_id' => null,
                'is_doubtful'        => 0,
                'score_earned'       => 0,
                'answered_at'        => null,
            ];
        }

        if ($initialAnswerRows !== []) {
            $this->answerModel->insertBatch($initialAnswerRows, null, 200);
        }

        $this->db->transComplete();

        if (! $this->db->transStatus() || ! $attemptId) {
            throw new RuntimeException('Gagal membuat sesi ujian baru.');
        }

        return $this->attemptModel->find($attemptId);
    }

    /**
     * Kunci baris exam_attempts pada transaksi aktif untuk mencegah race condition.
     */
    private function lockAttemptRow(int $attemptId): ?array
    {
        if ($this->db->DBDriver === 'MySQLi') {
            $row = $this->db->query(
                'SELECT * FROM ' . $this->db->prefixTable('exam_attempts') . ' WHERE id = ? FOR UPDATE',
                [$attemptId]
            )->getRowArray();

            return is_array($row) ? $row : null;
        }

        return $this->attemptModel->find($attemptId);
    }

    /**
     * Hitung sisa waktu ujian (detik) berdasarkan waktu server saat ini.
     */
    public function getRemainingSeconds(array $attempt): int
    {
        $nowEpoch    = Time::now('Asia/Jakarta')->getTimestamp();
        $endsAtEpoch = Time::parse($attempt['ends_at'], 'Asia/Jakarta')->getTimestamp();

        return max(0, $endsAtEpoch - $nowEpoch);
    }

    /**
     * Simpan jawaban peserta secara aman (validasi kepemilikan, waktu server, row-lock, dan bobot opsi).
     */
    public function saveAnswer(
        int $attemptId,
        int $userId,
        int $questionId,
        ?int $selectedOptionId,
        bool $isDoubtful
    ): array {
        $question = $this->questionModel->find($questionId);
        if ($question === null) {
            throw new RuntimeException('Data soal tidak ditemukan.');
        }

        $scoreEarned = 0;
        $nowString   = Time::now('Asia/Jakarta')->toDateTimeString();
        $answeredAt  = null;

        if ($selectedOptionId !== null) {
            $option = $this->optionModel
                ->where('id', $selectedOptionId)
                ->where('question_id', $questionId)
                ->first();

            if ($option === null) {
                throw new RuntimeException('Opsi jawaban tidak valid untuk soal ini.');
            }

            $scoreEarned = $this->computeQuestionScore($question, $option);
            $answeredAt  = $nowString;
        }

        $this->db->transStart();

        $attempt = $this->lockAttemptRow($attemptId);
        if ($attempt === null || (int) $attempt['user_id'] !== $userId) {
            $this->db->transComplete();
            throw new RuntimeException('Sesi ujian tidak ditemukan.');
        }

        if ($attempt['status'] !== 'in_progress') {
            $this->db->transComplete();

            return [
                'expired'           => true,
                'remaining_seconds' => 0,
                'attempt'           => $attempt,
            ];
        }

        $remaining = $this->getRemainingSeconds($attempt);
        if ($remaining <= 0) {
            $finalized = $this->finalizeAttempt($attemptId, 'expired');
            $this->db->transComplete();

            return [
                'expired'           => true,
                'remaining_seconds' => 0,
                'attempt'           => $finalized,
            ];
        }

        // Pastikan soal termasuk dalam snapshot sesi ujian (atau paket ujian jika attempt lama)
        $existingAnswer = $this->answerModel
            ->where('exam_attempt_id', $attemptId)
            ->where('question_id', $questionId)
            ->first();

        if ($existingAnswer === null) {
            $pkgQuestion = $this->packageQuestionModel
                ->where('tryout_package_id', (int) $attempt['tryout_package_id'])
                ->where('question_id', $questionId)
                ->first();

            if ($pkgQuestion === null) {
                $this->db->transComplete();
                throw new RuntimeException('Soal tidak termasuk dalam paket ujian ini.');
            }
        }

        $payload = [
            'selected_option_id' => $selectedOptionId,
            'is_doubtful'        => $isDoubtful ? 1 : 0,
            'score_earned'       => $scoreEarned,
            'answered_at'        => $answeredAt,
        ];

        if ($existingAnswer !== null) {
            $this->answerModel->update((int) $existingAnswer['id'], $payload);
        } else {
            $payload['exam_attempt_id'] = $attemptId;
            $payload['question_id']     = $questionId;
            $this->answerModel->insert($payload);
        }

        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            throw new RuntimeException('Gagal menyimpan jawaban.');
        }

        return [
            'expired'           => false,
            'remaining_seconds' => $remaining,
            'is_answered'       => $selectedOptionId !== null,
            'is_doubtful'       => $isDoubtful,
        ];
    }

    /**
     * Finalisasi ujian dan hitung ulang seluruh skor TWK, TIU, TKP secara transaksional & idempoten.
     */
    public function finalizeAttempt(int $attemptId, string $targetStatus = 'completed'): array
    {
        if (! in_array($targetStatus, ['completed', 'expired'], true)) {
            $targetStatus = 'completed';
        }

        $this->db->transStart();

        $attempt = $this->lockAttemptRow($attemptId);
        if ($attempt === null) {
            $this->db->transComplete();
            throw new RuntimeException('Sesi ujian tidak ditemukan.');
        }

        if ($attempt['status'] !== 'in_progress') {
            $this->db->transComplete();

            return $attempt;
        }

        if ($this->getRemainingSeconds($attempt) <= 0) {
            $targetStatus = 'expired';
        }

        $package      = $this->packageModel->find((int) $attempt['tryout_package_id']);
        $categories   = $this->categoryModel->getAllOrdered();
        $pkgQuestions = $this->packageQuestionModel->getQuestionsForAttempt($attemptId, (int) $attempt['tryout_package_id']);
        $answersMap   = $this->answerModel->getMapByAttempt($attemptId);

        $scoresByCode    = ['TWK' => 0, 'TIU' => 0, 'TKP' => 0];
        $countsByCode    = ['TWK' => 0, 'TIU' => 0, 'TKP' => 0];
        $optionIdsToLoad = [];

        foreach ($answersMap as $ans) {
            if (! empty($ans['selected_option_id'])) {
                $optionIdsToLoad[] = (int) $ans['selected_option_id'];
            }
        }

        $optionsById = [];
        if ($optionIdsToLoad !== []) {
            foreach ($this->optionModel->whereIn('id', $optionIdsToLoad)->findAll() as $opt) {
                $optionsById[(int) $opt['id']] = $opt;
            }
        }

        foreach ($pkgQuestions as $q) {
            $qId     = (int) $q['id'];
            $catCode = strtoupper((string) $q['category_code']);
            if (isset($countsByCode[$catCode])) {
                $countsByCode[$catCode]++;
            }

            $ans   = $answersMap[$qId] ?? null;
            $score = 0;

            if ($ans !== null && ! empty($ans['selected_option_id'])) {
                $opt = $optionsById[(int) $ans['selected_option_id']] ?? null;
                if ($opt !== null && (int) $opt['question_id'] === $qId) {
                    $score = $this->computeQuestionScore($q, $opt);
                }

                $this->answerModel->update((int) $ans['id'], ['score_earned' => $score]);
            }

            if (isset($scoresByCode[$catCode])) {
                $scoresByCode[$catCode] += $score;
            }
        }

        $totalScore = $scoresByCode['TWK'] + $scoresByCode['TIU'] + $scoresByCode['TKP'];

        // Evaluasi passing grade per kategori yang diujikan pada paket ini
        $passingSnapshot = [];
        $allPassed       = true;

        foreach ($categories as $cat) {
            $code         = strtoupper((string) $cat['code']);
            $passingGrade = (int) $cat['passing_grade'];
            $achieved     = $scoresByCode[$code] ?? 0;
            $hasQuestions = ($countsByCode[$code] ?? 0) > 0;

            $isCategoryRelevant = $package !== null && $package['package_type'] === 'latihan_kategori'
                ? ((int) $package['category_id'] === (int) $cat['id'])
                : $hasQuestions;

            $passed = ! $isCategoryRelevant || ($achieved >= $passingGrade);
            if ($isCategoryRelevant && ! $passed) {
                $allPassed = false;
            }

            $passingSnapshot[$code] = [
                'name'          => $cat['name'],
                'passing_grade' => $passingGrade,
                'achieved'      => $achieved,
                'question_count'=> $countsByCode[$code] ?? 0,
                'relevant'      => $isCategoryRelevant,
                'passed'        => $passed,
            ];
        }

        $nowString = Time::now('Asia/Jakarta')->toDateTimeString();

        $this->attemptModel->update($attemptId, [
            'submitted_at'     => $nowString,
            'status'           => $targetStatus,
            'twk_score'        => $scoresByCode['TWK'],
            'tiu_score'        => $scoresByCode['TIU'],
            'tkp_score'        => $scoresByCode['TKP'],
            'total_score'      => $totalScore,
            'is_passed'        => $allPassed ? 1 : 0,
            'passing_snapshot' => json_encode($passingSnapshot, JSON_UNESCAPED_UNICODE),
        ]);

        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            throw new RuntimeException('Gagal menyimpan hasil akhir ujian.');
        }

        AnalyticsService::invalidateUserCache((int) $attempt['user_id']);
        AnalyticsService::invalidatePackageRankCache((int) $attempt['tryout_package_id']);

        return $this->attemptModel->find($attemptId);
    }

    /**
     * Hitung skor satu butir soal berdasarkan aturan skoring CPNS (fixed vs scale).
     */
    public function computeQuestionScore(array $question, array $option): int
    {
        if (($question['scoring_type'] ?? 'fixed') === 'scale') {
            return (int) $option['score_weight'];
        }

        return ((int) $option['is_correct'] === 1)
            ? (int) ($question['correct_score'] ?? 5)
            : (int) ($question['wrong_score'] ?? 0);
    }
}
