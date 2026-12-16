<?php
require __DIR__ . '/../includes/init.php';
$me = require_role('student', 'employer', 'admin');
if ($me['base'] === 'employer') current_employer(true);
// Who may this user write to? Students <-> approved employers; administrators <-> everyone.
$approved = "EXISTS (SELECT 1 FROM employers e WHERE e.user_id=u.id AND e.approval_status='approved')";
$allowed = ['student' => "(r.base='admin' OR (r.base='employer' AND $approved))", 'employer' => "r.base IN ('student','admin')", 'admin' => '1=1'][$me['base']];
$contacts = [];
foreach (all("SELECT u.id, u.full_name, r.base, c.name AS company FROM users u JOIN roles r ON r.id=u.role_id LEFT JOIN employers em ON em.user_id=u.id LEFT JOIN companies c ON c.employer_id=em.id
    WHERE u.status='active' AND u.id<>? AND $allowed ORDER BY u.full_name", [$me['id']]) as $c)
    $contacts[$c['id']] = $c['full_name'] . ' — ' . ($c['company'] ?: ucfirst($c['base']));
$with = (int)get('with');
if ($with && !isset($contacts[$with])) abort(403, 'You cannot message this user.');
if (is_post() && $with) {
    $body = mb_substr(post('body'), 0, 5000);
    if ($body === '') flash('danger', 'Write a message first.');
    else {
        insert('messages', ['sender_id' => $me['id'], 'receiver_id' => $with, 'body' => $body, 'created_at' => now()]);
        notify($with, "New message from {$me['full_name']}", 'shared/messages.php?with=' . $me['id']);
    }
    back_here();
}
if ($with) q('UPDATE messages SET is_read=1 WHERE sender_id=? AND receiver_id=?', [$with, $me['id']]);
page_start('Messages');
echo '<div class="row g-3"><div class="col-lg-4"><form method="get" class="card p-3 mb-3"><label class="form-label" for="with">New conversation</label><select id="with" name="with" class="form-select" required><option value="">Choose…</option>';
foreach ($contacts as $id => $n) echo '<option value="' . $id . '">' . e($n) . '</option>';
echo '</select><button class="btn btn-sm btn-primary mt-2">Open</button></form><div class="card list-group list-group-flush">';
$seen = [];
foreach (all('SELECT * FROM messages WHERE sender_id=? OR receiver_id=? ORDER BY id DESC', [$me['id'], $me['id']]) as $m) {
    $other = $m['sender_id'] == $me['id'] ? $m['receiver_id'] : $m['sender_id'];
    if (isset($seen[$other]) || !isset($contacts[$other])) continue;
    $seen[$other] = 1;
    echo '<a class="list-group-item list-group-item-action' . ($other == $with ? ' active' : '') . '" href="?with=' . (int)$other . '"><b>' . e($contacts[$other]) . '</b><div class="small text-truncate">' . e($m['body']) . '</div></a>';
}
echo '</div></div><div class="col-lg-8">';
if ($with) {
    echo '<div class="card p-3"><h2 class="h6">' . e($contacts[$with]) . '</h2>';
    foreach (all('SELECT * FROM messages WHERE (sender_id=? AND receiver_id=?) OR (sender_id=? AND receiver_id=?) ORDER BY id', [$me['id'], $with, $with, $me['id']]) as $m) {
        $mine = $m['sender_id'] == $me['id'];
        echo '<div class="p-2 mb-2 rounded-3 ' . ($mine ? 'bg-primary text-white ms-auto' : 'bg-light me-auto') . '" style="max-width:80%"><div class="pre">' . e($m['body']) . '</div><div class="small opacity-75">' . e($m['created_at']) . '</div></div>';
    }
    echo '<form method="post" class="mt-2">' . csrf() . '<textarea class="form-control mb-2" name="body" rows="3" maxlength="5000" required aria-label="Message"></textarea><button class="btn btn-primary">Send</button></form></div>';
} else echo '<div class="alert alert-info">Choose a conversation or start a new one.</div>';
echo '</div></div>';
page_end();
