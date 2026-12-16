<?php
require __DIR__ . '/../includes/init.php';
require ROOT . '/includes/student_form.php';
require_perm('students');
$id = (int)get('id');
$st = $id ? (row('SELECT s.*, u.email FROM students s JOIN users u ON u.id=s.user_id WHERE s.id=?', [$id]) ?? abort(404, 'Student not found.')) : null;
$errors = [];
if (is_post() && post('action') === 'enrol' && $st) {
    $course = (int)post('course_id'); $sem = (int)post('semester_id');
    if (!val('SELECT 1 FROM courses WHERE id=?', [$course]) || !val('SELECT 1 FROM semesters WHERE id=?', [$sem])) flash('danger', 'Choose a course and semester.');
    elseif (val('SELECT 1 FROM student_courses WHERE student_id=? AND course_id=? AND semester_id=?', [$id, $course, $sem])) flash('danger', 'Already enrolled in that course for that semester.');
    else { insert('student_courses', ['student_id' => $id, 'course_id' => $course, 'semester_id' => $sem]); audit('enrol_student', $st['student_no']); flash('success', 'Enrolled.'); }
    back_here();
}
if (is_post() && post('action') === 'drop' && $st) {
    q("DELETE FROM student_courses WHERE id=? AND student_id=? AND status='registered'", [(int)post('id'), $id]);
    audit('drop_course', $st['student_no']); flash('success', 'Course removed.'); back_here();
}
if (is_post() && post('action') === 'save') {
    [$d, $errors] = student_input();
    $email = strtolower(post('email'));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    elseif ((!$st || $email !== $st['email']) && email_taken($email)) $errors[] = 'That email is already registered.';
    if (!$st) $errors = array_merge($errors, password_errors((string)($_POST['password'] ?? ''), (string)($_POST['password'] ?? '')));
    $status = in_array(post('academic_status'), ['enrolled', 'graduated', 'suspended', 'withdrawn'], true) ? post('academic_status') : 'enrolled';
    if (!$errors) {
        if ($st) {
            update('students', $d + ['academic_status' => $status], $id);
            update('users', ['full_name' => full_name($d), 'email' => $email], (int)$st['user_id']);
        } else $id = create_student($d, $email, $_POST['password'], null);
        audit($st ? 'update_student' : 'add_student', $email);
        flash('success', 'Student saved.');
        redirect("admin/student.php?id=$id");
    }
}
page_start($st ? $st['student_no'] : 'Add student');
errors_box($errors);
$v = is_post() ? $_POST : ($st ?? []);
echo '<form method="post" class="card p-3 mb-4"><div class="row g-3">' . csrf() . '<input type="hidden" name="action" value="save">';
student_fields($v);
field('email', 'Email', 'email', $v['email'] ?? '');
if ($st) field('academic_status', 'Academic status', 'select', $v['academic_status'] ?? 'enrolled', true, 'col-md-6', ['enrolled' => 'Enrolled', 'graduated' => 'Graduated', 'suspended' => 'Suspended', 'withdrawn' => 'Withdrawn']);
else field('password', 'Initial password', 'password');
echo '<div class="col-12"><button class="btn btn-primary">Save</button></div></div></form>';
if ($st) {
    $res = results($id); [$cgpa, $credits] = gpa($res);
    echo '<h2 class="h5">Academic record — CGPA ' . number_format($cgpa, 2) . " ($credits credits)</h2>";
    echo '<form method="post" class="card p-3 mb-3"><div class="row g-2 align-items-end">' . csrf() . '<input type="hidden" name="action" value="enrol">';
    field('course_id', 'Course', 'select', '', true, 'col-md-5', options('SELECT id, title AS label FROM courses ORDER BY title'));
    field('semester_id', 'Semester', 'select', val('SELECT id FROM semesters WHERE is_current=1'), true, 'col-md-5', array_column(all('SELECT s.id, s.name, y.name AS year FROM semesters s JOIN academic_years y ON y.id=s.academic_year_id ORDER BY y.start_date DESC, s.name'), null, 'id') ? array_map(fn($x) => "{$x['year']} {$x['name']}", array_column(all('SELECT s.id, s.name, y.name AS year FROM semesters s JOIN academic_years y ON y.id=s.academic_year_id ORDER BY y.start_date DESC, s.name'), null, 'id')) : []);
    echo '<div class="col-md-2"><button class="btn btn-primary w-100">Enrol</button></div></div></form>';
    table(['Year', 'Semester', 'Code', 'Course', 'Score', 'Grade', ''], array_map(fn($r) => [e($r['year']), e($r['semester']), e($r['code']), e($r['title']), e($r['score'] ?? '—'), e($r['letter'] ?? '—'),
        $r['status'] === 'registered' ? action_btn('drop', (int)$r['id'], 'Remove', 'outline-danger', 'Remove this course?') : ''], $res));
    echo '<p class="mt-3"><a class="btn btn-outline-primary" href="' . url("shared/transcript.php?student=$id") . '">View transcript</a></p>';
}
page_end();
