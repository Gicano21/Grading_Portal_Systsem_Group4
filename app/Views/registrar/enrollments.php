<?= $this->extend('layouts/portal') ?>
<?= $this->section('title') ?>Registrar enrollments<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div><p class="eyebrow">STUDENT REGISTRATION</p><h1>Enrollments</h1><p class="muted">Enroll students in class offerings.</p></div>
</div>
<section class="panel">
    <p class="eyebrow">NEW ENROLLMENT</p><h2>Enroll a student</h2>
    <form method="post" action="<?= site_url('registrar/enrollments') ?>" class="form-grid registrar-enrollment-form">
        <?= csrf_field() ?>
        <div><label for="student_id">Student</label><select id="student_id" name="student_id" required><option value="">Select a student</option><?php foreach ($students as $student): ?><option value="<?= esc((string) $student['student_id']) ?>"><?= esc($student['last_name'] . ', ' . $student['first_name'] . ' · ' . $student['email']) ?></option><?php endforeach; ?></select></div>
        <div><label for="program_id">Program</label><select id="program_id" name="program_id" required><option value="">Select a program</option><?php foreach ($programs as $program): ?><option value="<?= esc((string) $program['program_id']) ?>" data-max-year-level="<?= strtoupper((string) $program['program_code']) === 'ACT' ? '2' : '4' ?>" <?= (string) old('program_id') === (string) $program['program_id'] ? 'selected' : '' ?>><?= esc($program['program_code'] . ' — ' . $program['program']) ?></option><?php endforeach; ?></select></div>
        <div><label for="year_level">Year level</label><input id="year_level" name="year_level" type="number" min="1" max="4" value="<?= esc((string) old('year_level', '1')) ?>" required><small id="year_level_help" class="muted">Choose a program to see its year limit.</small></div>
        <div><label for="class_offering_id">Class offering</label><select id="class_offering_id" name="class_offering_id" required><option value="">Select a class</option><?php foreach ($classes as $class): ?><option value="<?= esc((string) $class['class_offering_id']) ?>"><?= esc($class['course_code'] . ' · ' . $class['section'] . ' · ' . $class['academic_year']) ?></option><?php endforeach; ?></select></div>
        <div class="form-grid-action"><button class="button button-primary" type="submit">Enroll student</button></div>
    </form>
</section>
<script>
    const programSelect = document.getElementById('program_id');
    const yearLevelInput = document.getElementById('year_level');
    const yearLevelHelp = document.getElementById('year_level_help');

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
    };

    programSelect.addEventListener('change', updateYearLevelLimit);
    updateYearLevelLimit();
</script>
<?= $this->endSection() ?>
