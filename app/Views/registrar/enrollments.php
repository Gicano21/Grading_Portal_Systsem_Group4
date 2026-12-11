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
        <div><label for="program_id">Program</label><select id="program_id" name="program_id" required><option value="">Select a program</option><?php foreach ($programs as $program): ?><option value="<?= esc((string) $program['program_id']) ?>"><?= esc($program['program_code'] . ' — ' . $program['program']) ?></option><?php endforeach; ?></select></div>
        <div><label for="year_level">Year level</label><input id="year_level" name="year_level" type="number" min="1" max="10" value="1" required></div>
        <div><label for="class_offering_id">Class offering</label><select id="class_offering_id" name="class_offering_id" required><option value="">Select a class</option><?php foreach ($classes as $class): ?><option value="<?= esc((string) $class['class_offering_id']) ?>"><?= esc($class['course_code'] . ' · ' . $class['section'] . ' · ' . $class['academic_year']) ?></option><?php endforeach; ?></select></div>
        <div class="form-grid-action"><button class="button button-primary" type="submit">Enroll student</button></div>
    </form>
</section>
<?= $this->endSection() ?>
