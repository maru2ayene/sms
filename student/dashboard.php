<?php
require __DIR__ . '/../includes/init.php';
require ROOT . '/includes/jobs.php';
$s = current_student();
$res = results((int)$s['id']);
$apps = array_column(all('SELECT status, COUNT(*) AS n FROM job_applications WHERE student_id=? GROUP BY status', [$s['id']]), 'n', 'status');
page_start('Dashboard');
cards([
    'Registered courses' => [count(array_filter($res, fn($r) => $r['status'] === 'registered')), 'book'],
    'Completed courses' => [count(array_filter($res, fn($r) => $r['status'] === 'completed')), 'check2-circle'],
    'Current GPA' => [number_format(current_gpa($res), 2), 'graph-up'],
    'Total applications' => [array_sum($apps), 'send'],
    'Pending applications' => [$apps['Pending'] ?? 0, 'hourglass-split'],
    'Accepted applications' => [$apps['Accepted'] ?? 0, 'trophy'],
]);
$graded = array_slice(array_reverse(array_filter($res, fn($r) => $r['letter'] !== null)), 0, 5);
echo '<div class="row g-3"><div class="col-xl-6"><h2 class="h5">Recent academic results</h2>';
table(['Code', 'Course', 'Score', 'Grade'], array_map(fn($r) => [e($r['code']), e($r['title']), e($r['score']), e($r['letter'])], $graded), 'No results yet.');
// Recommended: open jobs whose qualification matches the student's program or department come first
$jobs = all(OPEN_JOBS . ' ORDER BY (CASE WHEN LOWER(?) LIKE ' . like_qualification() . ' OR LOWER(?) LIKE ' . like_qualification() . ' THEN 0 ELSE 1 END), j.id DESC LIMIT 5', [today(), $s['program'], $s['department']]);
echo '</div><div class="col-xl-6"><h2 class="h5">Recommended jobs</h2>';
table(['Job', 'Company', 'Location'], array_map(fn($j) => ['<a href="' . url('student/job.php?id=' . $j['id']) . '">' . e($j['title']) . '</a>', e($j['company']), e($j['location'])], $jobs), 'No open jobs right now.');
echo '</div></div>';
page_end();
