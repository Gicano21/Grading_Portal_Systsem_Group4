<?php

use App\Database\Seeds\InitialData;
use App\Controllers\RegistrarController;
use App\Libraries\GradeService;
use App\Libraries\LoginAttemptLimiter;
use App\Libraries\PortalData;
use CodeIgniter\I18n\Time;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * @internal
 */
final class PortalWorkflowTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $namespace = null;
    protected $seed = InitialData::class;

    public function testMigrationsAndSeedCreateShieldUsersAndClassGrades(): void
    {
        $this->assertSame(5, $this->db->table('users')->countAllResults());
        $this->assertFalse($this->db->tableExists('accounts'));
        $this->assertTrue($this->db->tableExists('registrars'));
        $this->assertSame(2, $this->db->table('class_offerings')->countAllResults());
        $this->assertSame(2, $this->db->table('grades')->countAllResults());
    }

    public function testShieldUsersKeepTheirPasswordAndRoleMapping(): void
    {
        $user = model(\App\Models\UserModel::class)->findByCredentials([
            'username' => 'student1',
        ]);

        $this->assertNotNull($user);
        $this->assertSame(1, (int) $user->role_id);
        $this->assertTrue($user->inGroup('student'));
        $this->assertTrue(password_verify('student123', $user->password_hash));
    }

    public function testShieldUsernameSupportsFullStudentNames(): void
    {
        $username = 'Alexander Christopher Montgomery-Smith';
        $userModel = model(\App\Models\UserModel::class);
        $user = $userModel->createNewUser([
            'username' => $username,
            'email' => $username,
            'password' => 'password123',
            'active' => true,
            'status' => 'active',
            'role_id' => 999,
        ]);

        $this->assertTrue($userModel->save($user));
        $savedUser = $userModel->findByCredentials(['username' => $username]);
        $this->assertNotNull($savedUser);
        $this->assertSame($username, $savedUser->username);
        $this->assertTrue(password_verify('password123', $savedUser->password_hash));
    }

    public function testShieldAuthenticatesUsernameAndLoadsItsRoleGroup(): void
    {
        $result = auth()->attempt([
            'username' => 'student1',
            'password' => 'student123',
        ]);

        $this->assertTrue($result->isOK());
        $this->assertTrue(auth()->loggedIn());
        $this->assertTrue(auth()->user()->inGroup('student'));

        auth()->logout();
    }

    public function testLoginAttemptLimiterAllowsThreeTriesAfterEachThirtySecondLockout(): void
    {
        $table = setting('Auth.tables')['logins'];
        $now = Time::now();

        $this->db->table($table)->insert([
            'ip_address' => '203.0.113.10',
            'user_agent' => 'Portal test',
            'id_type'    => 'username',
            'identifier' => 'student1',
            'user_id'    => 1,
            'date'       => $now->toDateTimeString(),
            'success'    => 1,
        ]);

        foreach ([
            $now->subSeconds(901),
            $now,
            $now,
            $now,
            $now,
        ] as $date) {
            $this->db->table($table)->insert([
                'ip_address' => '203.0.113.10',
                'user_agent' => 'Portal test',
                'id_type'    => 'username',
                'identifier' => 'student1',
                'user_id'    => null,
                'date'       => $date->toDateTimeString(),
                'success'    => 0,
            ]);
        }

        $limiter = new LoginAttemptLimiter();

        $this->assertNull($limiter->lockoutExpiresAt('STUDENT1', '203.0.113.10'));
        $this->assertNull($limiter->lockoutExpiresAt('student2', '203.0.113.10'));

        $this->db->table($table)->insert([
            'ip_address' => '203.0.113.10',
            'user_agent' => 'Portal test',
            'id_type'    => 'username',
            'identifier' => 'student1',
            'user_id'    => null,
            'date'       => $now->toDateTimeString(),
            'success'    => 0,
        ]);

        $lockoutExpiresAt = $limiter->lockoutExpiresAt('Student1', '203.0.113.10');
        $this->assertNotNull($lockoutExpiresAt);
        $this->assertNull($limiter->lockoutExpiresAt('student1', '203.0.113.11'));
        $this->assertSame($lockoutExpiresAt, $limiter->lockoutExpiresAt('student1', '203.0.113.10'));

        $this->db->table($table)
            ->where('id_type', 'portal_lockout')
            ->where('ip_address', '203.0.113.10')
            ->where('identifier', 'student1')
            ->update(['date' => $now->subSeconds(31)->toDateTimeString()]);

        $this->assertNull($limiter->lockoutExpiresAt('student1', '203.0.113.10'));

        foreach (range(1, 2) as $attempt) {
            $this->db->table($table)->insert([
                'ip_address' => '203.0.113.10',
                'user_agent' => 'Portal test',
                'id_type'    => 'username',
                'identifier' => 'student1',
                'user_id'    => null,
                'date'       => $now->toDateTimeString(),
                'success'    => 0,
            ]);
        }

        $this->assertNull($limiter->lockoutExpiresAt('student1', '203.0.113.10'));

        $this->db->table($table)->insert([
            'ip_address' => '203.0.113.10',
            'user_agent' => 'Portal test',
            'id_type'    => 'username',
            'identifier' => 'student1',
            'user_id'    => null,
            'date'       => $now->toDateTimeString(),
            'success'    => 0,
        ]);

        $nextLockout = $limiter->lockoutExpiresAt('student1', '203.0.113.10');
        $this->assertNotNull($nextLockout);
        $this->assertSame($nextLockout, $limiter->lockoutExpiresAt('student1', '203.0.113.10'));
    }

    public function testRecentSecurityEventsIncludeFailedAttemptsAndLockouts(): void
    {
        $table = setting('Auth.tables')['logins'];
        $now = Time::now();

        $this->db->table($table)->insert([
            'ip_address' => '203.0.113.20',
            'user_agent' => 'Audit test',
            'id_type'    => 'username',
            'identifier' => 'audit-user',
            'user_id'    => null,
            'date'       => $now->toDateTimeString(),
            'success'    => 0,
        ]);
        $this->db->table($table)->insert([
            'ip_address' => '203.0.113.20',
            'user_agent' => 'Audit test',
            'id_type'    => 'portal_lockout',
            'identifier' => 'audit-user',
            'user_id'    => null,
            'date'       => $now->toDateTimeString(),
            'success'    => 0,
        ]);

        $events = (new LoginAttemptLimiter())->recentSecurityEvents();
        $matchingEvents = array_values(array_filter(
            $events,
            static fn(array $event): bool => $event['identifier'] === 'audit-user',
        ));

        $this->assertCount(2, $matchingEvents);
        $this->assertSame('portal_lockout', $matchingEvents[0]['id_type']);
        $this->assertSame('username', $matchingEvents[1]['id_type']);
    }

    public function testUserCanChangeAndRestoreTheirShieldPassword(): void
    {
        $userModel = model(\App\Models\UserModel::class);
        $user = $userModel->findByCredentials(['username' => 'student1']);
        $this->assertNotNull($user);

        try {
            $user->setPassword('PortalNewStrong!2026');
            $userModel->save($user);

            $updatedUser = $userModel->findByCredentials(['username' => 'student1']);
            $this->assertNotNull($updatedUser);
            $this->assertTrue(service('passwords')->verify('PortalNewStrong!2026', $updatedUser->password_hash));
        } finally {
            $user = $userModel->findByCredentials(['username' => 'student1']);
            $user->setPassword('student123');
            $userModel->save($user);
        }
    }

    public function testRegistrarGradeSearchAndProgramCourseReportAreScoped(): void
    {
        $portal = new PortalData();
        $students = $portal->searchStudents('John');
        $grades = $portal->programCourseGrades(1, 1);

        $this->assertCount(1, $students);
        $this->assertSame(1, (int) $students[0]['student_id']);
        $this->assertCount(1, $grades);
        $this->assertSame(1, (int) $grades[0]['student_id']);
        $this->assertSame(85, (int) $grades[0]['prelim']);
        $this->assertSame([], $portal->programCourseGrades(2, 1));
    }

    public function testProgramEnrollmentFindsAllCoursesForMatchingSectionAndYear(): void
    {
        $this->db->table('courses')->insert([
            'course_code' => 'CS102',
            'course' => 'Data Structures',
            'program_id' => 1,
        ]);
        $courseId = (int) $this->db->insertID();
        $this->db->table('class_offerings')->insert([
            'course_id' => $courseId,
            'section_id' => 1,
            'academic_year_id' => 1,
            'instructor_id' => 1,
        ]);

        $offerings = (new PortalData())->programClassOfferings(1, 1, 1);

        $this->assertCount(2, $offerings);
        $this->assertSame('CS101', $offerings[0]['course_code']);
        $this->assertSame('CS102', $offerings[1]['course_code']);
        $this->assertSame([], (new PortalData())->programClassOfferings(2, 1, 1));
    }

    public function testPendingAccountsCanBeCreatedAndInstructorAssignmentsSaved(): void
    {
        $userModel = model(\App\Models\UserModel::class);
        $pending = $userModel->createNewUser([
            'username' => 'pending-instructor',
            'email' => 'pending-instructor',
            'password' => 'InitialPassword!2026',
            'active' => false,
            'status' => 'pending',
            'role_id' => 1,
        ]);

        $this->assertTrue($userModel->save($pending));
        $saved = $userModel->findByCredentials(['username' => 'pending-instructor']);
        $this->assertNotNull($saved);
        $saved->addGroup('instructor');

        $this->db->table('instructor_assignments')->insert([
            'instructor_id' => 1,
            'program_id' => 1,
            'course_id' => 1,
        ]);

        $this->assertSame(1, (int) $saved->role_id);
        $this->assertFalse((bool) $saved->active);
        $this->assertSame('pending', (string) $saved->status);
        $this->assertSame(1, $this->db->table('instructor_assignments')->countAllResults());
        $this->assertContains('instructor', $saved->getGroups());
    }

    public function testRegistrarCanEnrollCourseWithoutInstructorAndAdminCanAssignItLater(): void
    {
        $this->db->table('courses')->insert([
            'course_code' => 'CS102',
            'course' => 'Data Structures',
            'program_id' => 1,
        ]);
        $courseId = (int) $this->db->insertID();

        $request = service('request');
        $post = [
            'enrollment_id' => '1',
            'course_ids' => [(string) $courseId],
        ];
        $request->setGlobal('post', $post);
        $request->setGlobal('request', $post);
        $controller = new RegistrarController();
        $controller->initController($request, service('response'), service('logger'));
        $controller->assignCourses();
        $this->assertNull(session()->getFlashdata('error'), (string) session()->getFlashdata('error'));

        $offering = $this->db->table('class_offerings')
            ->where('course_id', $courseId)
            ->where('section_id', 1)
            ->where('academic_year_id', 1)
            ->get()
            ->getRowArray();
        $this->assertNotNull($offering);
        $this->assertNull($offering['instructor_id']);
        $courseEnrollment = $this->db->table('courses_enrollments')
            ->where('course_id', $courseId)
            ->where('enrollment_id', 1)
            ->get()
            ->getRowArray();
        $this->assertNotNull($courseEnrollment);
        $this->assertNull($courseEnrollment['instructor_id']);

        $this->db->table('instructor_assignments')->insert([
            'instructor_id' => 1,
            'program_id' => 1,
            'course_id' => $courseId,
        ]);
        $portal = new PortalData();
        $this->assertNotNull($portal->classOffering((int) $offering['class_offering_id'], 1));
        $instructorCourses = $portal->instructorStudentCourses(1, 1, 1);
        $this->assertSame('CS102', $instructorCourses[0]['course_code']);
        $studentGrades = $portal->studentGrades(1);
        $unassignedCourse = array_values(array_filter(
            $studentGrades,
            static fn(array $grade): bool => $grade['course_code'] === 'CS102',
        ));
        $this->assertCount(1, $unassignedCourse);
        $this->assertNull($unassignedCourse[0]['instructor_first_name']);

        $this->db->table('class_offerings')->where('course_id', $courseId)->update(['instructor_id' => 1]);
        $this->db->table('courses_enrollments')->where('course_id', $courseId)->update(['instructor_id' => 1]);
    }

    public function testRegistrarCannotAssignCourseFromAnotherProgram(): void
    {
        $this->db->table('courses')->insert([
            'course_code' => 'IT201',
            'course' => 'Network Fundamentals',
            'program_id' => 2,
        ]);
        $courseId = (int) $this->db->insertID();

        $request = service('request');
        $post = [
            'enrollment_id' => '1',
            'course_ids' => [(string) $courseId],
            'instructors' => [$courseId => '1'],
        ];
        $request->setGlobal('post', $post);
        $request->setGlobal('request', $post);
        $controller = new RegistrarController();
        $controller->initController($request, service('response'), service('logger'));
        $controller->assignCourses();

        $this->assertSame(0, $this->db->table('class_offerings')
            ->where('course_id', $courseId)
            ->countAllResults());
        $this->assertSame(0, $this->db->table('courses_enrollments')
            ->where('course_id', $courseId)
            ->countAllResults());
    }

    public function testRegistrarCanCreateClassOfferingWithoutInstructor(): void
    {
        $request = service('request');
        $post = [
            'course_id' => '1',
            'section_id' => '1',
            'academic_year_id' => '2',
        ];
        $request->setGlobal('post', $post);
        $request->setGlobal('request', $post);
        $controller = new RegistrarController();
        $controller->initController($request, service('response'), service('logger'));
        $controller->createClass();

        $offering = $this->db->table('class_offerings')
            ->where('course_id', 1)
            ->where('section_id', 1)
            ->where('academic_year_id', 2)
            ->get()
            ->getRowArray();

        $this->assertNotNull($offering);
        $this->assertNull($offering['instructor_id']);
        $this->db->table('class_offerings')
            ->where('class_offering_id', $offering['class_offering_id'])
            ->update(['instructor_id' => 1]);
    }

    public function testStudentsOnlyReceiveTheirOwnClassGrades(): void
    {
        $portal = new PortalData();

        $this->assertCount(1, $portal->studentGrades(1));
        $this->assertCount(1, $portal->studentGrades(2));
    }

    public function testGradeUpdatesCalculateFinalAverageAndRejectOutOfRangeScores(): void
    {
        $service = new GradeService();
        $errors = $service->saveForOffering(1, [
            1 => [
                'prelim'   => '90',
                'midterm'  => '80',
                'pre_final'=> '85',
                'final'    => '95',
            ],
        ]);

        $this->assertSame([], $errors);
        $grade = $this->db->table('grades')->where('course_enrollment_id', 1)->get()->getRowArray();
        $this->assertEquals(87.5, (float) $grade['final_grade']);

        $errors = $service->saveForOffering(1, [
            1 => [
                'prelim'   => '101',
                'midterm'  => '80',
                'pre_final'=> '85',
                'final'    => '95',
            ],
        ]);

        $this->assertNotSame([], $errors);
        $unchangedGrade = $this->db->table('grades')->where('course_enrollment_id', 1)->get()->getRowArray();
        $this->assertEquals(87.5, (float) $unchangedGrade['final_grade']);
    }

    public function testGradeDeletionIsLimitedToTheOfferingRoster(): void
    {
        $service = new GradeService();

        $this->assertFalse($service->deleteForOffering(2, 1));
        $this->assertTrue($service->deleteForOffering(1, 1));
        $this->assertFalse($service->deleteForOffering(1, 1));

        $this->assertSame([], $service->saveForOffering(1, [
            1 => [
                'prelim'    => '90',
                'midterm'   => '80',
                'pre_final' => '85',
                'final'     => '95',
            ],
        ]));
    }
}
