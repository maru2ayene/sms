<?php
// Private documents are never served directly; every download is permission checked here.
require __DIR__ . '/../includes/init.php';
$u = require_role('student', 'employer', 'admin');
$id = (int)get('id');
if (get('type') === 'cv') {
    $f = row('SELECT cv.*, s.user_id FROM student_cv cv JOIN students s ON s.id=cv.student_id WHERE cv.id=?', [$id]);
    $ok = $f && ($u['base'] === 'student' ? $f['user_id'] == $u['id'] : ($u['base'] === 'employer' ? current_employer()['approval_status'] === 'approved' : can('students') || can('jobs')));
    $file = $f['file_name'] ?? ''; $label = $f['original_name'] ?? '';
} else {
    $ok = $u['base'] === 'admin' && can('employers');
    $file = (string)val('SELECT verification_doc FROM companies WHERE employer_id=?', [$id]);
    $label = 'verification.' . pathinfo($file, PATHINFO_EXTENSION);
}
$path = ROOT . '/uploads/private/' . basename($file);
if (!$ok) abort(403, 'You are not allowed to download this file.');
if (!$file || !is_file($path)) abort(404, 'File not found.');
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._ -]/', '_', $label) . '"');
header('Content-Length: ' . filesize($path));
readfile($path);
