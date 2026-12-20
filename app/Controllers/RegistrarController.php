<?php

namespace App\Controllers;

use App\Libraries\PortalData;
use App\Models\UserModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class RegistrarController extends BaseController
{
    public function index()
    {
        $portal = new PortalData();

        return view('registrar/index', [
            'stats'   => $portal->dashboardStats(),
            'classes' => $portal->classes(),
        ]);
    }

    public function sections()
    {
        $portal = new PortalData();

        return view('registrar/sections', [
            'sections' => $portal->sections(),
        ]);
    }

    public function classes()
    {
        $portal = new PortalData();

        return view('registrar/classes', [
            'classes'      => $portal->classes(),
            'courses'      => $portal->courses(),
            'sections'     => $portal->sections(),
            'academicYears'=> $portal->academicYears(),
            'instructors'  => $portal->instructors(),
        ]);
    }

    public function enrollments()
    {
        $portal = new PortalData();
        $db = db_connect();
        $studentEnrollments = $db->table('enrolments e')
            ->select(
                'e.enrollment_id, e.student_id, e.program_id, e.year_level, e.academic_year_id, e.section_id, ' .
                's.first_name, s.last_name, p.program_code, p.program, sec.section, ay.academic_year, ay.semester',
            )
            ->join('students s', 's.student_id = e.student_id')
            ->join('programs p', 'p.program_id = e.program_id')
            ->join('sections sec', 'sec.section_id = e.section_id')
            ->join('academic_years ay', 'ay.academic_id = e.academic_year_id')
            ->orderBy('s.last_name')
            ->orderBy('s.first_name')
            ->orderBy('ay.academic_year', 'DESC')
            ->get()
            ->getResultArray();
        $catalogCourses = $db->table('courses c')
            ->select('c.course_id, c.course_code, c.course, c.program_id, p.program_code, p.program')
            ->join('programs p', 'p.program_id = c.program_id')
            ->orderBy('p.program_code')
            ->orderBy('c.course_code')
            ->get()
            ->getResultArray();
        $classOfferings = $db->table('class_offerings co')
            ->select(
                'co.class_offering_id, co.course_id, co.instructor_id, co.section_id, co.academic_year_id, ' .
                'i.first_name AS instructor_first_name, i.last_name AS instructor_last_name',
            )
            ->join('instructors i', 'i.instructor_id = co.instructor_id', 'left')
            ->get()
            ->getResultArray();
        $enrolledCourses = $db->table('courses_enrollments ce')
            ->select('ce.enrollment_id, co.course_id')
            ->join('class_offerings co', 'co.class_offering_id = ce.class_offering_id')
            ->get()
            ->getResultArray();

        return view('registrar/enrollments', [
            'classes'           => $portal->classes(),
            'students'          => $portal->students(),
            'programs'          => $portal->programs(),
            'studentEnrollments'=> $studentEnrollments,
            'catalogCourses'    => $catalogCourses,
            'classOfferings'    => $classOfferings,
            'enrolledCourses'   => $enrolledCourses,
        ]);
    }

    public function assignCourses()
    {
        $enrollmentId = (int) $this->request->getPost('enrollment_id');
        $submittedIds = $this->request->getPost('course_ids');
        if (! $this->validate([
            'enrollment_id' => 'required|is_natural_no_zero|is_not_unique[enrolments.enrollment_id]',
        ]) || ! is_array($submittedIds) || $submittedIds === [] || count($submittedIds) > 200) {
            return redirect()->to(site_url('registrar/enrollments'))
                ->with('error', 'Select a student enrollment and at least one course to add.');
        }

        $db = db_connect();
        $enrollment = $db->table('enrolments')
            ->where('enrollment_id', $enrollmentId)
            ->get()
            ->getRowArray();
        if ($enrollment === null) {
            return redirect()->to(site_url('registrar/enrollments'))->with('error', 'Select a valid student enrollment.');
        }

        $courseIds = [];
        foreach ($submittedIds as $submittedId) {
            if (! is_scalar($submittedId) || ! ctype_digit((string) $submittedId) || (int) $submittedId < 1) {
                return redirect()->to(site_url('registrar/enrollments'))->with('error', 'Choose valid program courses.');
            }
            $courseIds[] = (int) $submittedId;
        }
        $courseIds = array_values(array_unique($courseIds));

        $courses = $db->table('courses')
            ->whereIn('course_id', $courseIds)
            ->get()
            ->getResultArray();
        if (count($courses) !== count($courseIds)) {
            return redirect()->to(site_url('registrar/enrollments'))->with('error', 'One or more selected courses are no longer available.');
        }

        $existingOfferings = $db->table('class_offerings')
            ->whereIn('course_id', $courseIds)
            ->where('section_id', (int) $enrollment['section_id'])
            ->where('academic_year_id', (int) $enrollment['academic_year_id'])
            ->get()
            ->getResultArray();
        $offeringByCourse = [];
        foreach ($existingOfferings as $offering) {
            $offeringByCourse[(int) $offering['course_id']] = $offering;
        }

        foreach ($courses as $course) {
            $courseId = (int) $course['course_id'];
            if ((int) $course['program_id'] !== (int) $enrollment['program_id']) {
                return redirect()->to(site_url('registrar/enrollments'))
                    ->with('error', 'Only courses belonging to this student’s program can be assigned.');
            }
        }

        $db->transBegin();
        $addedCount = 0;
        foreach ($courses as $course) {
            $courseId = (int) $course['course_id'];
            $offering = $offeringByCourse[$courseId] ?? null;
            if ($offering === null) {
                if (! $db->table('class_offerings')->insert([
                    'course_id' => $courseId,
                    'section_id' => (int) $enrollment['section_id'],
                    'academic_year_id' => (int) $enrollment['academic_year_id'],
                    'instructor_id' => null,
                ])) {
                    $db->transRollback();

                    return redirect()->to(site_url('registrar/enrollments'))->with('error', 'A class offering could not be created for the selected course.');
                }
                $offering = [
                    'class_offering_id' => (int) $db->insertID(),
                    'course_id' => $courseId,
                    'instructor_id' => null,
                ];
            }

            $duplicate = $db->table('courses_enrollments')
                ->where('enrollment_id', $enrollmentId)
                ->where('class_offering_id', (int) $offering['class_offering_id'])
                ->countAllResults();
            if ($duplicate > 0) {
                continue;
            }

            if (! $db->table('courses_enrollments')->insert([
                'course_id' => $courseId,
                'enrollment_id' => $enrollmentId,
                'instructor_id' => $offering['instructor_id'] === null ? null : (int) $offering['instructor_id'],
                'class_offering_id' => (int) $offering['class_offering_id'],
            ])) {
                $db->transRollback();

                return redirect()->to(site_url('registrar/enrollments'))->with('error', 'The selected courses could not be assigned.');
            }
            $addedCount++;
        }

        if (! $db->transCommit()) {
            return redirect()->to(site_url('registrar/enrollments'))->with('error', 'The course assignments could not be saved.');
        }

        $message = $addedCount > 0
            ? $addedCount . ' course(s) added to the student enrollment.'
            : 'The selected courses are already assigned to this student.';

        return redirect()->to(site_url('registrar/enrollments'))->with('message', $message);
    }

    public function createSection()
    {
        $section = trim((string) $this->request->getPost('section'));
        if ($section === '' || mb_strlen($section) > 100) {
            return redirect()->to(site_url('registrar/sections'))->withInput()->with('error', 'Enter a section name of up to 100 characters.');
        }

        $db = db_connect();
        if ($db->table('sections')->where('section', $section)->countAllResults() > 0) {
            return redirect()->to(site_url('registrar/sections'))->withInput()->with('error', 'That section already exists.');
        }

        $db->table('sections')->insert(['section' => $section]);

        return redirect()->to(site_url('registrar/sections'))->with('message', 'Section created.');
    }

    public function createClass()
    {
        $db = db_connect();
        $courseId = (int) $this->request->getPost('course_id');
        $sectionId = (int) $this->request->getPost('section_id');
        $academicYearId = (int) $this->request->getPost('academic_year_id');
        $instructorValue = trim((string) $this->request->getPost('instructor_id'));
        $instructorId = $instructorValue === '' ? null : (int) $instructorValue;
        $rules = [
            'course_id'        => 'required|is_natural_no_zero|is_not_unique[courses.course_id]',
            'section_id'       => 'required|is_natural_no_zero|is_not_unique[sections.section_id]',
            'academic_year_id' => 'required|is_natural_no_zero|is_not_unique[academic_years.academic_id]',
        ];
        if ($instructorValue !== '') {
            $rules['instructor_id'] = 'required|is_natural_no_zero|is_not_unique[instructors.instructor_id]';
        }
        $valid = $this->validate($rules);
        if (! $valid) {
            return redirect()->to(site_url('registrar/classes'))->withInput()->with('error', 'Choose a valid course, section, and academic year.');
        }

        $exists = $db->table('class_offerings')
            ->where('course_id', $courseId)
            ->where('section_id', $sectionId)
            ->where('academic_year_id', $academicYearId)
            ->countAllResults();
        if ($exists > 0) {
            return redirect()->to(site_url('registrar/classes'))->with('error', 'That course is already offered for the selected section and academic year.');
        }

        $db->table('class_offerings')->insert([
            'course_id'        => $courseId,
            'section_id'       => $sectionId,
            'academic_year_id' => $academicYearId,
            'instructor_id'    => $instructorId,
        ]);

        return redirect()->to(site_url('registrar/classes'))->with('message', 'Class offering created.');
    }

    public function enrollStudent()
    {
        $db = db_connect();
        $classOfferingId = (int) $this->request->getPost('class_offering_id');
        $studentId = (int) $this->request->getPost('student_id');
        $programId = (int) $this->request->getPost('program_id');
        $yearLevel = (int) $this->request->getPost('year_level');
        $studentMode = (string) $this->request->getPost('student_mode');
        $rules = [
            'class_offering_id' => 'required|is_natural_no_zero|is_not_unique[class_offerings.class_offering_id]',
            'program_id'        => 'required|is_natural_no_zero|is_not_unique[programs.program_id]',
            'year_level'        => 'required|is_natural_no_zero|greater_than_equal_to[1]|less_than_equal_to[4]',
        ];
        if ($studentMode === 'new') {
            $rules += [
                'first_name' => 'required|max_length[100]',
                'last_name' => 'required|max_length[100]',
                'middle_name' => 'permit_empty|max_length[100]',
                'extension' => 'permit_empty|max_length[10]',
                'gender' => 'required|in_list[Male,Female]',
                'age' => 'required|is_natural_no_zero|less_than_equal_to[120]',
                'email' => 'required|valid_email|max_length[100]',
            ];
        } elseif ($studentMode === 'existing') {
            $rules['student_id'] = 'required|is_natural_no_zero|is_not_unique[students.student_id]';
        } else {
            return redirect()->to(site_url('registrar/enrollments'))->withInput()->with('error', 'Choose whether to select an existing student or add a new one.');
        }

        if (! $this->validate($rules)) {
            return redirect()->to(site_url('registrar/enrollments'))->withInput()->with('error', 'Enter valid student details and select a program, year level, and class offering.');
        }

        $program = (new PortalData())->program($programId);
        if ($program === null) {
            return redirect()->to(site_url('registrar/enrollments'))->withInput()->with('error', 'Select a valid program.');
        }

        $maximumYearLevel = strtoupper((string) $program['program_code']) === 'ACT' ? 2 : 4;
        if ($yearLevel > $maximumYearLevel) {
            return redirect()->to(site_url('registrar/enrollments'))->withInput()
                ->with('error', 'The Associate in Computer Technology program is limited to year levels 1 and 2.');
        }

        $class = (new PortalData())->classOffering($classOfferingId);
        if ($class === null) {
            return redirect()->to(site_url('registrar/enrollments'))->with('error', 'The selected student, program, or class was not found.');
        }
        if ((int) $class['program_id'] !== $programId) {
            return redirect()->to(site_url('registrar/enrollments'))->withInput()
                ->with('error', 'The selected class offering does not belong to this program.');
        }

        $db->transBegin();
        if ($studentMode === 'new') {
            $studentData = [
                'first_name' => trim((string) $this->request->getPost('first_name')),
                'last_name' => trim((string) $this->request->getPost('last_name')),
                'middle_name' => trim((string) $this->request->getPost('middle_name')) ?: null,
                'extension' => trim((string) $this->request->getPost('extension')) ?: null,
                'gender' => (string) $this->request->getPost('gender'),
                'age' => (int) $this->request->getPost('age'),
                'email' => trim((string) $this->request->getPost('email')),
            ];
            if (! $db->table('students')->insert($studentData)) {
                $db->transRollback();

                return redirect()->to(site_url('registrar/enrollments'))->withInput()
                    ->with('error', 'The student record could not be created.');
            }
            $studentId = (int) $db->insertID();
        } else {
            $student = (new PortalData())->student($studentId);
            if ($student === null) {
                $db->transRollback();

                return redirect()->to(site_url('registrar/enrollments'))->withInput()->with('error', 'Select a valid student.');
            }
            $studentData = $student;
        }

        $hasAccount = $db->table('users u')
            ->join('auth_groups_users gu', 'gu.user_id = u.id')
            ->where('u.role_id', $studentId)
            ->where('gu.group', 'student')
            ->countAllResults() > 0;
        $newAccountUsername = null;
        if (! $hasAccount) {
            $newAccountUsername = $this->createStudentAccount($studentId, $studentData);
            if ($newAccountUsername === false) {
                $db->transRollback();

                return redirect()->to(site_url('registrar/enrollments'))->withInput()
                    ->with('error', 'The student account could not be created. Check the student name and retry.');
            }
        }

        $enrollment = $db->table('enrolments')
            ->where('student_id', $studentId)
            ->where('program_id', $programId)
            ->where('academic_year_id', $class['academic_year_id'])
            ->where('section_id', $class['section_id'])
            ->get()
            ->getRowArray();

        if ($enrollment === null) {
            $saved = $db->table('enrolments')->insert([
                'student_id'      => $studentId,
                'program_id'      => $programId,
                'year_level'      => $yearLevel,
                'academic_year_id'=> $class['academic_year_id'],
                'section_id'      => $class['section_id'],
            ]);
            if (! $saved) {
                $db->transRollback();

                return redirect()->to(site_url('registrar/enrollments'))->withInput()->with('error', 'Student enrollment could not be saved.');
            }
            $enrollmentId = (int) $db->insertID();
        } else {
            $enrollmentId = (int) $enrollment['enrollment_id'];
            $saved = $db->table('enrolments')
                ->where('enrollment_id', $enrollmentId)
                ->update(['year_level' => $yearLevel]);
            if (! $saved) {
                $db->transRollback();

                return redirect()->to(site_url('registrar/enrollments'))->withInput()->with('error', 'Student enrollment could not be updated.');
            }
        }

        $offerings = (new PortalData())->programClassOfferings(
            $programId,
            (int) $class['academic_year_id'],
            (int) $class['section_id'],
        );
        $addedCount = 0;

        foreach ($offerings as $offering) {
            $duplicate = $db->table('courses_enrollments')
                ->where('class_offering_id', (int) $offering['class_offering_id'])
                ->where('enrollment_id', $enrollmentId)
                ->countAllResults();
            if ($duplicate > 0) {
                continue;
            }

            $saved = $db->table('courses_enrollments')->insert([
                'course_id'         => (int) $offering['course_id'],
                'enrollment_id'     => $enrollmentId,
                'instructor_id'     => $offering['instructor_id'] === null ? null : (int) $offering['instructor_id'],
                'class_offering_id' => (int) $offering['class_offering_id'],
            ]);
            if (! $saved) {
                $db->transRollback();

                return redirect()->to(site_url('registrar/enrollments'))->withInput()->with('error', 'One or more program courses could not be assigned.');
            }
            $addedCount++;
        }
        if (! $db->transCommit()) {
            return redirect()->to(site_url('registrar/enrollments'))->with('error', 'Enrollment could not be saved.');
        }

        $message = ($newAccountUsername !== null
            ? 'Student account created. Initial username: ' . $newAccountUsername . '. Initial password: password123. The student should change this password after signing in. '
            : ($studentMode === 'new' ? 'Student record created and linked to the existing account. ' : ''))
            . ($addedCount > 0
                ? 'Student enrolled in ' . $addedCount . ' program course(s).'
                : 'Student is already enrolled in all available program courses.');

        return redirect()->to(site_url('registrar/enrollments'))->with('message', $message);
    }

    private function createStudentAccount(int $studentId, array $student): string|false
    {
        $nameParts = [
            trim((string) ($student['first_name'] ?? '')),
            trim((string) ($student['middle_name'] ?? '')),
            trim((string) ($student['last_name'] ?? '')),
            trim((string) ($student['extension'] ?? '')),
        ];
        $fullName = trim(implode(' ', array_filter($nameParts, static fn(string $part): bool => $part !== '')));
        if ($fullName === '' || mb_strlen($fullName) > 255) {
            return false;
        }

        $userModel = model(UserModel::class);
        $username = $fullName;
        $suffix = 2;
        while ($userModel->where('username', $username)->first() !== null) {
            $ending = ' ' . $suffix++;
            $username = mb_substr($fullName, 0, 255 - mb_strlen($ending)) . $ending;
        }

        $user = $userModel->createNewUser([
            'username' => $username,
            'email' => $username,
            'password' => 'password123',
            'active' => true,
            'status' => 'active',
            'role_id' => $studentId,
        ]);
        if (! $userModel->save($user)) {
            return false;
        }

        $savedUser = $userModel->findByCredentials(['username' => $username]);
        if ($savedUser === null) {
            return false;
        }

        $savedUser->addGroup('student');

        return $username;
    }

    public function assignFaculty(int $classOfferingId)
    {
        $db = db_connect();
        $instructorId = (int) $this->request->getPost('instructor_id');
        $class = (new PortalData())->classOffering($classOfferingId);
        if ($class === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        if (! $this->validate([
            'instructor_id' => 'required|is_natural_no_zero|is_not_unique[instructors.instructor_id]',
        ])) {
            return redirect()->to(site_url('registrar/classes'))->with('error', 'Choose a valid instructor.');
        }

        $db->transStart();
        $db->table('class_offerings')
            ->where('class_offering_id', $classOfferingId)
            ->update(['instructor_id' => $instructorId]);
        $db->table('courses_enrollments')
            ->where('class_offering_id', $classOfferingId)
            ->update(['instructor_id' => $instructorId]);
        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->to(site_url('registrar/classes'))->with('error', 'Faculty assignment could not be saved.');
        }

        return redirect()->to(site_url('registrar/classes'))->with('message', 'Instructor assigned to the class.');
    }

    public function report(int $classOfferingId)
    {
        $portal = new PortalData();
        $class = $portal->classOffering($classOfferingId);
        if ($class === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return view('registrar/report', [
            'class'  => $class,
            'roster' => $portal->classRoster($classOfferingId),
        ]);
    }

    public function searchGrades()
    {
        $query = trim((string) $this->request->getGet('q'));
        $portal = new PortalData();

        return view('registrar/grades', [
            'query'    => $query,
            'students' => $query === '' ? [] : $portal->searchStudents($query),
            'programs' => $portal->programs(),
            'courses'  => $portal->courses(),
        ]);
    }

    public function studentReport(int $studentId)
    {
        $portal = new PortalData();
        $student = $portal->student($studentId);

        if ($student === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return view('registrar/student_report', [
            'student' => $student,
            'grades'  => $portal->studentGrades($studentId),
        ]);
    }

    public function programCourseReport()
    {
        $db = db_connect();
        $programId = (int) $this->request->getGet('program_id');
        $courseId = (int) $this->request->getGet('course_id');
        $program = $db->table('programs')->where('program_id', $programId)->get()->getRowArray();
        $course = $db->table('courses')->where('course_id', $courseId)->get()->getRowArray();

        if ($program === null || $course === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return view('registrar/program_course_report', [
            'program' => $program,
            'course'  => $course,
            'grades'  => (new PortalData())->programCourseGrades($programId, $courseId),
        ]);
    }
}
