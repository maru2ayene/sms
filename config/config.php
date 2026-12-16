<?php
// Application settings
define('SESSION_TIMEOUT', 1800);          // seconds of inactivity before logout
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCK_MINUTES', 15);
define('MAX_UPLOAD_BYTES', 2 * 1024 * 1024);
// XAMPP has no mail server by default. When true, the password reset link is shown on screen,
// but ONLY to a browser on the same computer (localhost). Set to false on a real server.
define('SHOW_RESET_LINK_ON_LOCALHOST', true);
date_default_timezone_set('Africa/Nairobi');
