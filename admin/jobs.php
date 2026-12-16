<?php
require __DIR__ . '/../includes/init.php';
require_perm('jobs');
if (is_post()) {
    $j = row('SELECT j.*, e.user_id, e.approval_status FROM jobs j JOIN companies c ON c.id=j.company_id JOIN employers e ON e.id=c.employer_id WHERE j.id=?', [(int)post('id')]) ?? abort(404, 'Job not found.');
    $a = post('action');
    if ($a === 'remove') q('DELETE FROM jobs WHERE id=?', [$j['id']]);
    elseif ($a === 'approve' && $j['approval_status'] === 'approved') update('jobs', ['status' => 'approved'], (int)$j['id']);
    elseif ($a === 'reject') update('jobs', ['status' => 'rejected'], (int)$j['id']);
    else { flash('danger', 'Approve the employer before approving their jobs.'); back_here(); }
    $done = ['remove' => 'removed', 'approve' => 'approved', 'reject' => 'rejected'][$a];
    notify((int)$j['user_id'], "Your job \"{$j['title']}\" was $done.", 'employer/jobs.php');
    audit("job_$done", $j['title']);
    flash('success', "Job $done.");
    back_here();
}
page_start('Manage Jobs');
filter_bar(['search' => ['Title or company', 'text'], 'status' => ['Status', 'select', ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'closed' => 'Closed']]]);
$where = ['1=1']; $p = [];
if ($s = get('search')) { $where[] = '(j.title LIKE ? OR c.name LIKE ?)'; array_push($p, "%$s%", "%$s%"); }
if (get('status')) { $where[] = 'j.status=?'; $p[] = get('status'); }
$rows = array_map(fn($r) => ['<details><summary>' . e($r['title']) . '</summary><div class="small pre">' . e($r['description']) . "\n\nRequirements: " . e($r['requirements']) . '</div></details>', e($r['company']), e($r['location']), (int)$r['apps'], e($r['deadline']), badge($r['status']),
    ($r['status'] !== 'approved' ? action_btn('approve', (int)$r['id'], 'Approve', 'success') : '') . ($r['status'] !== 'rejected' ? action_btn('reject', (int)$r['id'], 'Reject', 'outline-warning', 'Reject this job?') : '') .
    action_btn('remove', (int)$r['id'], 'Remove', 'outline-danger', 'Remove this job and its applications?')],
    all('SELECT j.*, c.name AS company, (SELECT COUNT(*) FROM job_applications a WHERE a.job_id=j.id) AS apps FROM jobs j JOIN companies c ON c.id=j.company_id WHERE ' . implode(' AND ', $where) . ' ORDER BY j.id DESC', $p));
table(['Title', 'Company', 'Location', 'Applications', 'Deadline', 'Status', 'Actions'], $rows);
page_end();
