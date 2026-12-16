<?php
require __DIR__ . '/../includes/init.php';
$s = current_student();
$res = array_filter(results((int)$s['id']), fn($r) => $r['letter'] !== null);
$terms = [];
foreach ($res as $r) $terms["{$r['year']} {$r['semester']}"][] = $r;
page_start('Academic Results');
cards(['Current GPA' => [number_format(current_gpa($res), 2), 'graph-up'], 'CGPA' => [number_format(gpa($res)[0], 2), 'award'], 'Credits graded' => [gpa($res)[1], 'stack']]);
if ($terms) { echo '<div class="row g-3 mb-3">'; chart('Average score by semester', 'bar', array_map(fn($l) => round(array_sum(array_column($l, 'score')) / count($l)), $terms), 'col-12'); echo '</div>'; }
table(['Year', 'Semester', 'Code', 'Course', 'Credits', 'Score', 'Grade', 'Points'], array_map(fn($r) => [e($r['year']), e($r['semester']), e($r['code']), e($r['title']), (int)$r['credits'], e($r['score']), e($r['letter']), e($r['points'])], $res), 'No results published yet.');
page_end();
