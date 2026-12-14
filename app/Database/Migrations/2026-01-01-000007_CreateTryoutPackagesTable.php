<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateTryoutPackagesTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'title' => [
                'type'       => 'VARCHAR',
                'constraint' => 180,
            ],
            'slug' => [
                'type'       => 'VARCHAR',
                'constraint' => 200,
            ],
            'description' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'package_type' => [
                'type'       => 'ENUM',
                'constraint' => ['tryout_akbar', 'latihan_kategori'],
                'default'    => 'tryout_akbar',
            ],
            'category_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'duration_minutes' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'default'    => 100,
            ],
            'total_questions' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'default'    => 110,
            ],
            'composition_rules' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'is_active' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('slug', 'uq_tryout_packages_slug');
        $this->forge->addKey('is_active', false, false, 'idx_tryout_packages_active');
        $this->forge->addForeignKey('category_id', 'categories', 'id', 'SET NULL', 'CASCADE', 'fk_tryout_packages_category');
        $this->forge->createTable('tryout_packages', true, ['ENGINE' => 'InnoDB']);
    }

    public function down(): void
    {
        $this->forge->dropTable('tryout_packages', true);
    }
}
