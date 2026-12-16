<?php
require __DIR__ . '/../includes/init.php';
current_employer(true);
$s = row("SELECT s.*, u.full_name, u.email, p.name AS program, d.name AS department FROM students s JOIN users u ON u.id=s.user_id JOIN programs p ON p.id=s.program_id
    JOIN departments d ON d.id=s.department_id WHERE s.id=? AND u.status='active'", [(int)get('id')]) ?? abort(404, 'Student not found.');
page_start($s['full_name']);
echo '<div class="card p-3">';
if ($s['photo']) echo '<img class="avatar mb-2" src="' . url('uploads/public/' . $s['photo']) . '" alt="Profile picture">';
foreach (['Program' => "{$s['program']}, {$s['department']}", 'Year of study' => $s['year_level'], 'CGPA' => number_format(gpa(results((int)$s['id']))[0], 2), 'Skills' => $s['skills'] ?: '—', 'Email' => $s['email']] as $k => $v)
    echo '<p class="mb-1"><b>' . $k . ':</b> ' . e($v) . '</p>';
echo '<h2 class="h6 mt-3">CVs</h2><ul>';
foreach (all('SELECT * FROM student_cv WHERE student_id=? ORDER BY id DESC', [$s['id']]) as $c) echo '<li><a href="' . url('shared/download.php?type=cv&id=' . $c['id']) . '">' . e($c['original_name']) . '</a></li>';
echo '</ul><div><a class="btn btn-primary" href="' . url('shared/messages.php?with=' . $s['user_id']) . '">Send message</a></div></div>';
page_end();
