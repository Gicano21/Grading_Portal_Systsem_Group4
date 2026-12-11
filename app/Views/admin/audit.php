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
