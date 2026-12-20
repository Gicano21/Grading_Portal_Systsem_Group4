<?= $this->extend('layouts/portal') ?>
<?= $this->section('title') ?>Sign-in audit<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div><p class="eyebrow">SECURITY AUDIT</p><h1>Sign-in failures &amp; lockouts</h1><p class="muted">Review recent unsuccessful authentication activity.</p></div>
    <a class="button button-secondary" href="<?= site_url('admin/dashboard') ?>">Back to overview</a>
</div>

<section class="stats-grid stats-grid-three">
    <article class="stat-card"><span>Failed sign-ins</span><strong><?= esc((string) $failedAttempts) ?></strong><small>In recent audit records</small></article>
    <article class="stat-card"><span>Lockouts recorded</span><strong><?= esc((string) $lockouts) ?></strong><small>In recent audit records</small></article>
    <article class="stat-card"><span>Currently active</span><strong><?= esc((string) $activeLockouts) ?></strong><small>Within 30-second lockout window</small></article>
</section>

<section class="panel">
    <form method="get" action="<?= site_url('admin/audit') ?>" class="form-grid" style="margin-bottom: 1.25rem;">
        <div><label for="date_from">From date</label><input id="date_from" name="date_from" type="date" value="<?= esc((string) ($filters['date_from'] ?? '')) ?>"></div>
        <div><label for="date_to">To date</label><input id="date_to" name="date_to" type="date" value="<?= esc((string) ($filters['date_to'] ?? '')) ?>"></div>
        <div><label for="username">Username</label><input id="username" name="username" type="text" maxlength="255" value="<?= esc((string) ($filters['username'] ?? '')) ?>" placeholder="Filter username"></div>
        <div><label for="ip_address">IP address</label><input id="ip_address" name="ip_address" type="text" maxlength="45" value="<?= esc((string) ($filters['ip_address'] ?? '')) ?>" placeholder="Filter IP address"></div>
        <div class="form-grid-action">
            <button type="submit" class="button button-primary">Apply filters</button>
            <a class="button button-secondary" href="<?= site_url('admin/audit') ?>">Clear</a>
        </div>
    </form>
    <h2>Recent security events</h2>
    <?php if ($events === []): ?>
        <p class="empty-state">No failed sign-in or lockout events have been recorded.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Event</th>
                        <th>Identifier</th>
                        <th>IP address</th>
                        <th>User agent</th>
                        <th>Date &amp; time</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($events as $event): ?>
                        <?php
                        $isLockout = $event['id_type'] === 'portal_lockout';
                        $isActive = $isLockout
                            && strtotime((string) $event['date']) + \App\Libraries\LoginAttemptLimiter::LOCKOUT_SECONDS > time();
                        ?>
                        <tr>
                            <td><?= $isLockout ? 'Lockout recorded' : 'Failed sign-in' ?></td>
                            <td><strong><?= esc((string) $event['identifier']) ?></strong></td>
                            <td><?= esc((string) $event['ip_address']) ?></td>
                            <td><?= esc((string) ($event['user_agent'] ?? 'Unknown')) ?></td>
                            <td><?= esc((string) $event['date']) ?></td>
                            <td>
                                <?php if ($isLockout): ?>
                                    <span class="audit-status <?= $isActive ? 'audit-status-active' : 'audit-status-ended' ?>">
                                        <?= $isActive ? 'Active' : 'Ended' ?>
                                    </span>
                                <?php else: ?>
                                    <span class="audit-status audit-status-failed">Failed</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?= $this->endSection() ?>
