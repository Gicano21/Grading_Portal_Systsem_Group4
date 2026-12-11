<?= $this->extend('layouts/portal') ?>
<?= $this->section('title') ?>Program year levels<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <p class="eyebrow"><?= esc($program['program_code']) ?></p>
        <h1><?= esc($program['program']) ?> year levels</h1>
        <p class="muted">Choose a year level to see the students enrolled in it.</p>
    </div>
    <a class="button button-secondary" href="<?= site_url('instructor/classes') ?>">Back to programs</a>
</div>
<section class="panel">
    <div class="stats-grid">
        <?php for ($yearLevel = 1; $yearLevel <= 4; $yearLevel++): ?>
            <article class="stat-card">
                <span>Year level <?= esc((string) $yearLevel) ?></span>
                <strong><?= esc($program['program_code'] . $yearLevel) ?></strong>
                <a class="button button-small button-primary" href="<?= site_url('instructor/programs/' . $program['program_id'] . '/levels/' . $yearLevel . '/students') ?>">View students</a>
            </article>
        <?php endfor; ?>
    </div>
</section>
<?= $this->endSection() ?>
