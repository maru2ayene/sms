<?php
// One add / edit / delete screen for the simple academic tables.
require __DIR__ . '/../includes/init.php';
$deps = fn() => options('SELECT id, name AS label FROM departments ORDER BY name');
$config = [
  'departments' => ['title' => 'Departments', 'perm' => 'departments', 'fields' => [
      'code' => ['Code', 'text'], 'name' => ['Name', 'text'], 'description' => ['Description', 'textarea', false]]],
  'programs' => ['title' => 'Programs', 'perm' => 'departments', 'fields' => [
      'department_id' => ['Department', 'select', true, $deps], 'code' => ['Code', 'text'], 'name' => ['Name', 'text'], 'duration_years' => ['Duration (years)', 'number']]],
  'courses' => ['title' => 'Courses', 'perm' => 'courses', 'fields' => [
      'department_id' => ['Department', 'select', true, $deps], 'code' => ['Course code', 'text'], 'title' => ['Title', 'text'],
      'credits' => ['Credits', 'number'], 'year_level' => ['Academic year (1-6)', 'number']]],
  'academic_years' => ['title' => 'Academic Years', 'perm' => 'settings', 'fields' => [
      'name' => ['Name (e.g. 2026/2027)', 'text'], 'start_date' => ['Start date', 'date'], 'end_date' => ['End date', 'date'],
      'is_current' => ['Current?', 'select', true, fn() => [0 => 'No', 1 => 'Yes']]]],
  'semesters' => ['title' => 'Semesters', 'perm' => 'settings', 'fields' => [
      'academic_year_id' => ['Academic year', 'select', true, fn() => options('SELECT id, name AS label FROM academic_years ORDER BY start_date DESC')],
      'name' => ['Name', 'text'], 'is_current' => ['Current?', 'select', true, fn() => [0 => 'No', 1 => 'Yes']]]],
];
$t = isset($config[get('t')]) ? get('t') : 'departments';     // whitelist: safe to use as a table name
$cfg = $config[$t];
require_perm($cfg['perm']);
$errors = [];
$edit = get('id') ? row("SELECT * FROM $t WHERE id=?", [(int)get('id')]) : null;

if (is_post()) {
    if (post('action') === 'delete') {
        try {
            q("DELETE FROM $t WHERE id=?", [(int)post('id')]);
            audit("delete_$t", 'id ' . (int)post('id'));
            flash('success', 'Deleted.');
        } catch (PDOException $ex) { flash('danger', 'Cannot delete: other records still use this item.'); }
        redirect("admin/manage.php?t=$t");
    }
    $d = [];
    foreach ($cfg['fields'] as $k => $f) {
        $d[$k] = post($k);
        if ($d[$k] === '' && ($f[2] ?? true)) $errors[] = "{$f[0]} is required.";
        elseif ($f[1] === 'number' && (!ctype_digit($d[$k]) || (int)$d[$k] < 1 || (int)$d[$k] > 30)) $errors[] = "{$f[0]} must be a whole number from 1 to 30.";
        elseif ($f[1] === 'date' && !valid_date($d[$k])) $errors[] = "{$f[0]} is not a valid date.";
        elseif ($f[1] === 'select' && !array_key_exists($d[$k], $f[3]())) $errors[] = "Choose a valid {$f[0]}.";
    }
    if ($t === 'academic_years' && !$errors && $d['end_date'] <= $d['start_date']) $errors[] = 'End date must be after the start date.';
    if (!$errors) {
        try {
            db()->beginTransaction();
            if (!empty($d['is_current'])) q("UPDATE $t SET is_current=0");
            $edit ? update($t, $d, (int)$edit['id']) : insert($t, $d);
            db()->commit();
            audit(($edit ? 'update_' : 'add_') . $t, $d['name'] ?? $d['code'] ?? '');
            flash('success', 'Saved.');
            redirect("admin/manage.php?t=$t");
        } catch (PDOException $ex) { db()->rollBack(); $errors[] = 'Could not save: that code or name already exists.'; }
    }
}
page_start($cfg['title']);
errors_box($errors);
echo '<form method="post" class="card p-3 mb-3"><h2 class="h6">' . ($edit ? 'Edit record' : 'Add new') . '</h2><div class="row g-3">' . csrf();
foreach ($cfg['fields'] as $k => $f) field($k, $f[0], $f[1], $_POST[$k] ?? $edit[$k] ?? '', $f[2] ?? true, 'col-md-4', isset($f[3]) ? $f[3]() : []);
echo '<div class="col-12"><button class="btn btn-primary">' . ($edit ? 'Update' : 'Add') . '</button>' . ($edit ? ' <a class="btn btn-light" href="?t=' . $t . '">Cancel</a>' : '') . '</div></div></form>';
$rows = [];
foreach (all("SELECT * FROM $t ORDER BY id") as $r) {
    $cells = [];
    foreach ($cfg['fields'] as $k => $f) $cells[] = e(isset($f[3]) ? ($f[3]()[$r[$k]] ?? '') : $r[$k]);
    $cells[] = '<a class="btn btn-sm btn-outline-primary" href="?t=' . $t . '&id=' . $r['id'] . '">Edit</a> ' . action_btn('delete', (int)$r['id'], 'Delete', 'outline-danger', 'Delete this record?');
    $rows[] = $cells;
}
table([...array_column(array_values($cfg['fields']), 0), 'Actions'], $rows);
page_end();
