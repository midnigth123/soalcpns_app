<?php

namespace App\Models;

use CodeIgniter\I18n\Time;
use CodeIgniter\Model;

class QuestionBookmarkModel extends Model
{
    protected $table         = 'question_bookmarks';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'user_id',
        'question_id',
        'note',
        'created_at',
    ];

    /**
     * @return array<int, bool>
     */
    public function getBookmarkedMapForUser(int $userId): array
    {
        $rows = $this->select('question_id')
            ->where('user_id', $userId)
            ->findAll();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['question_id']] = true;
        }

        return $map;
    }

    public function toggleBookmark(int $userId, int $questionId, ?string $note = null): bool
    {
        $existing = $this->where('user_id', $userId)
            ->where('question_id', $questionId)
            ->first();

        if ($existing !== null) {
            $this->delete((int) $existing['id']);
            return false;
        }

        $this->insert([
            'user_id'     => $userId,
            'question_id' => $questionId,
            'note'        => $note !== null && trim($note) !== '' ? mb_substr(trim($note), 0, 255) : null,
            'created_at'  => Time::now('Asia/Jakarta')->toDateTimeString(),
        ]);

        return true;
    }

    /**
     * @return array<int, string> [question_id => note]
     */
    public function getBookmarkedNotesMapForUser(int $userId): array
    {
        $rows = $this->select('question_id, note')
            ->where('user_id', $userId)
            ->findAll();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['question_id']] = (string) ($row['note'] ?? '');
        }

        return $map;
    }

    public function getBookmarkedCountForUser(int $userId, ?int $onlyCategoryId = null): int
    {
        $builder = $this->db->table('question_bookmarks qb')
            ->join('questions q', 'q.id = qb.question_id')
            ->where('qb.user_id', $userId)
            ->where('q.is_active', 1);

        if ($onlyCategoryId !== null && $onlyCategoryId > 0) {
            $builder->where('q.category_id', $onlyCategoryId);
        }

        return (int) $builder->countAllResults();
    }

    public function saveNote(int $userId, int $questionId, ?string $note): bool
    {
        $cleanNote = $note !== null && trim($note) !== '' ? mb_substr(trim($note), 0, 255) : null;
        $existing  = $this->where('user_id', $userId)
            ->where('question_id', $questionId)
            ->first();

        if ($existing !== null) {
            $this->update((int) $existing['id'], ['note' => $cleanNote]);
            return true;
        }

        $this->insert([
            'user_id'     => $userId,
            'question_id' => $questionId,
            'note'        => $cleanNote,
            'created_at'  => Time::now('Asia/Jakarta')->toDateTimeString(),
        ]);

        return true;
    }

    public function getBookmarkedQuestionsForUser(int $userId, ?int $onlyCategoryId = null, int $limit = 20): array
    {
        $builder = $this->db->table('question_bookmarks qb')
            ->select('q.id, q.category_id, q.question_type, q.sub_category, q.difficulty, q.question_text, q.scoring_type, q.explanation, c.code AS category_code, c.name AS category_name, qb.note AS bookmark_note, qb.created_at AS bookmarked_at')
            ->join('questions q', 'q.id = qb.question_id')
            ->join('categories c', 'c.id = q.category_id')
            ->where('qb.user_id', $userId)
            ->where('q.is_active', 1)
            ->orderBy('qb.id', 'DESC')
            ->limit(max(1, min(30, $limit)));

        if ($onlyCategoryId !== null && $onlyCategoryId > 0) {
            $builder->where('q.category_id', $onlyCategoryId);
        }

        return $builder->get()->getResultArray();
    }
}
