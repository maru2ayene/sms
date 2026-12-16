<?php
require __DIR__ . '/../includes/init.php';
require ROOT . '/includes/jobs.php';
$emp = current_employer(true);
if (is_post()) {
    $a = row('SELECT a.id, j.title, s.user_id, s.id AS sid FROM job_applications a JOIN jobs j ON j.id=a.job_id JOIN students s ON s.id=a.student_id WHERE a.id=? AND j.company_id=?', [(int)post('id'), $emp['company_id']]) ?? abort(404, 'Application not found.');
    $status = post('status');
    if (!in_array($status, APP_STATUSES, true)) abort(400, 'Unknown status.');
    $data = ['status' => $status];
    if ($status === 'Interview') {
        $when = strtotime(post('interview_at'));
        if (!$when || $when < time() || post('interview_details') === '') { flash('danger', 'An interview invitation needs a future date/time and the venue or link.'); back_here(); }
        $data += ['interview_at' => date('Y-m-d H:i:s', $when), 'interview_details' => mb_substr(post('interview_details'), 0, 500)];
    }
    update('job_applications', $data, (int)$a['id']);
    $msg = "Your application for {$a['title']} is now: $status." . ($status === 'Interview' ? " Interview on {$data['interview_at']}: {$data['interview_details']}" : '');
    notify((int)$a['user_id'], $msg, 'student/applications.php');
    audit('application_status', "application {$a['id']}: $status");
    flash('success', 'Application updated and the student notified.');
    back_here();
}
page_start('Applications');
filter_bar(['status' => ['Status', 'select', array_combine(APP_STATUSES, APP_STATUSES)], 'job' => ['Job', 'select', options('SELECT id, title AS label FROM jobs WHERE company_id=?', [$emp['company_id']])]]);
$where = ['j.company_id=?']; $p = [$emp['company_id']];
if (get('status')) { $where[] = 'a.status=?'; $p[] = get('status'); }
if (get('job')) { $where[] = 'j.id=?'; $p[] = (int)get('job'); }
$rows = array_map(function ($a) {
    $form = '<form method="post" class="d-flex flex-column gap-1" data-confirm="Update this application?">' . csrf() . '<input type="hidden" name="id" value="' . (int)$a['id'] . '"><select name="status" class="form-select form-select-sm" aria-label="Status">';
    foreach (APP_STATUSES as $s) $form .= '<option' . ($s === $a['status'] ? ' selected' : '') . '>' . $s . '</option>';
    $form .= '</select><details><summary class="small">Interview details</summary><input type="datetime-local" name="interview_at" class="form-control form-control-sm" aria-label="Interview time"><input name="interview_details" class="form-control form-control-sm mt-1" placeholder="Venue or meeting link" maxlength="500"></details><button class="btn btn-sm btn-primary">Update</button></form>';
    return ['<a href="' . url('employer/student.php?id=' . $a['sid']) . '">' . e($a['full_name']) . '</a>', e($a['title']),
        '<a href="' . url('shared/download.php?type=cv&id=' . $a['cv_id']) . '">CV</a>' . ($a['cover_letter'] ? '<details><summary class="small">Cover letter</summary><div class="small pre">' . e($a['cover_letter']) . '</div></details>' : ''),
        e($a['applied_at']), badge($a['status']), $form];
}, all('SELECT a.*, j.title, u.full_name, s.id AS sid FROM job_applications a JOIN jobs j ON j.id=a.job_id JOIN students s ON s.id=a.student_id JOIN users u ON u.id=s.user_id WHERE ' . implode(' AND ', $where) . ' ORDER BY a.id DESC', $p));
table(['Student', 'Job', 'Documents', 'Applied', 'Status', 'Decision'], $rows, 'No applications found.');
page_end();
