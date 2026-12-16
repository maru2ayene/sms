<?php
require __DIR__ . '/../includes/init.php';
$me = require_role('student', 'employer', 'admin');
$errors = [];
if (is_post()) {
    if (!password_verify((string)($_POST['current'] ?? ''), $me['password_hash'])) $errors[] = 'Current password is incorrect.';
    $errors = array_merge($errors, password_errors((string)($_POST['password'] ?? ''), (string)($_POST['confirm'] ?? '')));
    if (!$errors) {
        $hash = password_hash($_POST['password'], PASSWORD_DEFAULT);
        update('users', ['password_hash' => $hash], (int)$me['id']);
        sign_in(['id' => $me['id'], 'password_hash' => $hash]);     // keeps this session, ends all others
        audit('password_changed');
        flash('success', 'Password changed.');
        back_here();
    }
}
page_start('Change Password');
errors_box($errors);
echo '<form method="post" class="card p-3" style="max-width:480px"><div class="row g-3">' . csrf();
field('current', 'Current password', 'password', '', true, 'col-12');
field('password', 'New password', 'password', '', true, 'col-12');
field('confirm', 'Confirm new password', 'password', '', true, 'col-12');
echo '<div class="col-12"><button class="btn btn-primary">Change password</button></div></div></form>';
page_end();
