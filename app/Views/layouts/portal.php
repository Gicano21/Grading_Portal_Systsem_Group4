<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($this->renderSection('title')) ?> | GradePortal</title>
    <link rel="stylesheet" href="<?= base_url('css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('css/style.css') ?>?v=<?= filemtime(FCPATH . 'css/style.css') ?>">
</head>
<body class="portal-body">
    <?php
    $user = auth()->user();
    $roleLabel = 'User';
    foreach (['admin' => 'Admin', 'registrar' => 'Registrar', 'instructor' => 'Instructor', 'student' => 'Student'] as $group => $label) {
        if ($user?->inGroup($group)) {
            $roleLabel = $label;
            break;
        }
    }
    ?>
    <?php if ($user): ?>
        <header class="portal-header">
            <nav class="navbar navbar-expand-lg navbar-dark">
                <div class="container-fluid px-3 px-xl-5">
                    <a class="navbar-brand portal-brand" href="<?= site_url('dashboard') ?>">
                        <span class="brand-mark">GP</span>
                        <span>Grade<span>Portal</span></span>
                    </a>
                    <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#portalNavigation" aria-controls="portalNavigation" aria-expanded="false" aria-label="Toggle navigation">
                        <span class="navbar-toggler-icon"></span>
                    </button>
                    <div class="collapse navbar-collapse" id="portalNavigation">
                        <ul class="navbar-nav me-auto ms-lg-4 gap-lg-1">
                            <?php if ($user->inGroup('admin')): ?>
                                <li class="nav-item"><a class="nav-link" href="<?= site_url('admin/dashboard') ?>">Overview</a></li>
                                <li class="nav-item"><a class="nav-link" href="<?= site_url('admin/audit') ?>">Sign-in Audit</a></li>
                                <li class="nav-item"><a class="nav-link" href="<?= site_url('admin/accounts') ?>">Accounts</a></li>
                                <li class="nav-item"><a class="nav-link" href="<?= site_url('admin/records/students') ?>">Students</a></li>
                                <li class="nav-item"><a class="nav-link" href="<?= site_url('admin/records/instructors') ?>">Instructors</a></li>
                                <li class="nav-item"><a class="nav-link" href="<?= site_url('admin/records/registrars') ?>">Registrars</a></li>
                                <li class="nav-item"><a class="nav-link" href="<?= site_url('admin/records/programs') ?>">Programs</a></li>
                                <li class="nav-item"><a class="nav-link" href="<?= site_url('admin/records/courses') ?>">Courses</a></li>
                            <?php elseif ($user->inGroup('registrar')): ?>
                                <li class="nav-item"><a class="nav-link" href="<?= site_url('registrar') ?>">Registrar</a></li>
                            <?php elseif ($user->inGroup('instructor')): ?>
                                <li class="nav-item"><a class="nav-link" href="<?= site_url('instructor/classes') ?>">My Classes</a></li>
                            <?php else: ?>
                                <li class="nav-item"><a class="nav-link" href="<?= site_url('student/grades') ?>">My Grades</a></li>
                            <?php endif; ?>
                        </ul>
                        <div class="d-flex align-items-lg-center gap-2 mt-3 mt-lg-0 user-menu">
                            <div class="text-light lh-sm d-none d-sm-block me-1">
                                <strong class="d-block small"><?= esc($user->username) ?></strong>
                                <span class="role-label"><?= esc($roleLabel) ?></span>
                            </div>
                            <a class="btn btn-outline-light btn-sm account-action" href="<?= site_url('account/password') ?>">Change password</a>
                            <form method="post" action="<?= site_url('logout') ?>" class="m-0">
                                <?= csrf_field() ?>
                                <button class="btn btn-light btn-sm" type="submit">Sign out</button>
                            </form>
                        </div>
                    </div>
                </div>
            </nav>
        </header>
        <?php if ($user->inGroup('registrar')): ?>
            <nav class="registrar-navbar" aria-label="Registrar workspace">
                <div class="container-fluid px-3 px-xl-5">
                    <a href="<?= site_url('registrar') ?>">Overview</a>
                    <a href="<?= site_url('registrar/sections') ?>">Sections</a>
                    <a href="<?= site_url('registrar/classes') ?>">Classes</a>
                    <a href="<?= site_url('registrar/enrollments') ?>">Enrollments</a>
                    <a href="<?= site_url('registrar/grades') ?>">Grade reports</a>
                </div>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
    <main class="<?= $user ? 'portal-main' : 'portal-auth-main' ?>">
        <?php if ($message = session()->getFlashdata('message')): ?>
            <div class="alert alert-success alert-dismissible fade show" role="status"><?= esc($message) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
        <?php endif; ?>
        <?php if ($error = session()->getFlashdata('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= esc($error) ?>
                <?php if ($lockoutUntil = session()->getFlashdata('lockoutUntil')): ?>
                    <?php $lockoutSeconds = max(0, (int) $lockoutUntil - time()) ?>
                    <span> Try again in <strong><span data-lockout-countdown data-lockout-seconds="<?= $lockoutSeconds ?>"><?= $lockoutSeconds ?></span> seconds</strong>.</span>
                <?php endif; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        <?php foreach (session()->getFlashdata('gradeErrors') ?? [] as $gradeError): ?>
            <div class="alert alert-danger" role="alert"><?= esc($gradeError) ?></div>
        <?php endforeach; ?>
        <?= $this->renderSection('content') ?>
    </main>
    <?php if ($user): ?>
        <footer class="portal-footer">
            <div class="container-fluid px-3 px-xl-5 d-flex justify-content-between">
                <strong>GradePortal</strong>
                <span>Academic records, organized.</span>
            </div>
        </footer>
    <?php endif; ?>
    <script src="<?= base_url('vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
    <script>
        document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
            const password = document.getElementById(toggle.getAttribute('aria-controls'));

            toggle.addEventListener('click', () => {
                const isVisible = password.type === 'password';
                password.type = isVisible ? 'text' : 'password';
                toggle.setAttribute('aria-pressed', String(isVisible));
                toggle.setAttribute('aria-label', isVisible ? 'Hide password' : 'Show password');
                if (toggle.classList.contains('password-toggle')) {
                    toggle.textContent = isVisible ? 'Hide' : 'Show';
                }
            });
        });

        document.querySelectorAll('[data-lockout-countdown]').forEach((countdown) => {
            const expiresAt = Date.now() + Number(countdown.getAttribute('data-lockout-seconds')) * 1000;
            const submitButtons = document.querySelectorAll('[data-auth-submit]');

            const updateCountdown = () => {
                const remaining = Math.max(0, Math.ceil((expiresAt - Date.now()) / 1000));
                countdown.textContent = String(remaining);
                submitButtons.forEach((button) => {
                    button.disabled = remaining > 0;
                });

                return remaining;
            };

            if (updateCountdown() > 0) {
                const timer = window.setInterval(() => {
                    if (updateCountdown() === 0) {
                        window.clearInterval(timer);
                    }
                }, 250);
            }
        });
    </script>
</body>
</html>
