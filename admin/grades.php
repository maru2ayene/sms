<?php
require __DIR__ . '/../includes/init.php';
$me = require_perm('grades');
if (is_post()) {
    $saved = 0; $bad = 0;
    foreach ((array)($_POST['score'] ?? []) as $scId => $score) {
        if (!is_string($score) || trim($score) === '') continue;
        if (!is_numeric($score) || $score < 0 || $score > 100) { $bad++; continue; }
        $sc = row('SELECT sc.id, s.user_id, s.student_no, c.code FROM student_courses sc JOIN students s ON s.id=sc.student_id JOIN courses c ON c.id=sc.course_id WHERE sc.id=?', [(int)$scId]);
        if (!$sc) continue;
        $score = round((float)$score, 2);
        $old = val('SELECT score FROM grades WHERE student_course_id=?', [$sc['id']]);
        if ($old !== false && (float)$old === $score) continue;
        [$letter, $points] = grade_for($score);
        $data = ['score' => $score, 'letter' => $letter, 'points' => $points, 'entered_by' => $me['id'], 'updated_at' => now()];
        $old === false ? insert('grades', $data + ['student_course_id' => $sc['id']]) : update('grades', $data, (int)val('SELECT id FROM grades WHERE student_course_id=?', [$sc['id']]));
        update('student_courses', ['status' => 'completed'], (int)$sc['id']);
        notify((int)$sc['user_id'], "Grade published for {$sc['code']}.", 'student/results.php');
        audit('grade_saved', "{$sc['student_no']} {$sc['code']}: $score");
        $saved++;
    }
    flash($bad ? 'warning' : 'success', "$saved grade(s) saved." . ($bad ? " $bad entry(ies) ignored: scores must be 0-100." : ''));
    back_here();
}
page_start('Manage Grades');
filter_bar(['course' => ['Course', 'select', options('SELECT id, title AS label FROM courses ORDER BY title')],
    'semester' => ['Semester', 'select', array_column(array_map(fn($x) => ['id' => $x['id'], 'label' => "{$x['year']} {$x['name']}"], all('SELECT s.id, s.name, y.name AS year FROM semesters s JOIN academic_years y ON y.id=s.academic_year_id ORDER BY y.start_date DESC, s.name')), 'label', 'id')],
    'search' => ['Student name or ID', 'text']]);
$where = ['1=1']; $p = [];
if (get('course')) { $where[] = 'sc.course_id=?'; $p[] = (int)get('course'); }
if (get('semester')) { $where[] = 'sc.semester_id=?'; $p[] = (int)get('semester'); }
if ($s = get('search')) { $where[] = '(u.full_name LIKE ? OR st.student_no LIKE ?)'; array_push($p, "%$s%", "%$s%"); }
$rows = array_map(fn($r) => [e($r['student_no']), '<a href="' . url('admin/student.php?id=' . $r['sid']) . '">' . e($r['full_name']) . '</a>', e($r['code']), e("{$r['year']} {$r['semester']}"),
    '<input class="form-control form-control-sm" style="width:100px" type="number" step="0.01" min="0" max="100" name="score[' . $r['id'] . ']" value="' . e($r['score']) . '" aria-label="Score">', e($r['letter'] ?? '—')],
    all('SELECT sc.id, st.id AS sid, st.student_no, u.full_name, c.code, sm.name AS semester, y.name AS year, g.score, g.letter FROM student_courses sc JOIN students st ON st.id=sc.student_id JOIN users u ON u.id=st.user_id
        JOIN courses c ON c.id=sc.course_id JOIN semesters sm ON sm.id=sc.semester_id JOIN academic_years y ON y.id=sm.academic_year_id LEFT JOIN grades g ON g.student_course_id=sc.id
        WHERE ' . implode(' AND ', $where) . ' ORDER BY c.code, u.full_name LIMIT 300', $p));
echo '<p class="small text-muted">Grading: A 70-100 (4.0), B 60-69 (3.0), C 50-59 (2.0), D 40-49 (1.0), F below 40. GPA and CGPA are credit-weighted and update automatically.</p><form method="post">' . csrf();
table(['Student ID', 'Student', 'Course', 'Semester', 'Score', 'Grade'], $rows, 'No enrolments. Enrol students from Manage Students.');
echo '<button class="btn btn-primary mt-3">Save grades</button></form>';
page_end();
