<?php
require __DIR__ . '/../includes/init.php';
$emp = current_employer(true);
if (is_post()) {
    $p = [(int)post('id'), $emp['company_id']];
    if (post('action') === 'close') q("UPDATE jobs SET status='closed' WHERE id=? AND company_id=?", $p);
    if (post('action') === 'delete') q('DELETE FROM jobs WHERE id=? AND company_id=?', $p);
    audit('job_' . post('action'), 'id ' . (int)post('id')); flash('success', 'Done.'); back_here();
}
page_start('Manage Jobs');
table(['Title', 'Location', 'Deadline', 'Applications', 'Status', 'Actions'], array_map(fn($j) => [e($j['title']), e($j['location']), e($j['deadline']),
    '<a href="' . url('employer/applications.php?job=' . $j['id']) . '">' . (int)$j['apps'] . ' view</a>', badge($j['status']),
    '<a class="btn btn-sm btn-outline-primary" href="' . url('employer/job-edit.php?id=' . $j['id']) . '">Edit</a>' . ($j['status'] === 'closed' ? '' : action_btn('close', (int)$j['id'], 'Close', 'outline-warning', 'Stop accepting applications?')) . action_btn('delete', (int)$j['id'], 'Delete', 'outline-danger', 'Delete this job and its applications?')],
    all('SELECT j.*, (SELECT COUNT(*) FROM job_applications a WHERE a.job_id=j.id) AS apps FROM jobs j WHERE company_id=? ORDER BY j.id DESC', [$emp['company_id']])), 'No jobs posted yet.');
page_end();
