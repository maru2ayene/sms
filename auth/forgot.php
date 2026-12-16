<?php
require __DIR__ . '/../includes/init.php';
$link = null;
if (is_post()) {
    $u = row("SELECT id,email FROM users WHERE email=? AND status='active'", [strtolower(post('email'))]);
    if ($u) {
        $token = bin2hex(random_bytes(32));
        update('users', ['reset_token_hash' => hash('sha256', $token), 'reset_expires' => date('Y-m-d H:i:s', time() + 3600)], (int)$u['id']);
        $full = (empty($_SERVER['HTTPS']) ? 'http' : 'https') . '://' . $_SERVER['SERVER_NAME'] . url("auth/reset.php?token=$token");
        @mail($u['email'], 'Password reset', "Reset your password (valid for 1 hour):\n$full");
        audit('password_reset_requested', $u['email'], (int)$u['id']);
        if (SHOW_RESET_LINK_ON_LOCALHOST && in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1'], true)) $link = url("auth/reset.php?token=$token");
    }
    flash('success', 'If that email is registered, a reset link has been sent.');
}
page_start('Forgot password', true);
echo '<div class="card auth-card p-4"><h1 class="h4">Reset your password</h1><form method="post" class="row g-3">' . csrf();
field('email', 'Email', 'email', '', true, 'col-12');
echo '<div class="col-12"><button class="btn btn-primary w-100">Send reset link</button></div></form>';
if ($link) echo '<div class="alert alert-info mt-3">Local testing mode: <a href="' . e($link) . '">open the reset link</a></div>';
echo '<a class="small mt-3" href="' . url() . '">← All portals</a></div>';
page_end();
