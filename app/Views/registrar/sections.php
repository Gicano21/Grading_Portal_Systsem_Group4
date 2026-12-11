<?= $this->extend('layouts/portal') ?>
<?= $this->section('title') ?>Registrar sections<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div><p class="eyebrow">ACADEMIC SETUP</p><h1>Sections</h1><p class="muted">Create and review class sections.</p></div>
</div>
<section class="panel">
    <p class="eyebrow">NEW SECTION</p><h2>Add a section</h2>
    <form method="post" action="<?= site_url('registrar/sections') ?>" class="form-stack registrar-small-form">
        <?= csrf_field() ?>
        <label for="section">Section name</label>
        <input id="section" name="section" maxlength="100" placeholder="e.g. BSCS 1-A" value="<?= esc(old('section', '')) ?>" required>
        <button class="button button-primary" type="submit">Add section</button>
    </form>
</section>
<section class="panel">
    <p class="eyebrow">SECTION LIST</p><h2>Existing sections</h2>
    <?php if ($sections === []): ?>
        <p class="empty-state">No sections have been created.</p>
    <?php else: ?>
        <div class="table-wrap"><table>
            <thead><tr><th>Section</th></tr></thead>
            <tbody><?php foreach ($sections as $section): ?>
                <tr><td><strong><?= esc($section['section']) ?></strong></td></tr>
            <?php endforeach; ?></tbody>
        </table></div>
    <?php endif; ?>
</section>
<?= $this->endSection() ?>
