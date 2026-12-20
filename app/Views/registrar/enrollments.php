<?= $this->extend('layouts/portal') ?>
<?= $this->section('title') ?>Registrar enrollments<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div><p class="eyebrow">STUDENT REGISTRATION</p><h1>Enrollments</h1><p class="muted">Enroll students in class offerings.</p></div>
</div>
<section class="panel">
    <p class="eyebrow">NEW ENROLLMENT</p><h2>Enroll a student</h2>
    <form method="post" action="<?= site_url('registrar/enrollments') ?>" class="registrar-enrollment-form">
        <?= csrf_field() ?>
        <div class="enrollment-form-grid">
            <section class="enrollment-step">
                <h3><span>1</span> Student information</h3>
                <div class="account-field">
                    <label for="student_mode">Student record</label>
                    <select id="student_mode" name="student_mode" required>
                        <option value="existing" <?= old('student_mode', 'existing') === 'existing' ? 'selected' : '' ?>>Select an existing student</option>
                        <option value="new" <?= old('student_mode') === 'new' ? 'selected' : '' ?>>Add a new student</option>
                    </select>
                </div>
                <div id="existing_student_fields" class="account-field">
                    <label for="student_id">Existing student</label>
                    <select id="student_id" name="student_id" required>
                        <option value="">Select a student</option>
                        <?php foreach ($students as $student): ?>
                            <option value="<?= esc((string) $student['student_id']) ?>" <?= (string) old('student_id') === (string) $student['student_id'] ? 'selected' : '' ?>><?= esc($student['last_name'] . ', ' . $student['first_name'] . ' · ' . $student['email']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div id="new_student_fields" class="new-student-fields" hidden>
                    <div class="student-name-grid">
                        <div class="account-field"><label for="first_name">First name</label><input id="first_name" name="first_name" maxlength="100" value="<?= esc((string) old('first_name')) ?>"></div>
                        <div class="account-field"><label for="last_name">Last name</label><input id="last_name" name="last_name" maxlength="100" value="<?= esc((string) old('last_name')) ?>"></div>
                        <div class="account-field"><label for="middle_name">Middle name</label><input id="middle_name" name="middle_name" maxlength="100" value="<?= esc((string) old('middle_name')) ?>"></div>
                        <div class="account-field"><label for="extension">Name extension</label><input id="extension" name="extension" maxlength="10" value="<?= esc((string) old('extension')) ?>" placeholder="Jr., III"></div>
                        <div class="account-field"><label for="gender">Gender</label><select id="gender" name="gender"><option value="">Select gender</option><option value="Male" <?= old('gender') === 'Male' ? 'selected' : '' ?>>Male</option><option value="Female" <?= old('gender') === 'Female' ? 'selected' : '' ?>>Female</option></select></div>
                        <div class="account-field"><label for="age">Age</label><input id="age" name="age" type="number" min="1" max="120" value="<?= esc((string) old('age')) ?>"></div>
                        <div class="account-field student-email-field"><label for="email">Email</label><input id="email" name="email" type="email" maxlength="100" value="<?= esc((string) old('email')) ?>"></div>
                    </div>
                    <div class="student-account-note">
                        <strong>Student sign-in details</strong>
                        <span>Username will use the student’s full name. Initial password: <code>password123</code>. Give these details to the student and have them change the password after signing in.</span>
                        <span id="student_username_preview" class="muted"></span>
                    </div>
                </div>
            </section>
            <section class="enrollment-step">
                <h3><span>2</span> Program and courses</h3>
                <div class="account-field">
                    <label for="program_id">Program</label>
                    <select id="program_id" name="program_id" required>
                        <option value="">Select a program</option>
                        <?php foreach ($programs as $program): ?>
                            <option value="<?= esc((string) $program['program_id']) ?>" data-max-year-level="<?= strtoupper((string) $program['program_code']) === 'ACT' ? '2' : '4' ?>" <?= (string) old('program_id') === (string) $program['program_id'] ? 'selected' : '' ?>><?= esc($program['program_code'] . ' — ' . $program['program']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="account-field">
                    <label for="year_level">Year level</label>
                    <input id="year_level" name="year_level" type="number" min="1" max="4" value="<?= esc((string) old('year_level', '1')) ?>" required>
                    <small id="year_level_help" class="muted">Choose a program to see its year limit.</small>
                </div>
                <div class="account-field">
                    <label for="class_offering_id">Section / academic year</label>
                    <select id="class_offering_id" name="class_offering_id" required>
                        <option value="">Select a section and academic year</option>
                        <?php
                        $enrollmentChoices = [];
                        $oldClassOfferingId = (string) old('class_offering_id');
                        foreach ($classes as $class) {
                            $choiceKey = $class['program_id'] . ':' . $class['section'] . ':' . $class['academic_year'];
                            if (! isset($enrollmentChoices[$choiceKey]) || $oldClassOfferingId === (string) $class['class_offering_id']) {
                                $enrollmentChoices[$choiceKey] = $class;
                            }
                        }
                        ?>
                        <?php foreach ($enrollmentChoices as $class): ?>
                            <option value="<?= esc((string) $class['class_offering_id']) ?>" data-program-id="<?= esc((string) $class['program_id']) ?>" <?= (string) old('class_offering_id') === (string) $class['class_offering_id'] ? 'selected' : '' ?>><?= esc($class['section'] . ' · ' . $class['academic_year']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small class="muted">All courses offered for this program, section, and academic year will be assigned.</small>
                </div>
                <div class="enrollment-submit">
                    <button class="button button-primary" type="submit">Create student and enroll</button>
                </div>
            </section>
        </div>
    </form>
</section>
<section class="panel assignment-panel">
    <p class="eyebrow">COURSE MANAGEMENT</p>
    <h2>Add courses to an enrolled student</h2>
    <p class="muted">Choose a student enrollment and select courses from that student’s program. Courses can be enrolled before an instructor is assigned.</p>
    <?php if ($studentEnrollments === []): ?>
        <p class="empty-state">Enroll a student first to add courses to their enrollment.</p>
    <?php elseif ($catalogCourses === []): ?>
        <p class="empty-state">Add courses to a program before assigning them to students.</p>
    <?php else: ?>
        <form method="post" action="<?= site_url('registrar/enrollments/courses') ?>" class="student-course-assignment-form">
            <?= csrf_field() ?>
            <div class="account-field student-enrollment-selector">
                <label for="course_enrollment_id">Student enrollment</label>
                <select id="course_enrollment_id" name="enrollment_id" required>
                    <option value="">Select a student and enrollment</option>
                    <?php foreach ($studentEnrollments as $enrollment): ?>
                        <option
                            value="<?= esc((string) $enrollment['enrollment_id']) ?>"
                            data-program-id="<?= esc((string) $enrollment['program_id']) ?>"
                            data-section-id="<?= esc((string) $enrollment['section_id']) ?>"
                            data-academic-year-id="<?= esc((string) $enrollment['academic_year_id']) ?>"
                        ><?= esc($enrollment['last_name'] . ', ' . $enrollment['first_name'] . ' · ' . $enrollment['program_code'] . $enrollment['year_level'] . ' · ' . $enrollment['section'] . ' · ' . $enrollment['academic_year'] . ' ' . $enrollment['semester']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div id="course_enrollment_prompt" class="assignment-prompt">Select an enrollment to see courses for its program and class.</div>
            <div id="student_course_options" class="course-assignment-grid">
                <?php foreach ($catalogCourses as $course): ?>
                    <?php
                    $assignedEnrollmentIds = [];
                    foreach ($enrolledCourses as $enrolledCourse) {
                        if ((int) $enrolledCourse['course_id'] === (int) $course['course_id']) {
                            $assignedEnrollmentIds[] = (int) $enrolledCourse['enrollment_id'];
                        }
                    }
                    ?>
                    <div
                        class="course-assignment-card"
                        data-course-id="<?= esc((string) $course['course_id']) ?>"
                        data-program-id="<?= esc((string) $course['program_id']) ?>"
                        data-enrollment-ids="<?= esc(implode(',', $assignedEnrollmentIds)) ?>"
                        hidden
                    >
                        <input type="checkbox" id="assign_course_<?= esc((string) $course['course_id']) ?>" name="course_ids[]" value="<?= esc((string) $course['course_id']) ?>">
                        <span>
                            <label for="assign_course_<?= esc((string) $course['course_id']) ?>"><strong><?= esc($course['course_code'] . ' — ' . $course['course']) ?></strong></label>
                            <small class="course-instructor-current"></small>
                            <small class="course-needs-offering" hidden>A class offering will be created; an administrator can assign its instructor later.</small>
                            <small class="assignment-existing" hidden>Already assigned</small>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
            <p id="no_matching_courses" class="empty-state" hidden>No catalog courses belong to this student’s program.</p>
            <p id="all_courses_assigned" class="empty-state" hidden>All courses for this program are already assigned to this enrollment.</p>
            <div class="record-form-actions">
                <button id="add_student_courses" class="button button-primary" type="submit" disabled>Add selected courses</button>
            </div>
        </form>
    <?php endif; ?>
</section>
<script>
    const studentMode = document.getElementById('student_mode');
    const existingStudentFields = document.getElementById('existing_student_fields');
    const newStudentFields = document.getElementById('new_student_fields');
    const existingStudentSelect = document.getElementById('student_id');
    const newStudentInputs = newStudentFields.querySelectorAll('input, select');
    const toggleStudentMode = () => {
        const isNew = studentMode.value === 'new';
        existingStudentFields.hidden = isNew;
        existingStudentSelect.disabled = isNew;
        existingStudentSelect.required = !isNew;
        newStudentFields.hidden = !isNew;
        newStudentInputs.forEach((input) => {
            input.disabled = !isNew;
            input.required = isNew && ['first_name', 'last_name', 'gender', 'age', 'email'].includes(input.name);
        });
    };

    const programSelect = document.getElementById('program_id');
    const yearLevelInput = document.getElementById('year_level');
    const yearLevelHelp = document.getElementById('year_level_help');
    const classOfferingSelect = document.getElementById('class_offering_id');
    const classOfferingOptions = Array.from(classOfferingSelect.options).slice(1);

    const updateYearLevelLimit = () => {
        const selectedProgram = programSelect.options[programSelect.selectedIndex];
        const maximumYearLevel = selectedProgram ? Number(selectedProgram.dataset.maxYearLevel || 4) : 4;
        yearLevelInput.max = String(maximumYearLevel);
        yearLevelInput.setAttribute('aria-describedby', 'year_level_help');
        yearLevelHelp.textContent = selectedProgram && selectedProgram.value
            ? `Year level must be between 1 and ${maximumYearLevel} for this program.`
            : 'Choose a program to see its year limit.';

        if (Number(yearLevelInput.value) > maximumYearLevel) {
            yearLevelInput.value = String(maximumYearLevel);
        }

        const selectedOffering = classOfferingSelect.value;
        classOfferingOptions.forEach((option) => {
            option.hidden = Boolean(programSelect.value) && option.dataset.programId !== programSelect.value;
        });
        if (selectedOffering && classOfferingSelect.selectedOptions[0].hidden) {
            classOfferingSelect.value = '';
        }
    };

    const updateStudentUsernamePreview = () => {
        const fullName = [
            document.getElementById('first_name').value,
            document.getElementById('middle_name').value,
            document.getElementById('last_name').value,
            document.getElementById('extension').value,
        ].map((part) => part.trim()).filter(Boolean).join(' ');
        document.getElementById('student_username_preview').textContent = fullName
            ? `Username: ${fullName}`
            : 'Username preview will appear here as you enter the student name.';
    };

    studentMode.addEventListener('change', toggleStudentMode);
    toggleStudentMode();
    programSelect.addEventListener('change', updateYearLevelLimit);
    updateYearLevelLimit();
    ['first_name', 'middle_name', 'last_name', 'extension'].forEach((id) => {
        document.getElementById(id).addEventListener('input', updateStudentUsernamePreview);
    });
    updateStudentUsernamePreview();

    const courseEnrollmentSelect = document.getElementById('course_enrollment_id');
    if (courseEnrollmentSelect) {
        const courseCards = Array.from(document.querySelectorAll('#student_course_options .course-assignment-card'));
        const classOfferings = <?= json_encode($classOfferings, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        const enrollmentPrompt = document.getElementById('course_enrollment_prompt');
        const noMatchingCourses = document.getElementById('no_matching_courses');
        const allCoursesAssigned = document.getElementById('all_courses_assigned');
        const addCoursesButton = document.getElementById('add_student_courses');
        const updateStudentCourseOptions = (resetSelection = false) => {
            const selectedEnrollment = courseEnrollmentSelect.selectedOptions[0];
            const selectedProgram = selectedEnrollment?.dataset.programId;
            const selectedSection = selectedEnrollment?.dataset.sectionId;
            const selectedYear = selectedEnrollment?.dataset.academicYearId;
            let visibleCount = 0;
            let availableCount = 0;
            let selectedCount = 0;

            courseCards.forEach((card) => {
                const matches = Boolean(selectedProgram)
                    && card.dataset.programId === selectedProgram;
                const checkbox = card.querySelector('input[type="checkbox"]');
                const alreadyAssigned = matches
                    && card.dataset.enrollmentIds.split(',').includes(String(selectedEnrollment.value));
                const offering = matches && classOfferings.find((item) =>
                    Number(item.course_id) === Number(card.dataset.courseId)
                    && Number(item.section_id) === Number(selectedSection)
                    && Number(item.academic_year_id) === Number(selectedYear)
                );
                const currentInstructor = card.querySelector('.course-instructor-current');
                const needsOffering = card.querySelector('.course-needs-offering');

                card.hidden = !matches;
                if (resetSelection) {
                    checkbox.checked = alreadyAssigned;
                }
                checkbox.disabled = alreadyAssigned;
                card.querySelector('.assignment-existing').hidden = !alreadyAssigned;
                currentInstructor.textContent = offering
                    ? offering.instructor_id
                        ? `Instructor: ${offering.instructor_last_name}, ${offering.instructor_first_name}`
                        : 'Instructor: Unassigned'
                    : '';
                currentInstructor.hidden = !offering;
                needsOffering.hidden = !matches || Boolean(offering) || alreadyAssigned;
                if (matches) {
                    visibleCount++;
                    if (!alreadyAssigned) {
                        availableCount++;
                        selectedCount += checkbox.checked ? 1 : 0;
                    }
                }
            });

            enrollmentPrompt.hidden = Boolean(selectedProgram);
            noMatchingCourses.hidden = !selectedProgram || visibleCount > 0;
            allCoursesAssigned.hidden = !selectedProgram || visibleCount === 0 || availableCount > 0;
            addCoursesButton.disabled = availableCount === 0 || selectedCount === 0;
        };

        courseEnrollmentSelect.addEventListener('change', () => updateStudentCourseOptions(true));
        courseCards.forEach((card) => {
            card.querySelector('input[type="checkbox"]').addEventListener('change', () => updateStudentCourseOptions());
        });
        updateStudentCourseOptions(true);
    }
</script>
<?= $this->endSection() ?>
