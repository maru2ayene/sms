<?php
require __DIR__ . '/../includes/init.php';
require ROOT . '/includes/student_form.php';
$s = current_student();
$errors = [];
if (is_post() && post('action') === 'profile') {
    [$d, $errors] = student_input(true);          // academic fields are deliberately not editable by students
    $photo = check_upload('photo', IMAGE_TYPES, $errors);
    if (!$errors) {
        if ($photo) $d['photo'] = save_upload($photo, 'public');
        update('students', $d + ['skills' => mb_substr(post('skills'), 0, 2000)], (int)$s['id']);
        update('users', ['full_name' => full_name($d)], (int)$s['user_id']);
        audit('profile_updated'); flash('success', 'Profile saved.'); back_here();
    }
}
if (is_post() && post('action') === 'cv') {
    $cv = check_upload('cv', DOC_TYPES, $errors);
    if (!$cv && !$errors) $errors[] = 'Choose a file.';
    if (!$errors) {
        $orig = mb_substr(basename($cv['name']), 0, 200);
        insert('student_cv', ['student_id' => $s['id'], 'file_name' => save_upload($cv, 'private'), 'original_name' => $orig, 'uploaded_at' => now()]);
        audit('cv_uploaded'); flash('success', 'CV uploaded.'); back_here();
    }
}
page_start('My Profile');
errors_box($errors);
echo '<div class="card p-3 mb-3 d-flex flex-row gap-3 align-items-center">';
if ($s['photo']) echo '<img class="avatar" src="' . url('uploads/public/' . $s['photo']) . '" alt="Profile picture">';
echo '<div><h2 class="h5 mb-1">' . e($s['full_name']) . '</h2><div class="text-muted">' . e($s['student_no']) . ' · ' . e($s['email']) . '<br>' . e($s['program']) . ', ' . e($s['department']) . ' · Year ' . (int)$s['year_level'] . ' · Enrolled ' . (int)$s['enrollment_year'] . ' · ' . badge($s['academic_status']) . '</div></div></div>';
echo '<form method="post" enctype="multipart/form-data" class="card p-3 mb-3"><div class="row g-3">' . csrf() . '<input type="hidden" name="action" value="profile">';
student_fields(is_post() && post('action') === 'profile' ? $_POST : $s, true);
field('skills', 'Skills (comma separated, visible to employers)', 'textarea', $s['skills'], false, 'col-12');
field('photo', 'New profile picture (JPG/PNG)', 'file', '', false);
echo '<div class="col-12"><button class="btn btn-primary">Save profile</button></div></div></form>';
echo '<div class="card p-3"><h2 class="h6">CV / Résumé</h2><ul>';
foreach (all('SELECT * FROM student_cv WHERE student_id=? ORDER BY id DESC', [$s['id']]) as $c) echo '<li><a href="' . url('shared/download.php?type=cv&id=' . $c['id']) . '">' . e($c['original_name']) . '</a> <span class="text-muted small">' . e($c['uploaded_at']) . '</span></li>';
echo '</ul><form method="post" enctype="multipart/form-data" class="row g-2">' . csrf() . '<input type="hidden" name="action" value="cv">';
field('cv', 'Upload CV (PDF/DOC/DOCX, max 2 MB)', 'file');
echo '<div class="col-12"><button class="btn btn-primary">Upload CV</button></div></form></div>';
page_end();
