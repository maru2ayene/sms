<?php
require __DIR__ . '/../includes/init.php';
require ROOT . '/includes/student_form.php';
$errors = [];
if (is_post()) {
    [$d, $errors] = student_input();
    $email = post('email');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    elseif (email_taken($email)) $errors[] = 'That email is already registered.';
    $errors = array_merge($errors, password_errors((string)($_POST['password'] ?? ''), (string)($_POST['confirm'] ?? '')));
    $photo = check_upload('photo', IMAGE_TYPES, $errors);
    if (!$errors) {
        $sid = create_student($d, $email, $_POST['password'], save_upload($photo, 'public'));
        audit('student_registered', $email);
        flash('success', 'Account created. Your Student ID is ' . val('SELECT student_no FROM students WHERE id=?', [$sid]) . '. You can now log in.');
        redirect('auth/login.php?role=student');
    }
}
page_start('Student Registration', true);
echo '<div class="card wide-card p-4"><h1 class="h4">Student Registration</h1><p class="text-muted small">Your Student ID is generated automatically.</p>';
errors_box($errors);
echo '<form method="post" enctype="multipart/form-data" class="row g-3">' . csrf();
student_fields($_POST);
field('email', 'Email address', 'email', post('email'));
field('photo', 'Profile picture (JPG/PNG, max 2 MB)', 'file', '', false);
field('password', 'Password', 'password');
field('confirm', 'Confirm password', 'password');
echo '<div class="col-12"><button class="btn btn-primary">Register</button> <a class="btn btn-link" href="' . url('auth/login.php?role=student') . '">I already have an account</a></div></form></div>';
page_end();
