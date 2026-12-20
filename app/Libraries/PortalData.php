<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

class PortalData
{
    private BaseConnection $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    public function classes(?int $instructorId = null): array
    {
        $builder = $this->db->table('class_offerings co')
            ->select(
                'co.class_offering_id, co.instructor_id, c.course_code, c.course, c.program_id, s.section, ' .
                'ay.academic_year, ay.semester, i.first_name AS instructor_first_name, ' .
                'i.last_name AS instructor_last_name, ' .
                '(SELECT COUNT(*) FROM courses_enrollments ce ' .
                'JOIN enrolments e ON e.enrollment_id = ce.enrollment_id ' .
                'WHERE ce.class_offering_id = co.class_offering_id) AS student_count',
            )
            ->join('courses c', 'c.course_id = co.course_id')
            ->join('sections s', 's.section_id = co.section_id')
            ->join('academic_years ay', 'ay.academic_id = co.academic_year_id')
            ->join('instructors i', 'i.instructor_id = co.instructor_id', 'left')
            ->orderBy('ay.academic_year', 'DESC')
            ->orderBy('c.course_code')
            ->orderBy('s.section');

        if ($instructorId !== null) {
            $builder->where('co.instructor_id', $instructorId);
        }

        return $builder->get()->getResultArray();
    }

    public function classOffering(int $classOfferingId, ?int $instructorId = null): ?array
    {
        $result = $this->db->table('class_offerings co')
            ->select(
                'co.class_offering_id, co.course_id, co.section_id, co.academic_year_id, co.instructor_id, ' .
                'c.course_code, c.course, c.program_id, s.section, ay.academic_year, ay.semester, ' .
                'i.first_name AS instructor_first_name, i.last_name AS instructor_last_name',
            )
            ->join('courses c', 'c.course_id = co.course_id')
            ->join('sections s', 's.section_id = co.section_id')
            ->join('academic_years ay', 'ay.academic_id = co.academic_year_id')
            ->join('instructors i', 'i.instructor_id = co.instructor_id', 'left')
            ->where('co.class_offering_id', $classOfferingId)
            ->get()
            ->getRowArray();

        if ($result === null) {
            return null;
        }

        if ($instructorId !== null && $result['instructor_id'] === null) {
            $hasCourseAssignment = $this->db->tableExists('instructor_assignments')
                && $this->db->table('instructor_assignments')
                    ->where('instructor_id', $instructorId)
                    ->where('program_id', (int) $result['program_id'])
                    ->where('course_id', (int) $result['course_id'])
                    ->countAllResults() > 0;
            if (! $hasCourseAssignment) {
                return null;
            }
        } elseif ($instructorId !== null && (int) $result['instructor_id'] !== $instructorId) {
            return null;
        }

        return $result;
    }

    public function programClassOfferings(int $programId, int $academicYearId, int $sectionId): array
    {
        return $this->db->table('class_offerings co')
            ->select(
                'co.class_offering_id, co.course_id, co.instructor_id, ' .
                'c.course_code, c.course',
            )
            ->join('courses c', 'c.course_id = co.course_id')
            ->where('c.program_id', $programId)
            ->where('co.academic_year_id', $academicYearId)
            ->where('co.section_id', $sectionId)
            ->orderBy('c.course_code')
            ->get()
            ->getResultArray();
    }

    public function classRoster(int $classOfferingId): array
    {
        return $this->db->table('courses_enrollments ce')
            ->select(
                'ce.course_enrollment_id, e.student_id, s.first_name, s.last_name, s.email, ' .
                'g.prelim, g.midterm, g.pre_final, g.final, g.final_grade',
            )
            ->join('enrolments e', 'e.enrollment_id = ce.enrollment_id')
            ->join('students s', 's.student_id = e.student_id')
            ->join('grades g', 'g.course_enrollment_id = ce.course_enrollment_id AND g.student_id = e.student_id', 'left')
            ->where('ce.class_offering_id', $classOfferingId)
            ->orderBy('s.last_name')
            ->orderBy('s.first_name')
            ->get()
            ->getResultArray();
    }

    public function studentGrades(int $studentId): array
    {
        return $this->db->table('courses_enrollments ce')
            ->select(
                'ce.course_enrollment_id, c.course_code, c.course, s.section, ay.academic_year, ay.semester, ' .
                'i.first_name AS instructor_first_name, i.last_name AS instructor_last_name, ' .
                'g.prelim, g.midterm, g.pre_final, g.final, g.final_grade',
            )
            ->join('enrolments e', 'e.enrollment_id = ce.enrollment_id')
            ->join('class_offerings co', 'co.class_offering_id = ce.class_offering_id')
            ->join('courses c', 'c.course_id = co.course_id')
            ->join('sections s', 's.section_id = co.section_id')
            ->join('academic_years ay', 'ay.academic_id = co.academic_year_id')
            ->join('instructors i', 'i.instructor_id = co.instructor_id', 'left')
            ->join('grades g', 'g.course_enrollment_id = ce.course_enrollment_id AND g.student_id = e.student_id', 'left')
            ->where('e.student_id', $studentId)
            ->orderBy('ay.academic_year', 'DESC')
            ->orderBy('c.course_code')
            ->get()
            ->getResultArray();
    }

    public function students(): array
    {
        return $this->db->table('students')
            ->select('student_id, first_name, last_name, email')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get()
            ->getResultArray();
    }

    public function searchStudents(string $query): array
    {
        $builder = $this->db->table('students')
            ->select('student_id, first_name, last_name, email')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->limit(50);

        if ($query !== '') {
            $builder->groupStart()
                ->like('first_name', $query)
                ->orLike('last_name', $query)
                ->orLike('email', $query);

            if (ctype_digit($query)) {
                $builder->orWhere('student_id', (int) $query);
            }

            $builder->groupEnd();
        }

        return $builder->get()->getResultArray();
    }

    public function student(int $studentId): ?array
    {
        $student = $this->db->table('students')
            ->where('student_id', $studentId)
            ->get()
            ->getRowArray();

        return $student;
    }

    public function studentCurrentEnrollment(int $studentId): ?array
    {
        $enrollment = $this->db->table('enrolments e')
            ->select('p.program_code, p.program, e.year_level, ay.academic_year, ay.semester')
            ->join('programs p', 'p.program_id = e.program_id')
            ->join('academic_years ay', 'ay.academic_id = e.academic_year_id')
            ->where('e.student_id', $studentId)
            ->orderBy('e.academic_year_id', 'DESC')
            ->orderBy('e.enrollment_id', 'DESC')
            ->get(1)
            ->getRowArray();

        return $enrollment;
    }

    public function instructorPrograms(int $instructorId): array
    {
        $programs = $this->db->table('class_offerings co')
            ->distinct()
            ->select('p.program_id, p.program_code, p.program')
            ->join('courses c', 'c.course_id = co.course_id')
            ->join('programs p', 'p.program_id = c.program_id')
            ->where('co.instructor_id', $instructorId)
            ->orderBy('p.program_code')
            ->get()
            ->getResultArray();

        if ($this->db->tableExists('instructor_assignments')) {
            $assignedPrograms = $this->db->table('instructor_assignments ia')
                ->distinct()
                ->select('p.program_id, p.program_code, p.program')
                ->join('programs p', 'p.program_id = ia.program_id')
                ->where('ia.instructor_id', $instructorId)
                ->orderBy('p.program_code')
                ->get()
                ->getResultArray();

            foreach ($assignedPrograms as $program) {
                $exists = false;
                foreach ($programs as $existing) {
                    if ((int) $existing['program_id'] === (int) $program['program_id']) {
                        $exists = true;
                        break;
                    }
                }
                if (! $exists) {
                    $programs[] = $program;
                }
            }
        }

        usort($programs, static fn(array $a, array $b): int => strcmp((string) $a['program_code'], (string) $b['program_code']));

        return $programs;
    }

    public function programStudents(int $programId, int $yearLevel): array
    {
        return $this->db->table('enrolments e')
            ->select('s.student_id, s.first_name, s.last_name, s.email, MAX(e.year_level) AS year_level')
            ->join('students s', 's.student_id = e.student_id')
            ->where('e.program_id', $programId)
            ->groupBy(['s.student_id', 's.first_name', 's.last_name', 's.email'])
            ->having('MAX(e.year_level) = ' . $yearLevel, null, false)
            ->orderBy('s.last_name')
            ->orderBy('s.first_name')
            ->get()
            ->getResultArray();
    }

    public function classProgramRoster(int $classOfferingId, int $programId): array
    {
        return $this->db->table('courses_enrollments ce')
            ->select('ce.course_enrollment_id, e.student_id, s.first_name, s.last_name, s.email, e.year_level, g.prelim, g.midterm, g.pre_final, g.final, g.final_grade')
            ->join('enrolments e', 'e.enrollment_id = ce.enrollment_id')
            ->join('students s', 's.student_id = e.student_id')
            ->join('grades g', 'g.course_enrollment_id = ce.course_enrollment_id AND g.student_id = e.student_id', 'left')
            ->where('ce.class_offering_id', $classOfferingId)
            ->where('e.program_id', $programId)
            ->orderBy('s.last_name')
            ->orderBy('s.first_name')
            ->get()
            ->getResultArray();
    }

    public function instructorStudentCourses(int $instructorId, int $programId, int $studentId): array
    {
        $builder = $this->db->table('courses_enrollments')
            ->select(
                'courses_enrollments.course_enrollment_id, class_offerings.class_offering_id, courses.course_code, courses.course, sections.section, academic_years.academic_year, academic_years.semester, ' .
                'grades.prelim, grades.midterm, grades.pre_final, grades.final, grades.final_grade',
            )
            ->join('enrolments', 'enrolments.enrollment_id = courses_enrollments.enrollment_id')
            ->join('class_offerings', 'class_offerings.class_offering_id = courses_enrollments.class_offering_id')
            ->join('courses', 'courses.course_id = class_offerings.course_id')
            ->join('sections', 'sections.section_id = class_offerings.section_id')
            ->join('academic_years', 'academic_years.academic_id = class_offerings.academic_year_id')
            ->join(
                'grades',
                'grades.course_enrollment_id = courses_enrollments.course_enrollment_id AND grades.student_id = enrolments.student_id',
                'left',
            )
            ->where('enrolments.program_id', $programId)
            ->where('courses.program_id', $programId)
            ->where('enrolments.student_id', $studentId)
            ->orderBy('courses.course_code');

        if ($this->db->tableExists('instructor_assignments')) {
            $assignedCourseIds = $this->db->table('instructor_assignments')
                ->select('course_id')
                ->where('instructor_id', $instructorId)
                ->where('program_id', $programId)
                ->get()
                ->getResultArray();
            if ($assignedCourseIds !== []) {
                $courseIds = array_map(static fn(array $row): int => (int) $row['course_id'], $assignedCourseIds);
                $builder->groupStart()
                    ->where('class_offerings.instructor_id', $instructorId)
                    ->orGroupStart()
                        ->where('class_offerings.instructor_id', null)
                        ->whereIn('courses.course_id', $courseIds)
                    ->groupEnd()
                ->groupEnd();
                $builder->whereIn(
                    'courses.course_id',
                    $courseIds,
                );
            } else {
                $builder->where('class_offerings.instructor_id', $instructorId);
            }
        } else {
            $builder->where('class_offerings.instructor_id', $instructorId);
        }

        return $builder->get()->getResultArray();
    }

    public function programCourseGrades(int $programId, int $courseId): array
    {
        return $this->db->table('courses_enrollments ce')
            ->select(
                's.student_id, s.first_name, s.last_name, s.email, p.program_code, p.program, ' .
                'c.course_code, c.course, sec.section, ay.academic_year, ay.semester, ' .
                'i.first_name AS instructor_first_name, i.last_name AS instructor_last_name, ' .
                'g.prelim, g.midterm, g.pre_final, g.final, g.final_grade',
            )
            ->join('enrolments e', 'e.enrollment_id = ce.enrollment_id')
            ->join('students s', 's.student_id = e.student_id')
            ->join('programs p', 'p.program_id = e.program_id')
            ->join('class_offerings co', 'co.class_offering_id = ce.class_offering_id')
            ->join('courses c', 'c.course_id = co.course_id')
            ->join('sections sec', 'sec.section_id = co.section_id')
            ->join('academic_years ay', 'ay.academic_id = co.academic_year_id')
            ->join('instructors i', 'i.instructor_id = co.instructor_id', 'left')
            ->join('grades g', 'g.course_enrollment_id = ce.course_enrollment_id AND g.student_id = e.student_id', 'left')
            ->where('e.program_id', $programId)
            ->where('co.course_id', $courseId)
            ->orderBy('s.last_name')
            ->orderBy('s.first_name')
            ->orderBy('ay.academic_year', 'DESC')
            ->get()
            ->getResultArray();
    }

    public function courses(): array
    {
        return $this->db->table('courses')->orderBy('course_code')->get()->getResultArray();
    }

    public function sections(): array
    {
        return $this->db->table('sections')->orderBy('section')->get()->getResultArray();
    }

    public function academicYears(): array
    {
        return $this->db->table('academic_years')
            ->orderBy('academic_year', 'DESC')
            ->orderBy('semester')
            ->get()
            ->getResultArray();
    }

    public function programs(): array
    {
        return $this->db->table('programs')->orderBy('program_code')->get()->getResultArray();
    }

    public function program(int $programId): ?array
    {
        $program = $this->db->table('programs')
            ->where('program_id', $programId)
            ->get()
            ->getRowArray();

        return $program;
    }

    public function instructors(): array
    {
        return $this->db->table('instructors')
            ->select('instructor_id, first_name, last_name')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get()
            ->getResultArray();
    }

    public function dashboardStats(): array
    {
        return [
            'students'  => $this->db->table('students')->countAllResults(),
            'instructors' => $this->db->table('instructors')->countAllResults(),
            'courses'   => $this->db->table('courses')->countAllResults(),
            'programs'  => $this->db->table('programs')->countAllResults(),
            'classes'   => $this->db->table('class_offerings')->countAllResults(),
        ];
    }
}
