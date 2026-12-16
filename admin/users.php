<?php
require __DIR__ . '/../includes/init.php';
$me = require_perm('users');
$super = $me['permissions'] === '*';
$perms = ['students', 'employers', 'departments', 'courses', 'grades', 'jobs', 'reports', 'users', 'settings', 'audit'];
$errors = [];
if (is_post()) {
    $a = post('action');
    if (in_array($a, ['deactivate', 'activate'], true)) {
        $t = row('SELECT u.id, u.email, r.permissions, r.base FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id=?', [(int)post('id')]) ?? abort(404, 'User not found.');
        if ($t['id'] == $me['id']) flash('danger', 'You cannot deactivate your own account.');
        elseif ($t['base'] === 'admin' && !$super) flash('danger', 'Only a Super Admin can manage administrator accounts.');
        else { update('users', ['status' => $a === 'activate' ? 'active' : 'inactive'], (int)$t['id']); audit("{$a}_user", $t['email']); flash('success', 'User updated.'); }
        back_here();
    }
    // Creating administrators and roles changes who holds power, so it is Super Admin only
    if (!$super) abort(403, 'Only a Super Admin can create administrators or change roles.');
    if ($a === 'add_admin') {
        $errors = required(['full_name' => 'Name', 'email' => 'Email', 'role_id' => 'Role']);
        if (!filter_var(post('email'), FILTER_VALIDATE_EMAIL) || email_taken(post('email'))) $errors[] = 'Enter a valid email that is not already used.';
        if (!val("SELECT 1 FROM roles WHERE id=? AND base='admin'", [(int)post('role_id')])) $errors[] = 'Choose an admin role.';
        $errors = array_merge($errors, password_errors((string)($_POST['password'] ?? ''), (string)($_POST['password'] ?? '')));
        if (!$errors) {
            insert('users', ['full_name' => post('full_name'), 'email' => strtolower(post('email')), 'role_id' => (int)post('role_id'), 'password_hash' => password_hash($_POST['password'], PASSWORD_DEFAULT), 'created_at' => now()]);
            audit('add_admin', post('email')); flash('success', 'Administrator added.'); back_here();
        }
    }
    if ($a === 'save_role') {
        $chosen = implode(',', array_intersect($perms, (array)($_POST['perms'] ?? [])));
        $rid = (int)post('id');
        if ($rid) {
            q("UPDATE roles SET permissions=? WHERE id=? AND base='admin' AND permissions<>'*'", [$chosen, $rid]);
            audit('update_role', "role $rid: $chosen"); flash('success', 'Permissions saved.'); back_here();
        } elseif (post('name') === '' || val('SELECT 1 FROM roles WHERE name=?', [post('name')])) $errors[] = 'Enter a new, unique role name.';
        else { insert('roles', ['name' => post('name'), 'base' => 'admin', 'permissions' => $chosen]); audit('add_role', post('name')); flash('success', 'Role created.'); back_here(); }
    }
}
page_start('Manage Users, Roles & Permissions');
errors_box($errors);
if ($super) {
    echo '<form method="post" class="card p-3 mb-3"><h2 class="h6">Add administrator</h2><div class="row g-2 align-items-end">' . csrf() . '<input type="hidden" name="action" value="add_admin">';
    field('full_name', 'Name', 'text', post('full_name'), true, 'col-md-3');
    field('email', 'Email', 'email', post('email'), true, 'col-md-3');
    field('password', 'Password', 'password', '', true, 'col-md-3');
    field('role_id', 'Role', 'select', post('role_id'), true, 'col-md-2', options("SELECT id, name AS label FROM roles WHERE base='admin'"));
    echo '<div class="col-md-1"><button class="btn btn-primary">Add</button></div></div></form>';
    echo '<div class="row g-3 mb-3">';
    foreach ([...all("SELECT * FROM roles WHERE base='admin' AND permissions<>'*'"), ['id' => 0, 'name' => 'New role', 'permissions' => '']] as $role) {
        echo '<div class="col-md-6"><form method="post" class="card p-3 h-100">' . csrf() . '<input type="hidden" name="action" value="save_role"><input type="hidden" name="id" value="' . (int)$role['id'] . '"><h2 class="h6">' . e($role['name']) . '</h2>';
        if (!$role['id']) echo '<input class="form-control mb-2" name="name" placeholder="Role name" aria-label="Role name">';
        echo '<div>';
        foreach ($perms as $p) echo '<label class="me-3"><input type="checkbox" class="form-check-input" name="perms[]" value="' . $p . '"' . (in_array($p, explode(',', $role['permissions']), true) ? ' checked' : '') . '> ' . ucfirst($p) . '</label>';
        echo '</div><div><button class="btn btn-sm btn-primary mt-2">Save role</button></div></form></div>';
    }
    echo '</div>';
}
filter_bar(['search' => ['Name or email', 'text']]);
$s = '%' . get('search') . '%';
table(['Name', 'Email', 'Role', 'Last login', 'Status', 'Actions'], array_map(fn($r) => [e($r['full_name']), e($r['email']), e($r['role']), e($r['last_login'] ?? 'never'), badge($r['status']),
    $r['id'] == $me['id'] ? '' : ($r['status'] === 'active' ? action_btn('deactivate', (int)$r['id'], 'Deactivate', 'outline-warning', 'Deactivate this user?') : action_btn('activate', (int)$r['id'], 'Activate', 'outline-success'))],
    all('SELECT u.*, r.name AS role FROM users u JOIN roles r ON r.id=u.role_id WHERE u.full_name LIKE ? OR u.email LIKE ? ORDER BY u.id', [$s, $s])));
page_end();
