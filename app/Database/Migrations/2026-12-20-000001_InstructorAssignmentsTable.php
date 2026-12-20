<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class InstructorAssignmentsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'assignment_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
                'auto_increment' => true,
            ],
            'instructor_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
            ],
            'program_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
            ],
            'course_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
            ],
        ]);
        $this->forge->addKey('assignment_id', true);
        $this->forge->addUniqueKey(['instructor_id', 'program_id', 'course_id']);
        $this->forge->addForeignKey('instructor_id', 'instructors', 'instructor_id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('program_id', 'programs', 'program_id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('course_id', 'courses', 'course_id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('instructor_assignments');
    }

    public function down()
    {
        $this->forge->dropTable('instructor_assignments');
    }
}
