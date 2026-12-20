<?= $this->extend('layouts/portal') ?>
<?= $this->section('title') ?>Registrar classes<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div><p class="eyebrow">ACADEMIC SCHEDULE</p><h1>Classes</h1><p class="muted">Create offerings and assign instructors.</p></div>
</div>
<section class="panel">
    <p class="eyebrow">NEW OFFERING</p><h2>Create a class offering</h2>
    <form method="post" action="<?= site_url('registrar/classes') ?>" class="form-stack registrar-small-form">
        <?= csrf_field() ?>
        <label for="course_id">Course</label>
        <select id="course_id" name="course_id" required><option value="">Select a course</option><?php foreach ($courses as $course): ?><option value="<?= esc((string) $course['course_id']) ?>"><?= esc($course['course_code'] . ' — ' . $course['course']) ?></option><?php endforeach; ?></select>
        <label for="section_id">Section</label>
        <select id="section_id" name="section_id" required><option value="">Select a section</option><?php foreach ($sections as $section): ?><option value="<?= esc((string) $section['section_id']) ?>"><?= esc($section['section']) ?></option><?php endforeach; ?></select>
        <label for="academic_year_id">Academic year and semester</label>
        <select id="academic_year_id" name="academic_year_id" required><option value="">Select an academic term</option><?php foreach ($academicYears as $year): ?><option value="<?= esc((string) $year['academic_id']) ?>"><?= esc($year['academic_year'] . ' · ' . $year['semester']) ?></option><?php endforeach; ?></select>
        <label for="instructor_id">Instructor (optional)</label>
        <select id="instructor_id" name="instructor_id"><option value="">Leave unassigned</option><?php foreach ($instructors as $instructor): ?><option value="<?= esc((string) $instructor['instructor_id']) ?>"><?= esc($instructor['first_name'] . ' ' . $instructor['last_name']) ?></option><?php endforeach; ?></select>
        <button class="button button-primary" type="submit">Create offering</button>
    </form>
</section>
<section class="panel">
    <p class="eyebrow">CURRENT SCHEDULE</p><h2>Class offerings</h2>
    <?php if ($classes === []): ?>
        <p class="empty-state">No class offerings yet.</p>
    <?php else: ?>
        <div class="table-wrap"><table>
            <thead><tr><th>Course</th><th>Section</th><th>Academic year</th><th>Instructor</th><th>Students</th><th>Assign faculty</th><th>Report</th></tr></thead>
            <tbody><?php foreach ($classes as $class): ?>
                <tr>
                    <td><strong><?= esc($class['course_code']) ?></strong><span class="table-sub"><?= esc($class['course']) ?></span></td>
                    <td><?= esc($class['section']) ?></td>
                    <td><?= esc($class['academic_year']) ?><span class="table-sub"><?= esc($class['semester']) ?></span></td>
                    <td><?= $class['instructor_id'] === null ? '<span class="muted">Unassigned</span>' : esc($class['instructor_first_name'] . ' ' . $class['instructor_last_name']) ?></td>
                    <td><?= esc((string) $class['student_count']) ?></td>
                    <td>
                        <form method="post" action="<?= site_url('registrar/classes/' . $class['class_offering_id'] . '/instructor') ?>" class="inline-form">
                            <?= csrf_field() ?>
                            <select name="instructor_id" aria-label="Instructor for <?= esc($class['course_code'] . ' ' . $class['section']) ?>" required><option value="">Select an instructor</option><?php foreach ($instructors as $instructor): ?><option value="<?= esc((string) $instructor['instructor_id']) ?>" <?= $class['instructor_id'] !== null && (int) $class['instructor_id'] === (int) $instructor['instructor_id'] ? 'selected' : '' ?>><?= esc($instructor['first_name'] . ' ' . $instructor['last_name']) ?></option><?php endforeach; ?></select>
                            <button class="button button-small button-secondary" type="submit">Save</button>
                        </form>
                    </td>
                    <td><a class="text-link" href="<?= site_url('registrar/classes/' . $class['class_offering_id'] . '/report') ?>">Print report</a></td>
                </tr>
            <?php endforeach; ?></tbody>
        </table></div>
    <?php endif; ?>
</section>
<?= $this->endSection() ?>
