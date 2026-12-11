<?php

namespace App\Controllers;

use App\Libraries\GradeService;
use App\Libraries\PortalData;
use CodeIgniter\Exceptions\PageNotFoundException;

class InstructorController extends BaseController
{
    public function classes()
    {
        $user = auth()->user();
        $portal = new PortalData();

        return view('instructor/classes', [
            'programs' => $portal->instructorPrograms((int) $user->role_id),
        ]);
    }

    public function programLevels(int $programId)
    {
        $user = auth()->user();
        $portal = new PortalData();
        $program = $this->requireAssignedProgram($portal, (int) $user->role_id, $programId);

        return view('instructor/program_levels', [
            'program' => $program,
        ]);
    }

    public function programStudents(int $programId, int $yearLevel)
    {
        $user = auth()->user();
        $portal = new PortalData();
        $program = $this->requireAssignedProgram($portal, (int) $user->role_id, $programId);
        if ($yearLevel < 1 || $yearLevel > 4) {
            throw PageNotFoundException::forPageNotFound();
        }

        return view('instructor/program_students', [
            'program' => $program,
            'yearLevel' => $yearLevel,
            'students' => $portal->programStudents($programId, $yearLevel),
        ]);
    }

    public function studentCourses(int $programId, int $yearLevel, int $studentId)
    {
        $user = auth()->user();
        $portal = new PortalData();
        $program = $this->requireAssignedProgram($portal, (int) $user->role_id, $programId);
        if ($yearLevel < 1 || $yearLevel > 4) {
            throw PageNotFoundException::forPageNotFound();
        }

        $students = $portal->programStudents($programId, $yearLevel);
        $student = null;
        foreach ($students as $listedStudent) {
            if ((int) $listedStudent['student_id'] === $studentId) {
                $student = $listedStudent;
                break;
            }
        }

        if ($student === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return view('instructor/student_courses', [
            'program' => $program,
            'student' => $student,
            'yearLevel' => $yearLevel,
            'courses' => $portal->instructorStudentCourses((int) $user->role_id, $programId, $studentId),
        ]);
    }

    public function studentGrades(int $classOfferingId, int $studentId)
    {
        $user = auth()->user();
        $portal = new PortalData();
        $class = $portal->classOffering($classOfferingId, (int) $user->role_id);
        if ($class === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $course = db_connect()->table('courses')
            ->select('program_id')
            ->where('course_id', $class['course_id'])
            ->get()
            ->getRowArray();
        $programId = (int) ($course['program_id'] ?? 0);
        $roster = $programId > 0
            ? $portal->classProgramRoster($classOfferingId, $programId)
            : [];
        $studentRoster = array_values(array_filter(
            $roster,
            static fn (array $row): bool => (int) $row['student_id'] === $studentId,
        ));
        if ($studentRoster === []) {
            throw PageNotFoundException::forPageNotFound();
        }

        return view('components/gradebook', [
            'class' => $class,
            'roster' => $studentRoster,
            'postUrl' => site_url('instructor/courses/' . $classOfferingId . '/students/' . $studentId . '/grades'),
            'title' => 'Encode student grades',
            'backUrl' => site_url('instructor/programs/' . $programId . '/levels/' . $studentRoster[0]['year_level'] . '/students/' . $studentId . '/courses'),
        ]);
    }

    public function saveStudentGrades(int $classOfferingId, int $studentId)
    {
        $user = auth()->user();
        $portal = new PortalData();
        $class = $portal->classOffering($classOfferingId, (int) $user->role_id);
        if ($class === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $course = db_connect()->table('courses')
            ->select('program_id')
            ->where('course_id', $class['course_id'])
            ->get()
            ->getRowArray();
        $programId = (int) ($course['program_id'] ?? 0);
        $roster = $programId > 0
            ? $portal->classProgramRoster($classOfferingId, $programId)
            : [];
        $courseEnrollmentId = null;
        foreach ($roster as $row) {
            if ((int) $row['student_id'] === $studentId) {
                $courseEnrollmentId = (int) $row['course_enrollment_id'];
                break;
            }
        }
        if ($courseEnrollmentId === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $submitted = $this->request->getPost('grades') ?? [];
        $singleGrade = isset($submitted[$courseEnrollmentId])
            ? [$courseEnrollmentId => $submitted[$courseEnrollmentId]]
            : [];
        $errors = (new GradeService())->saveForOffering($classOfferingId, $singleGrade);
        $redirect = site_url('instructor/courses/' . $classOfferingId . '/students/' . $studentId . '/grades');
        if ($errors !== []) {
            return redirect()->to($redirect)->withInput()->with('gradeErrors', $errors);
        }

        return redirect()->to($redirect)->with('message', 'Student grades saved.');
    }

    public function grades(int $classOfferingId)
    {
        $user = auth()->user();
        $portal = new PortalData();
        $class = $portal->classOffering($classOfferingId, (int) $user->role_id);
        if ($class === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return view('components/gradebook', [
            'class'   => $class,
            'roster'  => $portal->classRoster($classOfferingId),
            'postUrl' => site_url('instructor/classes/' . $classOfferingId . '/grades'),
            'title'   => 'Encode or update grades',
        ]);
    }

    public function saveGrades(int $classOfferingId)
    {
        $user = auth()->user();
        if ((new PortalData())->classOffering($classOfferingId, (int) $user->role_id) === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $errors = (new GradeService())->saveForOffering(
            $classOfferingId,
            $this->request->getPost('grades') ?? [],
        );
        if ($errors !== []) {
            return redirect()->to(site_url('instructor/classes/' . $classOfferingId . '/grades'))
                ->withInput()
                ->with('gradeErrors', $errors);
        }

        return redirect()->to(site_url('instructor/classes/' . $classOfferingId . '/grades'))
            ->with('message', 'Grades saved. Final grades are the average of all four periods.');
    }

    public function deleteGrade(int $classOfferingId, int $courseEnrollmentId)
    {
        $user = auth()->user();
        if ((new PortalData())->classOffering($classOfferingId, (int) $user->role_id) === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        if (! (new GradeService())->deleteForOffering($classOfferingId, $courseEnrollmentId)) {
            return redirect()->to(site_url('instructor/classes/' . $classOfferingId . '/grades'))
                ->with('error', 'The grade could not be found or deleted.');
        }

        return redirect()->to(site_url('instructor/classes/' . $classOfferingId . '/grades'))
            ->with('message', 'Grade deleted.');
    }

    private function requireAssignedProgram(PortalData $portal, int $instructorId, int $programId): array
    {
        $program = $portal->program($programId);
        $assignedProgramIds = array_map(
            static fn (array $row): int => (int) $row['program_id'],
            $portal->instructorPrograms($instructorId),
        );

        if ($program === null || ! in_array($programId, $assignedProgramIds, true)) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $program;
    }
}
