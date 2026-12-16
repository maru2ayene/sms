<?php
require __DIR__ . '/../includes/init.php';
$me = require_role('student', 'employer', 'admin');
if (is_post()) { q('UPDATE notifications SET is_read=1 WHERE user_id=?', [$me['id']]); back_here(); }
page_start('Notifications');
echo '<form method="post" class="mb-3">' . csrf() . '<button class="btn btn-outline-primary">Mark all as read</button></form>';
table(['', 'Message', 'When', ''], array_map(fn($n) => [$n['is_read'] ? '' : '<span class="badge text-bg-primary">New</span>', e($n['message']), e($n['created_at']),
    $n['link'] ? '<a href="' . e(url($n['link'])) . '">Open</a>' : ''], all('SELECT * FROM notifications WHERE user_id=? ORDER BY id DESC LIMIT 200', [$me['id']])), 'No notifications yet.');
page_end();
