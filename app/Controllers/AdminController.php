<?php

namespace App\Controllers;

use App\Libraries\PortalData;
use App\Libraries\LoginAttemptLimiter;
use App\Models\UserModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class AdminController extends BaseController
{
    private const RECORD_TYPES = [
        'students' => [
            'title'      => 'Students',
            'table'      => 'students',
            'primaryKey' => 'student_id',
            'sort'       => 'last_name',
            'fields'     => [
                'first_name' => ['label' => 'First name', 'type' => 'text', 'rules' => 'required|max_length[100]'],
                'last_name'  => ['label' => 'Last name', 'type' => 'text', 'rules' => 'required|max_length[100]'],
                'middle_name'=> ['label' => 'Middle name (optional)', 'type' => 'text', 'rules' => 'permit_empty|max_length[100]', 'optional' => true],
                'extension'  => ['label' => 'Name extension (optional)', 'type' => 'text', 'rules' => 'permit_empty|max_length[10]', 'optional' => true],
                'gender'     => ['label' => 'Gender', 'type' => 'select', 'rules' => 'required|in_list[Male,Female]', 'options' => ['Male', 'Female']],
                'age'        => ['label' => 'Age', 'type' => 'number', 'rules' => 'required|is_natural_no_zero|less_than_equal_to[120]'],
                'email'      => ['label' => 'Email', 'type' => 'email', 'rules' => 'required|valid_email|max_length[100]'],
            ],
        ],
        'instructors' => [
            'title'      => 'Instructors',
            'table'      => 'instructors',
            'primaryKey' => 'instructor_id',
            'sort'       => 'last_name',
            'fields'     => [
                'first_name' => ['label' => 'First name', 'type' => 'text', 'rules' => 'required|max_length[100]'],
                'last_name'  => ['label' => 'Last name', 'type' => 'text', 'rules' => 'required|max_length[100]'],
                'middle_name'=> ['label' => 'Middle name (optional)', 'type' => 'text', 'rules' => 'permit_empty|max_length[100]', 'optional' => true],
                'extension'  => ['label' => 'Name extension (optional)', 'type' => 'text', 'rules' => 'permit_empty|max_length[10]', 'optional' => true],
                'gender'     => ['label' => 'Gender', 'type' => 'select', 'rules' => 'required|in_list[Male,Female]', 'options' => ['Male', 'Female']],
                'age'        => ['label' => 'Age', 'type' => 'number', 'rules' => 'required|is_natural_no_zero|less_than_equal_to[120]'],
                'email'      => ['label' => 'Email', 'type' => 'email', 'rules' => 'required|valid_email|max_length[100]'],
            ],
        ],
        'registrars' => [
            'title'      => 'Registrars',
            'table'      => 'registrars',
            'primaryKey' => 'registrar_id',
            'sort'       => 'last_name',
            'fields'     => [
                'first_name' => ['label' => 'First name', 'type' => 'text', 'rules' => 'required|max_length[100]'],
                'last_name'  => ['label' => 'Last name', 'type' => 'text', 'rules' => 'required|max_length[100]'],
                'middle_name'=> ['label' => 'Middle name (optional)', 'type' => 'text', 'rules' => 'permit_empty|max_length[100]', 'optional' => true],
                'extension'  => ['label' => 'Name extension (optional)', 'type' => 'text', 'rules' => 'permit_empty|max_length[10]', 'optional' => true],
                'gender'     => ['label' => 'Gender', 'type' => 'select', 'rules' => 'required|in_list[Male,Female]', 'options' => ['Male', 'Female']],
                'age'        => ['label' => 'Age', 'type' => 'number', 'rules' => 'required|is_natural_no_zero|less_than_equal_to[120]'],
                'email'      => ['label' => 'Email', 'type' => 'email', 'rules' => 'required|valid_email|max_length[100]'],
            ],
        ],
        'programs' => [
            'title'      => 'Programs',
            'table'      => 'programs',
            'primaryKey' => 'program_id',
            'sort'       => 'program_code',
            'fields'     => [
                'program_code' => ['label' => 'Program code', 'type' => 'text', 'rules' => 'required|max_length[100]'],
                'program'      => ['label' => 'Program name', 'type' => 'text', 'rules' => 'required|max_length[100]'],
            ],
        ],
        'courses' => [
            'title'      => 'Courses',
            'table'      => 'courses',
            'primaryKey' => 'course_id',
            'sort'       => 'course_code',
            'fields'     => [
                'course_code' => ['label' => 'Course code', 'type' => 'text', 'rules' => 'required|max_length[100]'],
                'course'      => ['label' => 'Course name', 'type' => 'text', 'rules' => 'required|max_length[100]'],
                'program_id'  => ['label' => 'Program', 'type' => 'select', 'rules' => 'required|is_natural_no_zero|is_not_unique[programs.program_id]', 'options' => []],
            ],
        ],
    ];

    public function index()
    {
        $portal = new PortalData();

        return view('admin/index', [
            'stats' => $portal->dashboardStats(),
        ]);
    }

    public function audit()
    {
        $filters = [
            'date_from' => trim((string) $this->request->getGet('date_from')),
            'date_to' => trim((string) $this->request->getGet('date_to')),
            'username' => trim((string) $this->request->getGet('username')),
            'ip_address' => trim((string) $this->request->getGet('ip_address')),
        ];
        $events = (new LoginAttemptLimiter())->recentSecurityEvents(200, $filters);
        $now = time();
        $failedAttempts = 0;
        $lockouts = 0;
        $activeLockouts = 0;

        foreach ($events as $event) {
            if ($event['id_type'] === 'portal_lockout') {
                $lockouts++;

                if (strtotime((string) $event['date']) + LoginAttemptLimiter::LOCKOUT_SECONDS > $now) {
                    $activeLockouts++;
                }
            } else {
                $failedAttempts++;
            }
        }

        return view('admin/audit', [
            'events' => $events,
            'failedAttempts' => $failedAttempts,
            'lockouts' => $lockouts,
            'activeLockouts' => $activeLockouts,
            'filters' => $filters,
        ]);
    }

    public function accounts()
    {
        $db = db_connect();
        $enrolledStudents = $db->table('enrolments e')
            ->distinct()
            ->select('s.student_id, s.first_name, s.last_name, s.email')
            ->join('students s', 's.student_id = e.student_id')
            ->orderBy('s.last_name')
            ->orderBy('s.first_name')
            ->get()
            ->getResultArray();
        $instructors = $db->table('instructors')
            ->select('instructor_id, first_name, last_name, email')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get()
            ->getResultArray();
        $registrars = $db->table('registrars')
            ->select('registrar_id, first_name, last_name, email')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get()
            ->getResultArray();
        $accounts = $db->table('users u')
            ->distinct()
            ->select('u.id, u.username, u.active, u.status, u.role_id, gu.group')
            ->join('auth_groups_users gu', 'gu.user_id = u.id')
            ->whereIn('gu.group', ['student', 'instructor', 'registrar'])
            ->orderBy('gu.group')
            ->orderBy('u.username')
            ->get()
            ->getResultArray();
        $assignments = $db->table('instructor_assignments ia')
            ->select('ia.instructor_id, ia.program_id, ia.course_id')
            ->get()
            ->getResultArray();
        $classOfferings = $db->table('class_offerings co')
            ->select(
                'co.class_offering_id, co.course_id, co.section_id, co.academic_year_id, co.instructor_id, ' .
                'c.course_code, c.course, c.program_id, s.section, ay.academic_year, ay.semester, ' .
                'i.first_name AS instructor_first_name, i.last_name AS instructor_last_name',
            )
            ->join('courses c', 'c.course_id = co.course_id')
            ->join('sections s', 's.section_id = co.section_id')
            ->join('academic_years ay', 'ay.academic_id = co.academic_year_id')
            ->join('instructors i', 'i.instructor_id = co.instructor_id', 'left')
            ->orderBy('ay.academic_year', 'DESC')
            ->orderBy('c.course_code')
            ->get()
            ->getResultArray();
        $studentCourseAssignments = $db->table('courses_enrollments ce')
            ->select('e.student_id, ce.class_offering_id')
            ->join('enrolments e', 'e.enrollment_id = ce.enrollment_id')
            ->get()
            ->getResultArray();

        return view('admin/accounts', [
            'enrolledStudents' => $enrolledStudents,
            'instructors' => $instructors,
            'registrars' => $registrars,
            'accounts' => $accounts,
            'assignments' => $assignments,
            'classOfferings' => $classOfferings,
            'studentCourseAssignments' => $studentCourseAssignments,
            'programs' => (new PortalData())->programs(),
            'courses' => $db->table('courses')
                ->select('course_id, course_code, course, program_id')
                ->orderBy('course_code')
                ->get()
                ->getResultArray(),
        ]);
    }

    public function createAccount()
    {
        $role = strtolower(trim((string) $this->request->getPost('role')));
        $username = trim((string) $this->request->getPost('username'));
        $password = (string) $this->request->getPost('password');
        $roleId = (int) $this->request->getPost('role_id');
        $approved = $this->request->getPost('approved') === '1';

        if (! in_array($role, ['student', 'instructor', 'registrar'], true)) {
            return redirect()->to(site_url('admin/accounts'))->with('error', 'Choose a valid account role.');
        }
        if (! $this->validate([
            'username' => 'required|min_length[3]|max_length[255]',
            'password' => 'required|min_length[8]|max_length[255]',
        ])) {
            return redirect()->back()->withInput()
                ->with('error', 'Enter a username and an initial password of at least 8 characters.');
        }

        $db = db_connect();
        $userModel = model(UserModel::class);
        if ($userModel->where('username', $username)->first() !== null) {
            return redirect()->back()->withInput()->with('error', 'That username is already in use.');
        }

        if ($role === 'student') {
            if (! $db->table('enrolments')->where('student_id', $roleId)->countAllResults()) {
                return redirect()->back()->withInput()
                    ->with('error', 'Student accounts can only be created for enrolled students.');
            }
            $duplicate = $db->table('users u')
                ->join('auth_groups_users gu', 'gu.user_id = u.id')
                ->where('u.role_id', $roleId)
                ->where('gu.group', 'student')
                ->countAllResults();
            if ($duplicate > 0) {
                return redirect()->back()->withInput()->with('error', 'This student already has an account.');
            }
        }

        if ($role === 'instructor') {
            if (! $db->table('instructors')->where('instructor_id', $roleId)->countAllResults()) {
                return redirect()->back()->withInput()->with('error', 'Choose a valid instructor record.');
            }
            $duplicate = $db->table('users u')
                ->join('auth_groups_users gu', 'gu.user_id = u.id')
                ->where('u.role_id', $roleId)
                ->where('gu.group', 'instructor')
                ->countAllResults();
            if ($duplicate > 0) {
                return redirect()->back()->withInput()->with('error', 'This instructor already has an account.');
            }
        }

        if ($role === 'registrar') {
            if ($roleId > 0 && ! $db->table('registrars')->where('registrar_id', $roleId)->countAllResults()) {
                return redirect()->back()->withInput()->with('error', 'Choose a valid registrar record.');
            }
            if ($roleId > 0) {
                $duplicate = $db->table('users u')
                    ->join('auth_groups_users gu', 'gu.user_id = u.id')
                    ->where('u.role_id', $roleId)
                    ->where('gu.group', 'registrar')
                    ->countAllResults();
                if ($duplicate > 0) {
                    return redirect()->back()->withInput()->with('error', 'This registrar already has an account.');
                }
            }
        }

        $user = $userModel->createNewUser([
            'username' => $username,
            'email' => $username,
            'password' => $password,
            'active' => $approved,
            'status' => $approved ? 'active' : 'pending',
            'role_id' => $roleId > 0 ? $roleId : null,
        ]);
        if (! $userModel->save($user)) {
            return redirect()->back()->withInput()->with('error', 'The account could not be created.');
        }

        $savedUser = $userModel->findByCredentials(['username' => $username]);
        if ($savedUser === null) {
            return redirect()->back()->withInput()->with('error', 'The account was created but could not be loaded.');
        }
        $savedUser->addGroup($role);

        $message = $approved
            ? 'Account created and approved.'
            : 'Account created as pending approval.';

        return redirect()->to(site_url('admin/accounts'))->with('message', $message);
    }

    public function assignStudentCourses()
    {
        $studentId = (int) $this->request->getPost('student_id');
        $classOfferingIds = $this->request->getPost('class_offering_ids');
        $classOfferingIds = is_array($classOfferingIds) ? array_map('intval', $classOfferingIds) : [];

        $db = db_connect();
        if (! $db->table('students')->where('student_id', $studentId)->countAllResults()) {
            return redirect()->to(site_url('admin/accounts'))->with('error', 'Choose a valid student.');
        }

        $db->transStart();
        $added = 0;
        foreach (array_unique($classOfferingIds) as $classOfferingId) {
            $class = $db->table('class_offerings co')
                ->select('co.*, c.program_id')
                ->join('courses c', 'c.course_id = co.course_id')
                ->where('co.class_offering_id', $classOfferingId)
                ->get()
                ->getRowArray();
            if ($class === null || (int) $class['program_id'] === 0) {
                continue;
            }

            $enrollment = $db->table('enrolments')
                ->where('student_id', $studentId)
                ->where('program_id', (int) $class['program_id'])
                ->where('academic_year_id', (int) $class['academic_year_id'])
                ->where('section_id', (int) $class['section_id'])
                ->get()
                ->getRowArray();

            if ($enrollment === null) {
                $db->table('enrolments')->insert([
                    'student_id' => $studentId,
                    'program_id' => (int) $class['program_id'],
                    'year_level' => 1,
                    'academic_year_id' => (int) $class['academic_year_id'],
                    'section_id' => (int) $class['section_id'],
                ]);
                $enrollmentId = (int) $db->insertID();
            } else {
                $enrollmentId = (int) $enrollment['enrollment_id'];
            }

            $exists = $db->table('courses_enrollments')
                ->where('enrollment_id', $enrollmentId)
                ->where('class_offering_id', $classOfferingId)
                ->countAllResults();
            if ($exists > 0) {
                continue;
            }

            $db->table('courses_enrollments')->insert([
                'course_id' => (int) $class['course_id'],
                'enrollment_id' => $enrollmentId,
                'instructor_id' => $class['instructor_id'] === null ? null : (int) $class['instructor_id'],
                'class_offering_id' => $classOfferingId,
            ]);
            $added++;
        }
        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->to(site_url('admin/accounts'))->with('error', 'Student course assignments could not be saved.');
        }

        return redirect()->to(site_url('admin/accounts'))->with(
            'message',
            $added > 0 ? $added . ' course assignment(s) saved.' : 'No new course assignments were added.',
        );
    }

    public function approveAccount(int $userId)
    {
        $userModel = model(UserModel::class);
        $user = $userModel->find($userId);
        if ($user === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        if (! $user->inGroup('student', 'instructor', 'registrar')) {
            throw PageNotFoundException::forPageNotFound();
        }

        $user->active = true;
        $user->status = 'active';
        if (! $userModel->save($user)) {
            return redirect()->to(site_url('admin/accounts'))->with('error', 'The account could not be approved.');
        }

        return redirect()->to(site_url('admin/accounts'))->with('message', 'Account approved.');
    }

    public function deactivateAccount(int $userId)
    {
        $userModel = model(UserModel::class);
        $user = $userModel->find($userId);
        if ($user === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $user->active = false;
        $user->status = 'pending';
        if (! $userModel->save($user)) {
            return redirect()->to(site_url('admin/accounts'))->with('error', 'The account could not be deactivated.');
        }

        return redirect()->to(site_url('admin/accounts'))->with('message', 'Account deactivated.');
    }

    public function updateInstructorAssignments(int $userId)
    {
        $userModel = model(UserModel::class);
        $user = $userModel->find($userId);
        if ($user === null || ! $user->inGroup('instructor') || $user->role_id === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $courseIds = $this->request->getPost('course_ids');
        $courseIds = is_array($courseIds) ? array_map('intval', $courseIds) : [];
        $db = db_connect();
        $db->transStart();
        $db->table('instructor_assignments')->where('instructor_id', (int) $user->role_id)->delete();

        foreach (array_unique($courseIds) as $courseId) {
            $course = $db->table('courses')
                ->select('course_id, program_id')
                ->where('course_id', $courseId)
                ->get()
                ->getRowArray();
            if ($course === null || (int) $course['program_id'] === 0) {
                continue;
            }
            $db->table('instructor_assignments')->insert([
                'instructor_id' => (int) $user->role_id,
                'program_id' => (int) $course['program_id'],
                'course_id' => (int) $course['course_id'],
            ]);
        }
        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->to(site_url('admin/accounts'))->with('error', 'Instructor assignments could not be saved.');
        }

        return redirect()->to(site_url('admin/accounts'))->with('message', 'Instructor programs and courses updated.');
    }

    public function records(string $entity)
    {
        $config = $this->recordType($entity);
        $builder = db_connect()->table($config['table']);
        if ($entity === 'courses') {
            $builder->select('courses.*, programs.program_code, programs.program')
                ->join('programs', 'programs.program_id = courses.program_id', 'left');
        }
        $records = $builder
            ->orderBy($config['sort'])
            ->get()
            ->getResultArray();
        $config = $this->withRecordOptions($entity, $config);

        return view('admin/records', [
            'entity'  => $entity,
            'config'  => $config,
            'records' => $records,
        ]);
    }

    public function createRecord(string $entity)
    {
        return $this->saveRecord($entity);
    }

    public function editRecord(string $entity, int $id)
    {
        $config = $this->recordType($entity);
        $config = $this->withRecordOptions($entity, $config);
        $record = db_connect()->table($config['table'])
            ->where($config['primaryKey'], $id)
            ->get()
            ->getRowArray();

        if ($record === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return view('admin/record_form', [
            'entity' => $entity,
            'config' => $config,
            'record' => $record,
        ]);
    }

    public function updateRecord(string $entity, int $id)
    {
        return $this->saveRecord($entity, $id);
    }

    public function deleteRecord(string $entity, int $id)
    {
        $config = $this->recordType($entity);
        $db = db_connect();
        $record = $db->table($config['table'])
            ->where($config['primaryKey'], $id)
            ->get()
            ->getRowArray();

        if ($record === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        if ($this->recordHasDependents($entity, $id)) {
            return redirect()->to(site_url('admin/records/' . $entity))
                ->with('error', 'This record is in use and cannot be deleted.');
        }

        if (! $db->table($config['table'])->where($config['primaryKey'], $id)->delete()) {
            return redirect()->to(site_url('admin/records/' . $entity))
                ->with('error', 'The record could not be deleted.');
        }

        return redirect()->to(site_url('admin/records/' . $entity))
            ->with('message', 'Record deleted.');
    }

    private function saveRecord(string $entity, ?int $id = null)
    {
        $config = $this->recordType($entity);
        $rules = [];
        $data = [];
        $accountUsername = trim((string) $this->request->getPost('account_username'));
        $accountPassword = (string) $this->request->getPost('account_password');
        $accountApproved = $this->request->getPost('account_approved') === '1';

        foreach ($config['fields'] as $name => $field) {
            $rules[$name] = $field['rules'];
            $value = $this->request->getPost($name);

            if ($value !== null && ! is_scalar($value)) {
                return redirect()->back()->with('error', 'Please submit valid record details.');
            }

            $value = trim((string) ($value ?? ''));
            $data[$name] = $field['type'] === 'number'
                ? (int) $value
                : ($value === '' ? null : $value);
        }

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()
                ->with('error', 'Please correct the highlighted record details.');
        }

        if ($id === null && in_array($entity, ['students', 'instructors', 'registrars'], true)) {
            if (strlen($accountUsername) < 3 || strlen($accountUsername) > 30 || strlen($accountPassword) < 8) {
                return redirect()->back()->withInput()
                    ->with('error', 'Provide an initial account username and a password of at least 8 characters.');
            }
            if (model(UserModel::class)->where('username', $accountUsername)->first() !== null) {
                return redirect()->back()->withInput()
                    ->with('error', 'That account username is already in use.');
            }
        }

        $db = db_connect();
        foreach (['program_code', 'course_code'] as $uniqueField) {
            if (! array_key_exists($uniqueField, $data)) {
                continue;
            }

            $query = $db->table($config['table'])->where($uniqueField, $data[$uniqueField]);
            if ($id !== null) {
                $query->where($config['primaryKey'] . ' !=', $id);
            }

            if ($query->countAllResults() > 0) {
                return redirect()->back()->withInput()
                    ->with('error', 'That code is already in use.');
            }
        }

        $db->transStart();
        if ($id === null) {
            $saved = $db->table($config['table'])->insert($data);
            $savedId = $saved ? (int) $db->insertID() : null;
            if ($savedId !== null && in_array($entity, ['students', 'instructors', 'registrars'], true)) {
                $role = match ($entity) {
                    'students' => 'student',
                    'instructors' => 'instructor',
                    'registrars' => 'registrar',
                };
                $saved = $this->createRecordAccount(
                    $role,
                    $savedId,
                    $accountUsername,
                    $accountPassword,
                    $accountApproved,
                );
            }
        } else {
            $saved = $db->table($config['table'])
                ->where($config['primaryKey'], $id)
                ->update($data);
        }
        $db->transComplete();

        if (! $saved || ! $db->transStatus()) {
            return redirect()->back()->withInput()
                ->with('error', 'The record could not be saved.');
        }

        return redirect()->to(site_url('admin/records/' . $entity))
            ->with('message', $id === null ? 'Record created.' : 'Record updated.');
    }

    private function createRecordAccount(
        string $role,
        int $roleId,
        string $username,
        string $password,
        bool $approved,
    ): bool {
        $userModel = model(UserModel::class);
        $user = $userModel->createNewUser([
            'username' => $username,
            'email' => $username,
            'password' => $password,
            'active' => $approved,
            'status' => $approved ? 'active' : 'pending',
            'role_id' => $roleId,
        ]);

        if (! $userModel->save($user)) {
            return false;
        }

        $savedUser = $userModel->findByCredentials(['username' => $username]);
        if ($savedUser === null) {
            return false;
        }

        $savedUser->addGroup($role);

        return true;
    }

    private function recordHasDependents(string $entity, int $id): bool
    {
        $db = db_connect();

        if ($entity === 'students') {
            $hasStudentRecords = $db->table('enrolments')->where('student_id', $id)->countAllResults() > 0
                || $db->table('grades')->where('student_id', $id)->countAllResults() > 0;
            $hasStudentAccount = $db->table('users u')
                ->join('auth_groups_users gu', 'gu.user_id = u.id')
                ->where('u.role_id', $id)
                ->where('gu.group', 'student')
                ->countAllResults() > 0;

            return $hasStudentRecords || $hasStudentAccount;
        }

        if ($entity === 'instructors') {
            $hasAssignedClasses = $db->table('class_offerings')->where('instructor_id', $id)->countAllResults() > 0
                || $db->table('courses_enrollments')->where('instructor_id', $id)->countAllResults() > 0;
            $hasInstructorAccount = $db->table('users u')
                ->join('auth_groups_users gu', 'gu.user_id = u.id')
                ->where('u.role_id', $id)
                ->where('gu.group', 'instructor')
                ->countAllResults() > 0;

            return $hasAssignedClasses || $hasInstructorAccount;
        }

        if ($entity === 'registrars') {
            return $db->table('users u')
                ->join('auth_groups_users gu', 'gu.user_id = u.id')
                ->where('u.role_id', $id)
                ->where('gu.group', 'registrar')
                ->countAllResults() > 0;
        }

        $references = [
            'programs' => [
                ['table' => 'enrolments', 'column' => 'program_id'],
            ],
            'courses'  => [
                ['table' => 'class_offerings', 'column' => 'course_id'],
                ['table' => 'courses_enrollments', 'column' => 'course_id'],
            ],
        ];

        foreach ($references[$entity] as $reference) {
            if ($db->table($reference['table'])->where($reference['column'], $id)->countAllResults() > 0) {
                return true;
            }
        }

        return false;
    }

    private function recordType(string $entity): array
    {
        if (! isset(self::RECORD_TYPES[$entity])) {
            throw PageNotFoundException::forPageNotFound();
        }

        return self::RECORD_TYPES[$entity];
    }

    private function withRecordOptions(string $entity, array $config): array
    {
        if ($entity !== 'courses') {
            return $config;
        }

        $programs = db_connect()->table('programs')
            ->select('program_id, program_code, program')
            ->orderBy('program_code')
            ->get()
            ->getResultArray();

        $config['fields']['program_id']['options'] = array_map(
            static fn (array $program): array => [
                'value' => (string) $program['program_id'],
                'label' => $program['program_code'] . ' — ' . $program['program'],
            ],
            $programs,
        );

        return $config;
    }
}
