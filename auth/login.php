<?php
require __DIR__ . '/../includes/init.php';
$role = in_array(get('role'), ['student', 'employer', 'admin'], true) ? get('role') : 'student';
if ($u = user()) redirect($u['base'] . '/dashboard.php');
$errors = [];
if (is_post()) {
    $email = strtolower(post('email'));
    $u = row('SELECT u.*, r.base FROM users u JOIN roles r ON r.id=u.role_id WHERE u.email=?', [$email]);
    if ($u && $u['locked_until'] && $u['locked_until'] > now()) {
        $errors[] = 'Too many failed attempts. Try again after ' . LOCK_MINUTES . ' minutes.';
    } elseif (($_SESSION['fails'] ?? 0) >= 15 && time() - ($_SESSION['fail_at'] ?? 0) < LOCK_MINUTES * 60) {
        $errors[] = 'Too many failed attempts. Please wait and try again.';
    } elseif (!$u || !password_verify((string)($_POST['password'] ?? ''), $u['password_hash']) || $u['base'] !== $role) {
        $errors[] = 'Incorrect email or password for this portal.';
        $_SESSION['fails'] = ($_SESSION['fails'] ?? 0) + 1;
        $_SESSION['fail_at'] = time();
        if ($u) {
            $n = $u['failed_attempts'] + 1;
            $lock = $n >= MAX_LOGIN_ATTEMPTS ? date('Y-m-d H:i:s', time() + LOCK_MINUTES * 60) : null;
            update('users', ['failed_attempts' => $lock ? 0 : $n, 'locked_until' => $lock], (int)$u['id']);
            audit($lock ? 'account_locked' : 'login_failed', $email, (int)$u['id']);
        }
    } elseif ($u['status'] !== 'active') {
        $errors[] = 'This account is not active. Contact the administrator.';
    } else {
        update('users', ['failed_attempts' => 0, 'locked_until' => null, 'last_login' => now()], (int)$u['id']);
        sign_in($u);
        unset($_SESSION['fails']);
        audit('login', $email);
        redirect($role . '/dashboard.php');
    }
}
$label = ['student' => 'Student', 'employer' => 'Employer', 'admin' => 'Administrator'][$role];
page_start("$label Login", true);
echo '<div class="card auth-card p-4"><h1 class="h4 text-center"><i class="bi bi-person-lock"></i> ' . $label . ' Login</h1>';
errors_box($errors);
echo '<form method="post" class="row g-3">' . csrf();
field('email', 'Email', 'email', post('email'), true, 'col-12');
field('password', 'Password', 'password', '', true, 'col-12');
echo '<div class="col-12"><button class="btn btn-primary w-100">Log in</button></div></form><div class="d-flex justify-content-between mt-3 small"><a href="' . url("auth/forgot.php?role=$role") . '">Forgot password?</a>';
if ($role !== 'admin') echo '<a href="' . url("auth/register-$role.php") . '">Create an account</a>';
echo '</div><a class="small text-center mt-2" href="' . url() . '">← All portals</a></div>';
page_end();
