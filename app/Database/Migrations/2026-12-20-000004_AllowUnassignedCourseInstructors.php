<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AllowUnassignedCourseInstructors extends Migration
{
    public function up()
    {
        if (strtolower((string) $this->db->DBDriver) === 'sqlite3') {
            $this->rebuildSqliteTables(true);

            return;
        }

        $this->setInstructorNullable('class_offerings');
        $this->setInstructorNullable('courses_enrollments');
    }

    public function down()
    {
        foreach (['class_offerings', 'courses_enrollments'] as $table) {
            if ($this->db->table($table)->where('instructor_id', null)->countAllResults() > 0) {
                throw new \RuntimeException('Unassigned course records must be assigned an instructor before rolling back.');
            }
        }

        if (strtolower((string) $this->db->DBDriver) === 'sqlite3') {
            $this->rebuildSqliteTables(false);

            return;
        }

        $this->setInstructorNotNullable('class_offerings');
        $this->setInstructorNotNullable('courses_enrollments');
    }

    private function setInstructorNullable(string $table): void
    {
        $this->modifyInstructorColumn($table, true);
    }

    private function setInstructorNotNullable(string $table): void
    {
        $this->modifyInstructorColumn($table, false);
    }

    private function modifyInstructorColumn(string $table, bool $nullable): void
    {
        $this->forge->modifyColumn($table, [
            'instructor_id' => [
                'name' => 'instructor_id',
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
                'null' => $nullable,
            ],
        ]);
    }

    private function rebuildSqliteTables(bool $nullable): void
    {
        $this->db->query('PRAGMA foreign_keys = OFF');
        $this->db->query('PRAGMA legacy_alter_table = ON');

        try {
            $this->rebuildSqliteTable('class_offerings', $nullable);
            $this->rebuildSqliteTable('courses_enrollments', $nullable);
        } finally {
            $this->db->query('PRAGMA legacy_alter_table = OFF');
            $this->db->query('PRAGMA foreign_keys = ON');
            $this->db->setAliasedTables([]);
        }
    }

    private function rebuildSqliteTable(string $table, bool $nullable): void
    {
        $temporaryTable = 'temp_' . $table;
        $this->forge->dropTable($temporaryTable, true);

        if ($table === 'class_offerings') {
            $this->forge->addField([
                'class_offering_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'course_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'section_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'academic_year_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'instructor_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => $nullable],
            ]);
            $this->forge->addKey('class_offering_id', true);
            $this->forge->addUniqueKey(
                ['course_id', 'section_id', 'academic_year_id'],
                $nullable ? 'unassigned_class_offering_course_section_year' : 'class_offering_course_section_year',
            );
            $this->forge->addForeignKey('course_id', 'courses', 'course_id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('section_id', 'sections', 'section_id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('academic_year_id', 'academic_years', 'academic_id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('instructor_id', 'instructors', 'instructor_id', 'CASCADE', 'CASCADE');
            $columns = 'class_offering_id, course_id, section_id, academic_year_id, instructor_id';
        } else {
            $this->forge->addField([
                'course_enrollment_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'course_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'enrollment_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'instructor_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => $nullable],
                'class_offering_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            ]);
            $this->forge->addKey('course_enrollment_id', true);
            $this->forge->addUniqueKey(
                ['class_offering_id', 'enrollment_id'],
                $nullable ? 'unassigned_course_enrollment_offering_enrollment' : 'course_enrollment_offering_enrollment',
            );
            $this->forge->addForeignKey('course_id', 'courses', 'course_id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('enrollment_id', 'enrolments', 'enrollment_id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('instructor_id', 'instructors', 'instructor_id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('class_offering_id', 'class_offerings', 'class_offering_id', 'CASCADE', 'CASCADE');
            $columns = 'course_enrollment_id, course_id, enrollment_id, instructor_id, class_offering_id';
        }

        $this->forge->createTable($temporaryTable);
        $target = $this->db->protectIdentifiers($table, true);
        $temporary = $this->db->protectIdentifiers($temporaryTable, true);
        $this->db->query("INSERT INTO {$temporary} ({$columns}) SELECT {$columns} FROM {$target}");
        $this->forge->dropTable($table);
        $this->forge->renameTable($temporaryTable, $table);
    }
}
