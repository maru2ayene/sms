<?php
require __DIR__ . '/../includes/init.php';
require ROOT . '/includes/export.php';
require_perm('reports');
$reports = [
  'students' => ['Student Report', ['Student ID', 'Name', 'Email', 'Department', 'Program', 'Year', 'Status'], fn() => all('SELECT s.student_no, u.full_name, u.email, d.name AS d, p.name AS p, s.year_level, s.academic_status FROM students s JOIN users u ON u.id=s.user_id JOIN departments d ON d.id=s.department_id JOIN programs p ON p.id=s.program_id ORDER BY s.student_no')],
  'employers' => ['Employer Report', ['Employer ID', 'Company', 'Industry', 'Contact', 'Email', 'Status', 'Jobs'], fn() => all('SELECT e.employer_no, c.name, c.industry, e.contact_person, u.email, e.approval_status, (SELECT COUNT(*) FROM jobs j WHERE j.company_id=c.id) AS n FROM employers e JOIN companies c ON c.employer_id=e.id JOIN users u ON u.id=e.user_id ORDER BY e.employer_no')],
  'academic' => ['Academic Report', ['Student ID', 'Name', 'Program', 'Courses graded', 'Credits', 'CGPA'], function () {
      return array_map(function ($s) {
          $r = results((int)$s['id']); [$g, $c] = gpa($r);
          return [$s['student_no'], $s['full_name'], $s['p'], count(array_filter($r, fn($x) => $x['letter'] !== null)), $c, number_format($g, 2)];
      }, all('SELECT s.id, s.student_no, u.full_name, p.name AS p FROM students s JOIN users u ON u.id=s.user_id JOIN programs p ON p.id=s.program_id ORDER BY s.student_no'));
  }],
  'applications' => ['Job Application Report', ['Student', 'Job', 'Company', 'Applied', 'Status'], fn() => all('SELECT u.full_name, j.title, c.name, a.applied_at, a.status FROM job_applications a JOIN students s ON s.id=a.student_id JOIN users u ON u.id=s.user_id JOIN jobs j ON j.id=a.job_id JOIN companies c ON c.id=j.company_id ORDER BY a.id')],
];
$key = isset($reports[get('type')]) ? get('type') : 'students';
[$title, $heads, $data] = $reports[$key];
$rows = array_map('array_values', $data());
if (get('format') === 'pdf') { audit('report_export', "$key pdf"); pdf_download("$key-report", $title, [setting('institution') . ' - ' . date('d M Y H:i')], $heads, $rows); }
if (get('format') === 'xlsx') { audit('report_export', "$key xlsx"); xlsx_download("$key-report", $heads, $rows); }
page_start('Reports');
echo '<div class="d-flex flex-wrap gap-2 mb-3">';
foreach ($reports as $k => $r) echo '<a class="btn btn-' . ($k === $key ? 'primary' : 'outline-primary') . '" href="?type=' . $k . '">' . $r[0] . '</a>';
echo '<span class="ms-auto"></span><a class="btn btn-outline-danger" href="?type=' . $key . '&format=pdf"><i class="bi bi-file-pdf"></i> PDF</a><a class="btn btn-outline-success" href="?type=' . $key . '&format=xlsx"><i class="bi bi-file-earmark-excel"></i> Excel</a></div>';
table($heads, array_map(fn($r) => array_map('e', $r), $rows));
page_end();
