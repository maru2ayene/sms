<?php
require __DIR__ . '/../includes/init.php';
require ROOT . '/includes/jobs.php';
$emp = current_employer(true);
$id = (int)get('id');
// Filtering by company_id means an employer can never edit another company's job
$job = $id ? (row('SELECT * FROM jobs WHERE id=? AND company_id=?', [$id, $emp['company_id']]) ?? abort(404, 'Job not found.')) : null;
$errors = [];
if (is_post()) {
    $errors = required(['title' => 'Title', 'description' => 'Description', 'requirements' => 'Requirements', 'qualification' => 'Qualification', 'location' => 'Location', 'deadline' => 'Deadline']);
    $d = [];
    foreach (['title', 'description', 'requirements', 'qualification', 'location', 'deadline'] as $k) $d[$k] = post($k);
    foreach (['salary_min', 'salary_max'] as $k) {
        $d[$k] = post($k) === '' ? null : (int)post($k);
        if (post($k) !== '' && (!ctype_digit(post($k)) || strlen(post($k)) > 9)) $errors[] = 'Salary must be a positive whole number.';
    }
    if ($d['salary_min'] !== null && $d['salary_max'] !== null && $d['salary_max'] < $d['salary_min']) $errors[] = 'Maximum salary is below the minimum.';
    if ($d['deadline'] && (!valid_date($d['deadline']) || $d['deadline'] < today())) $errors[] = 'Deadline must be today or later.';
    if (!$errors) {
        $d['status'] = 'pending';       // every new or edited posting is reviewed by an administrator
        $job ? update('jobs', $d, $id) : insert('jobs', $d + ['company_id' => $emp['company_id'], 'created_at' => now()]);
        notify_admins("Job awaiting approval: {$d['title']}", 'admin/jobs.php?status=pending');
        audit($job ? 'job_updated' : 'job_posted', $d['title']);
        flash('success', 'Saved. The job appears to students after administrator approval.');
        redirect('employer/jobs.php');
    }
}
$v = is_post() ? $_POST : ($job ?? []);
page_start($job ? 'Edit Job' : 'Post New Job');
errors_box($errors);
echo '<form method="post" class="card p-3"><div class="row g-3">' . csrf();
field('title', 'Job title', 'text', $v['title'] ?? '', true, 'col-md-6');
field('location', 'Location', 'text', $v['location'] ?? '', true, 'col-md-6');
field('description', 'Description', 'textarea', $v['description'] ?? '', true, 'col-12');
field('requirements', 'Requirements', 'textarea', $v['requirements'] ?? '', true, 'col-12');
field('qualification', 'Required qualification (e.g. Computer Science)', 'text', $v['qualification'] ?? '');
field('deadline', 'Application deadline', 'date', $v['deadline'] ?? '');
field('salary_min', 'Salary from (KES)', 'number', $v['salary_min'] ?? '', false);
field('salary_max', 'Salary to (KES)', 'number', $v['salary_max'] ?? '', false);
echo '<div class="col-12"><button class="btn btn-primary">Save job</button></div></div></form>';
page_end();
