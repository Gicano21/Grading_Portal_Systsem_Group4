<?= $this->extend('layouts/portal') ?>
<?= $this->section('title') ?>Student dashboard<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="student-dashboard">
    <section class="student-hero" aria-labelledby="student-name">
        <div class="student-profile">
            <div class="student-avatar" aria-hidden="true"><?= esc(strtoupper(substr($student['first_name'], 0, 1) . substr($student['last_name'], 0, 1))) ?></div>
            <div>
                <p class="student-hero-eyebrow">STUDENT DASHBOARD</p>
                <h1 id="student-name"><?= esc($student['first_name'] . ' ' . $student['last_name']) ?></h1>
                <p class="student-hero-description">Your academic profile and course results, all in one place.</p>
            </div>
        </div>
        <div class="student-academic-grid" aria-label="Current academic enrollment">
            <div class="student-academic-item">
                <span>Program</span>
                <?php if ($enrollment !== null): ?>
                    <strong><?= esc($enrollment['program_code']) ?></strong>
                    <small><?= esc($enrollment['program']) ?></small>
                <?php else: ?>
                    <strong>Not assigned</strong>
                    <small>No program enrollment found</small>
                <?php endif; ?>
            </div>
            <div class="student-academic-item">
                <span>Year level</span>
                <strong><?= $enrollment !== null ? 'Year ' . esc((string) $enrollment['year_level']) : '—' ?></strong>
                <small>Current standing</small>
            </div>
            <div class="student-academic-item">
                <span>Academic term</span>
                <?php if ($enrollment !== null): ?>
                    <strong><?= esc($enrollment['academic_year']) ?></strong>
                    <small><?= esc($enrollment['semester']) ?></small>
                <?php else: ?>
                    <strong>Not available</strong>
                    <small>Academic term</small>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <section class="student-grades-card" aria-labelledby="grades-heading">
        <div class="student-grades-heading">
            <div>
                <p class="student-section-eyebrow">ACADEMIC RECORD</p>
                <h2 id="grades-heading">Courses and grades</h2>
                <p class="student-grades-intro">Track your progress across each grading period.</p>
            </div>
            <span class="student-course-count"><?= esc((string) count($grades)) ?> <?= count($grades) === 1 ? 'course' : 'courses' ?></span>
        </div>

        <?php if ($grades === []): ?>
            <div class="student-empty-state">
                <span class="student-empty-icon" aria-hidden="true">—</span>
                <h3>No grades available yet</h3>
                <p>Your course results will appear here once they have been posted by your instructor.</p>
            </div>
        <?php else: ?>
            <div class="student-table-wrap">
                <table class="student-grade-table">
                    <thead>
                        <tr>
                            <th>Course</th>
                            <th>Academic term</th>
                            <th>Instructor</th>
                            <th>Prelim</th>
                            <th>Midterm</th>
                            <th>Pre-final</th>
                            <th>Final</th>
                            <th>Overall</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($grades as $grade): ?>
                            <tr>
                                <td><strong class="student-course-code"><?= esc($grade['course_code']) ?></strong><span class="student-table-sub"><?= esc($grade['course'] . ' · ' . $grade['section']) ?></span></td>
                                <td><?= esc($grade['academic_year']) ?><span class="student-table-sub"><?= esc($grade['semester']) ?></span></td>
                                <td><?= $grade['instructor_first_name'] === null ? 'Not assigned' : esc($grade['instructor_first_name'] . ' ' . $grade['instructor_last_name']) ?></td>
                                <?php foreach (['prelim', 'midterm', 'pre_final', 'final'] as $period): ?>
                                    <td><?= $grade[$period] === null ? '<span class="student-grade-pending">—</span>' : esc(number_format((float) $grade[$period], 2)) ?></td>
                                <?php endforeach; ?>
                                <td>
                                    <?php if ($grade['final_grade'] === null): ?>
                                        <span class="student-grade-pending">Pending</span>
                                    <?php else: ?>
                                        <strong class="student-grade-final"><?= esc(number_format((float) $grade['final_grade'], 2)) ?></strong>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="student-grade-note">Overall grade is the average of all four grading periods and appears when every period has been entered.</p>
        <?php endif; ?>
    </section>
</div>
<?= $this->endSection() ?>
