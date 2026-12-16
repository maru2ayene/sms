<?php
require __DIR__ . '/../includes/init.php';
if (is_post()) {
    if (user()) audit('logout');
    $_SESSION = [];
    session_destroy();
    setcookie(session_name(), '', time() - 3600, '/');
}
redirect('index.php');
