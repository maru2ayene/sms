<?php
require __DIR__ . '/../includes/init.php';
$s = current_student();
if (is_post() && post('action') === 'withdraw') {
    q("DELETE FROM job_applications WHERE id=? AND student_id=? AND status='Pending'", [(int)post('id'), $s['id']]);
    audit('application_withdrawn'); flash('success', 'Application withdrawn.'); back_here();
}
page_start('My Applications');
table(['Job', 'Company', 'Applied', 'Status', 'Interview', ''], array_map(fn($a) => [e($a['title']), e($a['company']), e($a['applied_at']), badge($a['status']),
    $a['interview_at'] ? e($a['interview_at']) . '<div class="small">' . e($a['interview_details']) . '</div>' : '—',
    $a['status'] === 'Pending' ? action_btn('withdraw', (int)$a['id'], 'Withdraw', 'outline-danger', 'Withdraw this application?') : ''],
    all('SELECT a.*, j.title, c.name AS company FROM job_applications a JOIN jobs j ON j.id=a.job_id JOIN companies c ON c.id=j.company_id WHERE a.student_id=? ORDER BY a.id DESC', [$s['id']])), 'You have not applied for any job yet.');
page_end();
