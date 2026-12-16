<?php
require __DIR__ . '/../includes/init.php';
$token = get('token');
$u = $token ? row("SELECT u.id, r.base FROM users u JOIN roles r ON r.id=u.role_id WHERE u.reset_token_hash=? AND u.reset_expires>? AND u.status='active'", [hash('sha256', $token), now()]) : null;
$errors = [];
if ($u && is_post()) {
    $errors = password_errors((string)($_POST['password'] ?? ''), (string)($_POST['confirm'] ?? ''));
    if (!$errors) {
        update('users', ['password_hash' => password_hash($_POST['password'], PASSWORD_DEFAULT), 'reset_token_hash' => null, 'reset_expires' => null, 'failed_attempts' => 0, 'locked_until' => null], (int)$u['id']);
        audit('password_reset', '', (int)$u['id']);
        flash('success', 'Password changed. You can now log in.');
        redirect('auth/login.php?role=' . $u['base']);
    }
}
page_start('New password', true);
echo '<div class="card auth-card p-4"><h1 class="h4">Choose a new password</h1>';
if (!$u) echo '<div class="alert alert-danger">This reset link is invalid or has expired.</div><a href="' . url('auth/forgot.php') . '">Request a new link</a>';
else {
    errors_box($errors);
    echo '<form method="post" class="row g-3">' . csrf();
    field('password', 'New password', 'password', '', true, 'col-12');
    field('confirm', 'Confirm password', 'password', '', true, 'col-12');
    echo '<div class="col-12"><button class="btn btn-primary w-100">Save password</button></div></form>';
}
echo '</div>';
page_end();
