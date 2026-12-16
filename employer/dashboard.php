<?php
require __DIR__ . '/../includes/init.php';
require ROOT . '/includes/jobs.php';
$emp = current_employer();
$cid = [$emp['company_id']];
$apps = array_column(all('SELECT a.status, COUNT(*) AS n FROM job_applications a JOIN jobs j ON j.id=a.job_id WHERE j.company_id=? GROUP BY a.status', $cid), 'n', 'status');
page_start('Dashboard');
if ($emp['approval_status'] !== 'approved') echo '<div class="alert alert-warning">Your account is <b>' . e($emp['approval_status']) . '</b>. You can complete your company profile; posting jobs and viewing students requires administrator approval.</div>';
cards([
    'Total job posts' => [val('SELECT COUNT(*) FROM jobs WHERE company_id=?', $cid), 'briefcase'],
    'Active job posts' => [val("SELECT COUNT(*) FROM jobs WHERE company_id=? AND status='approved' AND deadline>=?", [...$cid, today()]), 'broadcast'],
    'Total applications' => [array_sum($apps), 'inboxes'],
    'Shortlisted candidates' => [$apps['Shortlisted'] ?? 0, 'star'],
    'Pending applications' => [$apps['Pending'] ?? 0, 'hourglass-split'],
    'Accepted candidates' => [$apps['Accepted'] ?? 0, 'person-check'],
]);
if ($apps) { echo '<div class="row">'; chart('Applications by status', 'doughnut', $apps); echo '</div>'; }
page_end();
