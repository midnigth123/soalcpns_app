<?php

namespace App\Models;

use CodeIgniter\Model;

class TryoutPackageQuestionModel extends Model
{
    protected $table            = 'tryout_package_questions';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useTimestamps    = false;
    protected $allowedFields    = [
        'tryout_package_id',
        'question_id',
        'question_order',
        'created_at',
    ];

    public function getPackageQuestions(int $packageId): array
    {
        return $this->select('tryout_package_questions.question_order, questions.*, categories.code AS category_code, categories.name AS category_name')
            ->join('questions', 'questions.id = tryout_package_questions.question_id')
            ->join('categories', 'categories.id = questions.category_id')
            ->where('tryout_package_questions.tryout_package_id', $packageId)
            ->where('questions.is_active', 1)
            ->orderBy('tryout_package_questions.question_order', 'ASC')
            ->findAll();
    }

    public function getPackageQuestionsForTaking(int $packageId): array
    {
        return $this->select('tryout_package_questions.question_order, questions.id, questions.category_id, questions.sub_category, questions.question_text, categories.code AS category_code')
            ->join('questions', 'questions.id = tryout_package_questions.question_id')
            ->join('categories', 'categories.id = questions.category_id')
            ->where('tryout_package_questions.tryout_package_id', $packageId)
            ->where('questions.is_active', 1)
            ->orderBy('tryout_package_questions.question_order', 'ASC')
            ->findAll();
    }

    /**
     * Ambil daftar soal berdasarkan snapshot exam_answers milik attempt tertentu (tahan perubahan paket/is_active).
     */
    public function getQuestionsForAttempt(int $attemptId, int $packageId): array
    {
        $rows = $this->db->table('exam_answers')
            ->select('COALESCE(tryout_package_questions.question_order, 999999) AS question_order, questions.*, categories.code AS category_code, categories.name AS category_name', false)
            ->join('questions', 'questions.id = exam_answers.question_id')
            ->join('categories', 'categories.id = questions.category_id')
            ->join(
                'tryout_package_questions',
                'tryout_package_questions.question_id = questions.id AND tryout_package_questions.tryout_package_id = ' . (int) $packageId,
                'left'
            )
            ->where('exam_answers.exam_attempt_id', $attemptId)
            ->orderBy('question_order', 'ASC')
            ->orderBy('exam_answers.id', 'ASC')
            ->get()
            ->getResultArray();

        return $rows !== [] ? $rows : $this->getPackageQuestions($packageId);
    }

    /**
     * Ambil daftar soal tanpa kunci/pembahasan berdasarkan snapshot exam_answers untuk halaman pengerjaan CAT.
     */
    public function getQuestionsForAttemptTaking(int $attemptId, int $packageId): array
    {
        $rows = $this->db->table('exam_answers')
            ->select('COALESCE(tryout_package_questions.question_order, 999999) AS question_order, questions.id, questions.category_id, questions.sub_category, questions.question_text, categories.code AS category_code', false)
            ->join('questions', 'questions.id = exam_answers.question_id')
            ->join('categories', 'categories.id = questions.category_id')
            ->join(
                'tryout_package_questions',
                'tryout_package_questions.question_id = questions.id AND tryout_package_questions.tryout_package_id = ' . (int) $packageId,
                'left'
            )
            ->where('exam_answers.exam_attempt_id', $attemptId)
            ->orderBy('question_order', 'ASC')
            ->orderBy('exam_answers.id', 'ASC')
            ->get()
            ->getResultArray();

        return $rows !== [] ? $rows : $this->getPackageQuestionsForTaking($packageId);
    }
}
