<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Database;

class ResetQuestionBank extends BaseCommand
{
    protected $group       = 'CPNS';
    protected $name        = 'cpns:reset-questions';
    protected $description = 'Bersihkan seluruh bank soal, opsi, paket try out, dan riwayat pengerjaan (akun, kategori, dan materi tetap aman).';

    public function run(array $params): void
    {
        $db = Database::connect();

        $db->query('SET FOREIGN_KEY_CHECKS = 0');
        $tables = [
            'exam_answers',
            'exam_attempts',
            'practice_logs',
            'tryout_package_questions',
            'tryout_packages',
            'question_options',
            'questions',
        ];

        foreach ($tables as $table) {
            if ($db->tableExists($table)) {
                $db->table($table)->truncate();
                CLI::write("Truncated table: {$table}", 'yellow');
            }
        }
        $db->query('SET FOREIGN_KEY_CHECKS = 1');

        CLI::write('Seluruh bank soal dan paket try out berhasil dibersihkan. Siap untuk import soal baru!', 'green');
    }
}
