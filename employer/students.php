<?php
require __DIR__ . '/../includes/init.php';
current_employer(true);
page_start('Find Students');
filter_bar(['search' => ['Name or skill', 'text'], 'program' => ['Program', 'select', options('SELECT id, name AS label FROM programs ORDER BY name')],
    'year' => ['Year of study', 'select', array_combine(range(1, 6), range(1, 6))], 'min_gpa' => ['Minimum CGPA', 'text']]);
$where = ["u.status='active'", "s.academic_status IN ('enrolled','graduated')"]; $p = [];
if ($x = get('search')) { $where[] = '(u.full_name LIKE ? OR s.skills LIKE ?)'; array_push($p, "%$x%", "%$x%"); }
if (get('program')) { $where[] = 's.program_id=?'; $p[] = (int)get('program'); }
if (get('year')) { $where[] = 's.year_level=?'; $p[] = (int)get('year'); }
$rows = [];
foreach (all('SELECT s.*, u.full_name, p.name AS program FROM students s JOIN users u ON u.id=s.user_id JOIN programs p ON p.id=s.program_id WHERE ' . implode(' AND ', $where) . ' ORDER BY u.full_name LIMIT 500', $p) as $s) {
    [$cgpa] = gpa(results((int)$s['id']));
    if (is_numeric(get('min_gpa')) && $cgpa < (float)get('min_gpa')) continue;
    $rows[] = [e($s['full_name']), e($s['program']), (int)$s['year_level'], number_format($cgpa, 2), e($s['skills']), '<a class="btn btn-sm btn-primary" href="' . url('employer/student.php?id=' . $s['id']) . '">View profile</a>'];
}
table(['Name', 'Program', 'Year', 'CGPA', 'Skills', ''], $rows);
page_end();
