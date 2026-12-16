<?php
require __DIR__ . '/../includes/init.php';
require ROOT . '/includes/export.php';
$u = require_role('student', 'admin');
if ($u['base'] === 'admin' && !can('grades') && !can('students')) abort(403, 'Your admin role cannot view transcripts.');
// Students can only ever see their own transcript
$sid = $u['base'] === 'student' ? current_student()['id'] : (int)get('student');
$s = row('SELECT s.*, u.full_name, d.name AS department, p.name AS program FROM students s JOIN users u ON u.id=s.user_id JOIN departments d ON d.id=s.department_id JOIN programs p ON p.id=s.program_id WHERE s.id=?', [$sid]) ?? abort(404, 'Student not found.');
$res = array_values(array_filter(results((int)$s['id']), fn($r) => $r['letter'] !== null));
[$cgpa, $credits] = gpa($res);
$terms = [];
foreach ($res as $r) $terms["{$r['year']} - {$r['semester']}"][] = $r;
$info = [setting('institution'), "Student: {$s['full_name']} ({$s['student_no']})", "Program: {$s['program']}, {$s['department']}", "CGPA: " . number_format($cgpa, 2) . "   Credits graded: $credits"];

if (is_post() && post('action') === 'pdf') {
    $ref = 'TR-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
    insert('transcripts', ['student_id' => $s['id'], 'reference_no' => $ref, 'cgpa' => $cgpa, 'credits' => $credits, 'generated_by' => $u['id'], 'generated_at' => now()]);
    audit('transcript_generated', "{$s['student_no']} $ref");
    $rows = [];
    foreach ($terms as $term => $list) foreach ($list as $r) $rows[] = [$term, $r['code'], $r['title'], $r['credits'], $r['score'], $r['letter'], number_format(gpa($list)[0], 2)];
    pdf_download("transcript-{$s['student_no']}", 'Academic Transcript', [...$info, "Reference: $ref   Issued: " . date('d M Y')], ['Term', 'Code', 'Course', 'Credits', 'Score', 'Grade', 'Term GPA'], $rows);
}
page_start('Transcript');
echo '<div class="card p-3 mb-3">' . implode('<br>', array_map('e', $info)) . '</div>';
echo '<form method="post" class="mb-3 no-print" data-download="1">' . csrf() . '<input type="hidden" name="action" value="pdf"><button class="btn btn-primary"><i class="bi bi-download"></i> Download PDF</button> <button type="button" class="btn btn-outline-secondary" onclick="print()">Print</button></form>';
foreach ($terms as $term => $list) {
    echo '<h2 class="h6 mt-3">' . e($term) . ' — GPA ' . number_format(gpa($list)[0], 2) . '</h2>';
    table(['Code', 'Course', 'Credits', 'Score', 'Grade'], array_map(fn($r) => [e($r['code']), e($r['title']), (int)$r['credits'], e($r['score']), e($r['letter'])], $list));
}
if (!$terms) echo '<div class="alert alert-info">No grades have been published yet.</div>';
page_end();
