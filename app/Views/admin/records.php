<?= $this->extend('layouts/portal') ?>
<?= $this->section('title') ?>Manage <?= esc($config['title']) ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div><p class="eyebrow">SYSTEM ADMINISTRATION</p><h1>Manage <?= esc($config['title']) ?></h1></div>
    <a class="button button-secondary" href="<?= site_url('admin/dashboard') ?>">Back to overview</a>
</div>
<section class="panel">
    <h2>Add <?= esc(rtrim($config['title'], 's')) ?></h2>
    <form method="post" action="<?= site_url('admin/records/' . $entity) ?>" class="record-create-form">
        <?= csrf_field() ?>
        <?php $record = []; ?>
        <div class="record-create-grid">
            <div class="record-details-grid">
                <?= $this->include('partials/admin_record_fields') ?>
            </div>
            <?php if (in_array($entity, ['students', 'instructors', 'registrars'], true)): ?>
                <fieldset class="record-account-card">
                    <legend>Initial account</legend>
                    <p class="muted">Set the credentials this <?= esc(rtrim(strtolower($config['title']), 's')) ?> will use to sign in.</p>
                    <div class="account-field">
                        <label for="account_username">Initial username</label>
                        <input id="account_username" name="account_username" maxlength="255" value="<?= esc((string) old('account_username')) ?>" required autocomplete="username">
                    </div>
                    <div class="account-field">
                        <label for="account_password">Initial password</label>
                        <div class="password-input-group">
                            <input id="account_password" name="account_password" type="password" minlength="8" maxlength="255" required autocomplete="new-password">
                            <button type="button" class="password-toggle" data-password-toggle aria-controls="account_password" aria-label="Show password" aria-pressed="false">Show</button>
                        </div>
                    </div>
                    <label class="account-approval">
                        <input type="checkbox" name="account_approved" value="1" checked>
                        <span>
                            <strong>Approve account immediately</strong>
                            <small>Allow this user to sign in after creation</small>
                        </span>
                    </label>
                </fieldset>
            <?php endif; ?>
        </div>
        <div class="record-form-actions">
            <a class="button button-secondary" href="<?= site_url('admin/dashboard') ?>">Cancel</a>
            <button class="button button-primary" type="submit">Add <?= esc(rtrim($config['title'], 's')) ?></button>
        </div>
    </form>
</section>
<section class="panel">
    <h2><?= esc($config['title']) ?></h2>
    <?php if ($records === []): ?>
        <p class="empty-state">No records found.</p>
    <?php else: ?>
        <div class="table-wrap"><table>
            <thead><tr><?php foreach ($config['fields'] as $field): ?><th><?= esc($field['label']) ?></th><?php endforeach; ?><th>Actions</th></tr></thead>
            <tbody><?php foreach ($records as $record): ?>
                <tr>
                    <?php foreach ($config['fields'] as $name => $field): ?>
                        <td>
                            <?php if ($name === 'program_id'): ?>
                                <?= esc(($record['program_code'] ?? '') . (isset($record['program']) ? ' — ' . $record['program'] : '')) ?>
                            <?php else: ?>
                                <?= esc((string) $record[$name]) ?>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                    <td class="record-actions">
                        <a class="button button-small button-secondary" href="<?= site_url('admin/records/' . $entity . '/' . $record[$config['primaryKey']] . '/edit') ?>">Edit</a>
                        <form method="post" action="<?= site_url('admin/records/' . $entity . '/' . $record[$config['primaryKey']] . '/delete') ?>" onsubmit="return confirm('Delete this record? Records in use cannot be deleted.');">
                            <?= csrf_field() ?>
                            <button class="button button-small button-quiet" type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?></tbody>
        </table></div>
    <?php endif; ?>
</section>
<?= $this->endSection() ?>
