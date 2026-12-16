<?php
require __DIR__ . '/../includes/init.php';
require ROOT . '/includes/jobs.php';
$s = current_student();
$j = row(OPEN_JOBS . ' AND j.id=?', [today(), (int)get('id')]) ?? abort(404, 'This job is not available.');
$applied = row('SELECT status FROM job_applications WHERE job_id=? AND student_id=?', [$j['id'], $s['id']]);
$cvs = options('SELECT id, original_name AS label FROM student_cv WHERE student_id=? ORDER BY id DESC', [$s['id']]);
$errors = [];
if (is_post() && !$applied) {
    $cv = check_upload('cv', DOC_TYPES, $errors);
    $cvId = (int)post('cv_id');
    if (!$cv && !isset($cvs[$cvId]) && !$errors) $errors[] = 'Choose an existing CV or upload one.';
    if (!$errors) {
        if ($cv) { $orig = mb_substr(basename($cv['name']), 0, 200); $cvId = insert('student_cv', ['student_id' => $s['id'], 'file_name' => save_upload($cv, 'private'), 'original_name' => $orig, 'uploaded_at' => now()]); }
        insert('job_applications', ['job_id' => $j['id'], 'student_id' => $s['id'], 'cv_id' => $cvId, 'cover_letter' => mb_substr(post('cover_letter'), 0, 5000), 'applied_at' => now()]);
        notify((int)$j['employer_user'], "{$s['full_name']} applied for {$j['title']}.", 'employer/applications.php');
        audit('job_application', $j['title']); flash('success', 'Application submitted.'); redirect('student/applications.php');
    }
}
page_start($j['title']);
errors_box($errors);
echo '<div class="card p-3 mb-3">';
if ($j['logo']) echo '<img src="' . url('uploads/public/' . $j['logo']) . '" alt="Company logo" style="max-height:60px;max-width:180px" class="mb-2">';
echo '<h2 class="h5">' . e($j['company']) . '</h2><p class="text-muted">' . e($j['location']) . ' · ' . e(salary($j)) . ' · Apply by ' . e($j['deadline']) . '</p><p class="pre">' . e($j['description']) . '</p><h3 class="h6">Requirements</h3><p class="pre">' . e($j['requirements']) . '</p><h3 class="h6">Qualification</h3><p>' . e($j['qualification']) . '</p><h3 class="h6">About the company</h3><p class="pre">' . e($j['company_description']) . '</p>';
echo '<div><a href="' . url('shared/messages.php?with=' . $j['employer_user']) . '">Message the employer</a></div></div>';
if ($applied) echo '<div class="alert alert-info">You applied for this job. Status: ' . badge($applied['status']) . '</div>';
else {
    echo '<form method="post" enctype="multipart/form-data" class="card p-3"><h2 class="h6">Apply</h2><div class="row g-3">' . csrf();
    field('cv_id', 'Use an uploaded CV', 'select', array_key_first($cvs), false, 'col-md-6', $cvs);
    field('cv', 'Or upload a new CV', 'file', '', false);
    field('cover_letter', 'Cover letter', 'textarea', post('cover_letter'), false, 'col-12');
    echo '<div class="col-12"><button class="btn btn-primary">Submit application</button></div></div></form>';
}
page_end();
