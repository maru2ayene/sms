<?php
require __DIR__ . '/../includes/init.php';
require ROOT . '/includes/student_form.php';
require_perm('students');
if (is_post() && in_array(post('action'), ['deactivate', 'activate', 'delete'], true)) {
    $s = row('SELECT * FROM students WHERE id=?', [(int)post('id')]) ?? abort(404, 'Student not found.');
    if (post('action') === 'delete') {
        try {
            q('DELETE FROM users WHERE id=?', [$s['user_id']]);       // cascades to the student and records
            flash('success', 'Student deleted.');
        } catch (PDOException $ex) { flash('danger', 'This student has records that block deletion. Deactivate the account instead.'); }
    } else {
        update('users', ['status' => post('action') === 'activate' ? 'active' : 'inactive'], (int)$s['user_id']);
        flash('success', 'Account status updated.');
    }
    audit(post('action') . '_student', $s['student_no']);
    back_here();
}
page_start('Manage Students');
echo '<p><a class="btn btn-primary" href="' . url('admin/student.php') . '"><i class="bi bi-plus-lg"></i> Add student</a></p>';
filter_bar(['search' => ['Name, ID or email', 'text'], 'department' => ['Department', 'select', options('SELECT id, name AS label FROM departments')],
    'year' => ['Year of study', 'select', array_combine(range(1, 6), range(1, 6))]]);
$where = ['1=1']; $p = [];
if ($s = get('search')) { $where[] = '(u.full_name LIKE ? OR s.student_no LIKE ? OR u.email LIKE ?)'; array_push($p, "%$s%", "%$s%", "%$s%"); }
if (get('department')) { $where[] = 's.department_id=?'; $p[] = (int)get('department'); }
if (get('year')) { $where[] = 's.year_level=?'; $p[] = (int)get('year'); }
$rows = array_map(fn($r) => [e($r['student_no']), e($r['full_name']), e($r['email']), e($r['dept']), (int)$r['year_level'], badge($r['academic_status']), badge($r['status']),
    '<a class="btn btn-sm btn-outline-primary m-1" href="' . url('admin/student.php?id=' . $r['id']) . '">Edit / records</a>' .
    ($r['status'] === 'active' ? action_btn('deactivate', (int)$r['id'], 'Deactivate', 'outline-warning', 'Deactivate this account?') : action_btn('activate', (int)$r['id'], 'Activate', 'outline-success')) .
    action_btn('delete', (int)$r['id'], 'Delete', 'outline-danger', 'Permanently delete this student and all their records?')],
    all('SELECT s.*, u.full_name, u.email, u.status, d.code AS dept FROM students s JOIN users u ON u.id=s.user_id JOIN departments d ON d.id=s.department_id WHERE ' . implode(' AND ', $where) . ' ORDER BY s.id DESC', $p));
table(['Student ID', 'Name', 'Email', 'Dept', 'Year', 'Academic status', 'Account', 'Actions'], $rows);
page_end();
