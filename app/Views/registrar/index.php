<?= $this->extend('layouts/portal') ?>
<?= $this->section('title') ?>Registrar workspace<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="page-heading"><div><p class="eyebrow">ACADEMIC RECORDS</p><h1>Registrar overview</h1><p class="muted">Choose a registrar workspace below.</p></div></div>
<section class="stats-grid stats-grid-three">
    <?php foreach (['students' => 'Students', 'courses' => 'Courses', 'classes' => 'Class offerings'] as $key => $label): ?>
        <article class="stat-card"><span><?= esc($label) ?></span><strong><?= esc((string) $stats[$key]) ?></strong><small>In the system</small></article>
    <?php endforeach; ?>
</section>
<section class="panel">
    <p class="eyebrow">REGISTRAR WORKSPACE</p><h2>Manage academic records</h2>
    <div class="record-links">
        <a class="button button-secondary" href="<?= site_url('registrar/sections') ?>">Sections</a>
        <a class="button button-secondary" href="<?= site_url('registrar/classes') ?>">Classes</a>
        <a class="button button-secondary" href="<?= site_url('registrar/enrollments') ?>">Enrollments</a>
        <a class="button button-primary" href="<?= site_url('registrar/grades') ?>">Grade reports</a>
    </div>
</section>
<?= $this->endSection() ?>
