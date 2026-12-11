<?= $this->extend('layouts/portal') ?>
<?= $this->section('title') ?>Program students<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div><p class="eyebrow"><?= esc($program['program_code'] . $yearLevel) ?></p><h1><?= esc($program['program']) ?> — Year <?= esc((string) $yearLevel) ?> students</h1></div>
    <a class="button button-secondary" href="<?= site_url('instructor/programs/' . $program['program_id'] . '/levels') ?>">Back to year levels</a>
</div>
<section class="panel">
    <?php if ($students === []): ?>
        <p class="empty-state">No students are enrolled in this program.</p>
    <?php else: ?>
        <div class="table-wrap"><table>
            <thead><tr><th>Student</th><th>Year level</th><th></th></tr></thead>
            <tbody>
                <?php foreach ($students as $student): ?>
                    <tr>
                        <td><strong><?= esc($student['last_name'] . ', ' . $student['first_name']) ?></strong><span class="table-sub"><?= esc($student['email']) ?></span></td>
                        <td><?= esc((string) $student['year_level']) ?></td>
                        <td><a class="button button-small button-primary" href="<?= site_url('instructor/programs/' . $program['program_id'] . '/levels/' . $yearLevel . '/students/' . $student['student_id'] . '/courses') ?>">View courses</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</section>
<?= $this->endSection() ?>
