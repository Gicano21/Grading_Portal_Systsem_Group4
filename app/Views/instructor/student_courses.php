<?= $this->extend('layouts/portal') ?>
<?= $this->section('title') ?>Student courses<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <p class="eyebrow"><?= esc($program['program_code']) ?></p>
        <h1><?= esc($student['last_name'] . ', ' . $student['first_name']) ?></h1>
        <p class="muted">Year <?= esc((string) $yearLevel) ?> courses taken in <?= esc($program['program']) ?></p>
    </div>
    <a class="button button-secondary" href="<?= site_url('instructor/programs/' . $program['program_id'] . '/levels/' . $yearLevel . '/students') ?>">Back to students</a>
</div>
<section class="panel">
    <?php if ($courses === []): ?>
        <p class="empty-state">This student has no courses assigned to you in this program.</p>
    <?php else: ?>
        <div class="table-wrap"><table>
            <thead><tr><th>Course</th><th>Section</th><th>Term</th><th>Final grade</th><th></th></tr></thead>
            <tbody>
                <?php foreach ($courses as $course): ?>
                    <tr>
                        <td><strong><?= esc($course['course_code']) ?></strong><span class="table-sub"><?= esc($course['course']) ?></span></td>
                        <td><?= esc($course['section']) ?></td>
                        <td><?= esc($course['academic_year']) ?><span class="table-sub"><?= esc($course['semester']) ?></span></td>
                        <td><?= $course['final_grade'] === null ? '<span class="muted">Pending</span>' : esc(number_format((float) $course['final_grade'], 2)) ?></td>
                        <td><a class="button button-small button-primary" href="<?= site_url('instructor/courses/' . $course['class_offering_id'] . '/students/' . $student['student_id'] . '/grades') ?>">Encode grades</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</section>
<?= $this->endSection() ?>
