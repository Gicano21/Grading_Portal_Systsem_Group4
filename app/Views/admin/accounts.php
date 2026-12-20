<?= $this->extend('layouts/portal') ?>
<?= $this->section('title') ?>Accounts<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div><p class="eyebrow">SYSTEM ADMINISTRATION</p><h1>Account Provisioning</h1><p class="muted">Create accounts and assign academic access.</p></div>
</div>

<section class="panel account-create-panel">
    <div class="panel-heading">
        <div><p class="eyebrow">NEW USER</p><h2>Create account</h2></div>
    </div>
    <form method="post" action="<?= site_url('admin/accounts') ?>" class="account-create-form">
        <?= csrf_field() ?>
        <div class="account-create-grid">
            <div class="account-create-details">
                <div class="account-field">
                    <label for="role">Account type</label>
                    <select id="role" name="role" required>
                        <option value="">Select account type</option>
                        <option value="student">Student</option>
                        <option value="instructor">Instructor</option>
                        <option value="registrar">Registrar</option>
                    </select>
                </div>
                <div id="student_role" class="account-field account-role-field">
                    <label for="student_id">Enrolled student</label>
                    <select id="student_id" name="student_role_id">
                        <option value="">Select student</option>
                        <?php foreach ($enrolledStudents as $student): ?>
                            <option value="<?= esc((string) $student['student_id']) ?>"><?= esc($student['last_name'] . ', ' . $student['first_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div id="instructor_role" class="account-field account-role-field" style="display:none">
                    <label for="instructor_id">Instructor</label>
                    <select id="instructor_id" name="instructor_role_id">
                        <option value="">Select instructor</option>
                        <?php foreach ($instructors as $instructor): ?>
                            <option value="<?= esc((string) $instructor['instructor_id']) ?>"><?= esc($instructor['last_name'] . ', ' . $instructor['first_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div id="registrar_role" class="account-field account-role-field" style="display:none">
                    <label for="registrar_id">Registrar</label>
                    <select id="registrar_id" name="registrar_role_id">
                        <option value="">Select registrar</option>
                        <?php foreach ($registrars as $registrar): ?>
                            <option value="<?= esc((string) $registrar['registrar_id']) ?>"><?= esc($registrar['last_name'] . ', ' . $registrar['first_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="account-credentials-card">
                <h3>Initial credentials</h3>
                <input type="hidden" id="role_id" name="role_id" value="">
                <div class="account-field">
                    <label for="account_username">Username</label>
                    <input id="account_username" name="username" maxlength="255" required autocomplete="username">
                </div>
                <div class="account-field">
                    <label for="account_password">Password</label>
                    <div class="password-input-group">
                        <input id="account_password" name="password" type="password" minlength="8" maxlength="255" required autocomplete="new-password">
                        <button type="button" class="password-toggle" data-password-toggle aria-controls="account_password" aria-label="Show password" aria-pressed="false">Show</button>
                    </div>
                </div>
                <label class="account-approval">
                    <input type="checkbox" name="approved" value="1">
                    <span><strong>Approve immediately</strong><small>Allow sign-in after creation</small></span>
                </label>
            </div>
        </div>
        <div class="record-form-actions"><button class="button button-primary" type="submit">Create account</button></div>
    </form>
</section>

<section class="panel">
    <div class="panel-heading"><div><p class="eyebrow">DIRECTORY</p><h2>Existing accounts</h2></div></div>
    <?php if ($accounts === []): ?>
        <p class="empty-state">No portal accounts have been provisioned.</p>
    <?php else: ?>
        <div class="table-wrap"><table class="account-table">
            <thead><tr><th>Username</th><th>Role</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($accounts as $account): ?>
                <?php $isPending = (string) $account['status'] === 'pending' || (int) $account['active'] === 0; ?>
                <tr>
                    <td><strong><?= esc((string) $account['username']) ?></strong></td>
                    <td><span class="role-chip"><?= esc(ucfirst((string) $account['group'])) ?></span></td>
                    <td><span class="status-chip <?= $isPending ? 'status-pending' : 'status-active' ?>"><?= $isPending ? 'Pending / inactive' : 'Approved / active' ?></span></td>
                    <td class="record-actions">
                        <?php if ($isPending): ?>
                            <form method="post" action="<?= site_url('admin/accounts/' . $account['id'] . '/approve') ?>">
                                <?= csrf_field() ?>
                                <button class="button button-small button-primary" type="submit">Approve</button>
                            </form>
                        <?php else: ?>
                            <form method="post" action="<?= site_url('admin/accounts/' . $account['id'] . '/deactivate') ?>">
                                <?= csrf_field() ?>
                                <button class="button button-small button-quiet" type="submit">Deactivate</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</section>

<section class="panel assignment-panel">
    <div class="panel-heading"><div><p class="eyebrow">COURSE ACCESS</p><h2>Student course assignments</h2></div></div>
    <form method="post" action="<?= site_url('admin/accounts/student-courses') ?>" class="student-course-form">
        <?= csrf_field() ?>
        <div class="assignment-toolbar">
            <div class="account-field">
                <label for="course_student_id">Student</label>
                <select id="course_student_id" name="student_id" required>
                    <option value="">Select student</option>
                    <?php foreach ($enrolledStudents as $student): ?>
                        <option value="<?= esc((string) $student['student_id']) ?>"><?= esc($student['last_name'] . ', ' . $student['first_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="course-assignment-grid">
            <?php foreach ($classOfferings as $offering): ?>
                <?php $courseCode = (string) $offering['course_code']; ?>
                <label class="course-assignment-card" data-offering-id="<?= esc((string) $offering['class_offering_id']) ?>">
                    <input type="checkbox" name="class_offering_ids[]" value="<?= esc((string) $offering['class_offering_id']) ?>">
                    <span>
                        <strong><?= esc($courseCode . ' — ' . $offering['course']) ?></strong>
                        <small><?= esc($offering['section'] . ' · ' . $offering['academic_year'] . ' · ' . $offering['semester']) ?></small>
                        <small>Instructor: <?= $offering['instructor_id'] === null ? 'Unassigned' : esc($offering['instructor_last_name'] . ', ' . $offering['instructor_first_name']) ?></small>
                    </span>
                </label>
            <?php endforeach; ?>
        </div>
        <?php if ($classOfferings === []): ?>
            <p class="empty-state">Create class offerings before assigning courses to students.</p>
        <?php endif; ?>
        <div class="record-form-actions"><button class="button button-primary" type="submit">Save student courses</button></div>
    </form>
</section>

<section class="panel assignment-panel">
    <div class="panel-heading"><div><p class="eyebrow">FACULTY ACCESS</p><h2>Instructor program and course assignments</h2></div></div>
    <?php $instructorAccounts = array_values(array_filter($accounts, static fn(array $account): bool => (string) $account['group'] === 'instructor')); ?>
    <?php if ($instructorAccounts === []): ?>
        <p class="empty-state">Create an instructor account to assign courses.</p>
    <?php endif; ?>
    <?php foreach ($instructorAccounts as $account): ?>
        <?php $selected = []; foreach ($assignments as $assignment): if ((int) $assignment['instructor_id'] === (int) $account['role_id']) $selected[] = (int) $assignment['course_id']; endforeach; ?>
        <form method="post" action="<?= site_url('admin/accounts/' . $account['id'] . '/assignments') ?>" class="instructor-assignment-card">
            <?= csrf_field() ?>
            <div class="assignment-card-heading"><h3><?= esc((string) $account['username']) ?></h3></div>
            <div class="course-assignment-grid">
                <?php foreach ($courses as $course): ?>
                    <label class="course-assignment-card">
                        <input type="checkbox" name="course_ids[]" value="<?= esc((string) $course['course_id']) ?>" <?= in_array((int) $course['course_id'], $selected, true) ? 'checked' : '' ?>>
                        <span><strong><?= esc($course['course_code'] . ' — ' . $course['course']) ?></strong></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <div class="record-form-actions"><button class="button button-secondary" type="submit">Save instructor courses</button></div>
        </form>
    <?php endforeach; ?>
</section>

<script>
    const roleSelect = document.getElementById('role');
    const roleId = document.getElementById('role_id');
    const studentRole = document.getElementById('student_role');
    const instructorRole = document.getElementById('instructor_role');
    const registrarRole = document.getElementById('registrar_role');
    const studentSelect = document.getElementById('student_id');
    const instructorSelect = document.getElementById('instructor_id');
    const registrarSelect = document.getElementById('registrar_id');
    roleSelect.addEventListener('change', () => {
        const role = roleSelect.value;
        studentRole.style.display = role === 'student' ? 'block' : 'none';
        instructorRole.style.display = role === 'instructor' ? 'block' : 'none';
        registrarRole.style.display = role === 'registrar' ? 'block' : 'none';
        roleId.value = role === 'student' ? studentSelect.value : role === 'instructor' ? instructorSelect.value : role === 'registrar' ? registrarSelect.value : '';
    });
    studentSelect.addEventListener('change', () => { roleId.value = studentSelect.value; });
    instructorSelect.addEventListener('change', () => { roleId.value = instructorSelect.value; });
    registrarSelect.addEventListener('change', () => { roleId.value = registrarSelect.value; });

    const studentCourseAssignments = <?= json_encode(array_map(static fn(array $row): array => [
        'student_id' => (int) $row['student_id'],
        'class_offering_id' => (int) $row['class_offering_id'],
    ], $studentCourseAssignments), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const courseStudentSelect = document.getElementById('course_student_id');
    const syncStudentCourses = () => {
        const studentId = Number(courseStudentSelect.value);
        document.querySelectorAll('[data-offering-id]').forEach((card) => {
            const offeringId = Number(card.dataset.offeringId);
            const checkbox = card.querySelector('input[type="checkbox"][name="class_offering_ids[]"]');
            if (checkbox) {
                checkbox.checked = studentCourseAssignments.some((assignment) =>
                    assignment.student_id === studentId && assignment.class_offering_id === offeringId
                );
            }
        });
    };
    courseStudentSelect.addEventListener('change', syncStudentCourses);
</script>
<?= $this->endSection() ?>
