<?= $this->extend('layouts/portal') ?>
<?= $this->section('title') ?>Sign in<?= $this->endSection() ?>
<?= $this->section('content') ?>
<section class="auth-shell">
    <div class="container">
        <div class="row align-items-center g-5 min-vh-100 py-5">
            <div class="col-lg-7">
                <div class="auth-intro">
                    <img class="auth-school-logo" src="<?= base_url('images/CleanLsdiLogo.png') ?>" alt="Lyceum of St. Dominic, Inc. logo">
                    <p class="eyebrow">GRADING PORTAL MANAGEMENT SYSTEM</p>
                    <h1>Academic records,<br><span>within reach.</span></h1>
                    <p class="auth-copy">Sign in to view grades, and manage class lists.</p>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card auth-card border-0 shadow-lg">
                    <div class="card-body p-4 p-md-5">
                        <p class="eyebrow mb-2">WELCOME BACK</p>
                        <h2 class="mb-2">Sign in to your account</h2>
                        <p class="text-secondary mb-4">Use the account provided by your school administrator.</p>
                        <?php foreach ($errors as $validationError): ?>
                            <div class="alert alert-danger py-2"><?= esc($validationError) ?></div>
                        <?php endforeach; ?>
                        <form method="post" action="<?= site_url('login') ?>">
                            <?= csrf_field() ?>
                            <div class="mb-3">
                                <label class="form-label" for="username">Username</label>
                                <input class="form-control form-control-lg" id="username" name="username" value="<?= esc($username) ?>" autocomplete="username" required>
                            </div>
                            <div class="mb-4">
                                <label class="form-label" for="login-password">Password</label>
                                <div class="input-group password-input-group">
                                    <input class="form-control form-control-lg" id="login-password" name="password" type="password" autocomplete="current-password" required>
                                    <button class="btn btn-outline-secondary password-toggle" type="button" aria-label="Show password" aria-controls="login-password" aria-pressed="false" data-password-toggle>
                                        <svg class="eye-icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                                        <svg class="eye-off-icon" aria-hidden="true" viewBox="0 0 24 24"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a15 15 0 0 1-3.1 3.8M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10.5 10.5 0 0 0 4-.8"/></svg>
                                    </button>
                                </div>
                            </div>
                            <div class="form-check mb-4">
                                <input class="form-check-input" id="remember" name="remember" type="checkbox" value="1">
                                <label class="form-check-label" for="remember">Remember me on this device</label>
                            </div>
                            <button type="submit" class="btn btn-primary btn-lg w-100" data-auth-submit>Sign in</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
