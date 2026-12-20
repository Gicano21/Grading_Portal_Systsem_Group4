<?= $this->extend('layouts/portal') ?>
<?= $this->section('title') ?>Change password<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div><p class="eyebrow">ACCOUNT SECURITY</p><h1>Change account details</h1><p class="muted">Update your username or password. Confirm your current password before saving.</p></div>
</div>
<section class="panel login-panel">
    <form method="post" action="<?= site_url('account/password') ?>" class="form-stack">
        <?= csrf_field() ?>
        <label for="username">Username</label>
        <input id="username" name="username" type="text" maxlength="255" autocomplete="username" value="<?= esc(old('username', auth()->user()->username ?? '')) ?>" required>
        <label for="current_password">Current password</label>
        <div class="password-field">
            <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
            <button class="btn btn-outline-secondary password-toggle" type="button" data-password-toggle aria-controls="current_password" aria-label="Show password" aria-pressed="false">
                <svg class="eye-icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg class="eye-off-icon" aria-hidden="true" viewBox="0 0 24 24"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a15 15 0 0 1-3.1 3.8M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10.5 10.5 0 0 0 4-.8"/></svg>
            </button>
        </div>
        <label for="password">New password <span class="muted">(optional)</span></label>
        <div class="password-field">
            <input id="password" name="password" type="password" autocomplete="new-password" minlength="8">
            <button class="btn btn-outline-secondary password-toggle" type="button" data-password-toggle aria-controls="password" aria-label="Show password" aria-pressed="false">
                <svg class="eye-icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg class="eye-off-icon" aria-hidden="true" viewBox="0 0 24 24"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a15 15 0 0 1-3.1 3.8M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10.5 10.5 0 0 0 4-.8"/></svg>
            </button>
        </div>
        <label for="password_confirm">Confirm new password <span class="muted">(optional)</span></label>
        <div class="password-field">
            <input id="password_confirm" name="password_confirm" type="password" autocomplete="new-password" minlength="8">
            <button class="btn btn-outline-secondary password-toggle" type="button" data-password-toggle aria-controls="password_confirm" aria-label="Show password" aria-pressed="false">
                <svg class="eye-icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg class="eye-off-icon" aria-hidden="true" viewBox="0 0 24 24"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a15 15 0 0 1-3.1 3.8M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10.5 10.5 0 0 0 4-.8"/></svg>
            </button>
        </div>
        <button type="submit" class="button button-primary">Update account</button>
    </form>
</section>
<?= $this->endSection() ?>
