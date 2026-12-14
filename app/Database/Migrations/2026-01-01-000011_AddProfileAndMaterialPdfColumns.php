<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddProfileAndMaterialPdfColumns extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('users', [
            'target_instansi' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
                'after'      => 'role',
            ],
        ]);

        $this->forge->addColumn('materials', [
            'pdf_path' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'after'      => 'content',
            ],
            'estimated_minutes' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'default'    => 10,
                'after'      => 'pdf_path',
            ],
        ]);

        $this->forge->addColumn('tryout_packages', [
            'is_featured' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
                'after'      => 'is_active',
            ],
            'access_level' => [
                'type'       => 'ENUM',
                'constraint' => ['free', 'premium'],
                'default'    => 'free',
                'after'      => 'is_featured',
            ],
        ]);
    }

    public function down(): void
    {
        $this->forge->dropColumn('users', ['target_instansi']);
        $this->forge->dropColumn('materials', ['pdf_path', 'estimated_minutes']);
        $this->forge->dropColumn('tryout_packages', ['is_featured', 'access_level']);
    }
}
