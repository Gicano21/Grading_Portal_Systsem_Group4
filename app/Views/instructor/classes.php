<?= $this->extend('layouts/portal') ?>
<?= $this->section('title') ?>My classes<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div><p class="eyebrow">INSTRUCTOR WORKSPACE</p><h1>My classes</h1><p class="muted">Select a program to choose a year level and view its students.</p></div>
</div>
<section class="panel">
    <p class="eyebrow">PROGRAMS</p><h2>Assigned programs</h2>
    <?php if ($programs === []): ?>
        <p class="empty-state">No programs are currently assigned through your classes.</p>
    <?php else: ?>
        <div class="table-wrap"><table>
            <thead><tr><th>Program</th><th></th></tr></thead>
            <tbody>
                <?php foreach ($programs as $program): ?>
                    <tr>
                        <td><strong><?= esc($program['program_code']) ?></strong><span class="table-sub"><?= esc($program['program']) ?></span></td>
                        <td><a class="button button-small button-primary" href="<?= site_url('instructor/programs/' . $program['program_id'] . '/levels') ?>">Choose year level</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</section>
<?= $this->endSection() ?>
