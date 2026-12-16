<?php
require __DIR__ . '/../includes/init.php';
require ROOT . '/includes/jobs.php';
current_student();
page_start('Job Opportunities');
filter_bar(['title' => ['Title', 'text'], 'company' => ['Company', 'text'], 'location' => ['Location', 'text'], 'qualification' => ['Qualification', 'text']]);
$sql = OPEN_JOBS; $p = [today()];
foreach (['title' => 'j.title', 'company' => 'c.name', 'location' => 'j.location', 'qualification' => 'j.qualification'] as $k => $col)
    if (get($k) !== '') { $sql .= " AND $col LIKE ?"; $p[] = '%' . get($k) . '%'; }
table(['Job', 'Company', 'Location', 'Qualification', 'Salary', 'Deadline', ''], array_map(fn($j) => [e($j['title']), e($j['company']), e($j['location']), e($j['qualification']), e(salary($j)), e($j['deadline']),
    '<a class="btn btn-sm btn-primary" href="' . url('student/job.php?id=' . $j['id']) . '">View &amp; apply</a>'], all("$sql ORDER BY j.id DESC", $p)), 'No jobs match your search.');
page_end();
