<?php
require __DIR__ . '/../includes/init.php';
$s = current_student();
page_start('My Courses');
table(['Year', 'Semester', 'Code', 'Course', 'Credits', 'Status'], array_map(fn($r) => [e($r['year']), e($r['semester']), e($r['code']), e($r['title']), (int)$r['credits'], badge($r['status'])], results((int)$s['id'])), 'You have no registered courses yet.');
page_end();
