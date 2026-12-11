<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddProgramToCourses extends Migration
{
    public function up()
    {
        $this->forge->addColumn('courses', [
            'program_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'course',
            ],
        ]);

        if (strtolower((string) $this->db->DBDriver) !== 'sqlite3') {
            $this->db->query(
                'ALTER TABLE courses ADD CONSTRAINT fk_courses_program FOREIGN KEY (program_id) REFERENCES programs(program_id) ON DELETE SET NULL ON UPDATE CASCADE'
            );
        }
    }

    public function down()
    {
        if (strtolower((string) $this->db->DBDriver) !== 'sqlite3') {
            $this->db->query('ALTER TABLE courses DROP FOREIGN KEY fk_courses_program');
        }
        $this->forge->dropColumn('courses', 'program_id');
    }
}
