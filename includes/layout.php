<?php
function menu_for(string $base): array
{
    if ($base === 'student') return ['student/dashboard.php' => ['Dashboard', 'speedometer2'], 'student/profile.php' => ['My Profile', 'person'],
        'student/courses.php' => ['My Courses', 'book'], 'student/results.php' => ['Academic Results', 'award'], 'shared/transcript.php' => ['Transcript', 'file-earmark-text'],
        'student/jobs.php' => ['Job Opportunities', 'briefcase'], 'student/applications.php' => ['My Applications', 'send'], 'shared/messages.php' => ['Messages', 'chat-dots'],
        'shared/notifications.php' => ['Notifications', 'bell'], 'shared/settings.php' => ['Settings', 'gear']];
    if ($base === 'employer') return ['employer/dashboard.php' => ['Dashboard', 'speedometer2'], 'employer/company.php' => ['Company Profile', 'building'],
        'employer/job-edit.php' => ['Post New Job', 'plus-square'], 'employer/jobs.php' => ['Manage Jobs', 'briefcase'], 'employer/students.php' => ['Find Students', 'search'],
        'employer/applications.php' => ['Applications', 'inboxes'], 'employer/applications.php?status=Shortlisted' => ['Shortlisted Students', 'star'],
        'shared/messages.php' => ['Messages', 'chat-dots'], 'shared/notifications.php' => ['Notifications', 'bell'], 'shared/settings.php' => ['Settings', 'gear']];
    $items = ['admin/dashboard.php' => ['Dashboard', 'speedometer2', null], 'admin/students.php' => ['Manage Students', 'mortarboard', 'students'],
        'admin/employers.php' => ['Manage Employers', 'building', 'employers'], 'admin/manage.php?t=departments' => ['Manage Departments', 'diagram-3', 'departments'],
        'admin/manage.php?t=programs' => ['Manage Programs', 'collection', 'departments'], 'admin/manage.php?t=courses' => ['Manage Courses', 'book', 'courses'],
        'admin/grades.php' => ['Manage Grades', 'award', 'grades'], 'admin/jobs.php' => ['Manage Jobs', 'briefcase', 'jobs'],
        'admin/applications.php' => ['Manage Applications', 'inboxes', 'jobs'], 'admin/users.php' => ['Manage Users', 'people', 'users'],
        'admin/reports.php' => ['Reports', 'bar-chart', 'reports'], 'shared/messages.php' => ['Messages', 'chat-dots', null], 'shared/notifications.php' => ['Notifications', 'bell', null],
        'admin/settings.php' => ['System Settings', 'sliders', 'settings'], 'admin/audit.php' => ['Audit Logs', 'journal-text', 'audit'], 'shared/settings.php' => ['My Password', 'key', null]];
    return array_filter($items, fn($i) => $i[2] === null || can($i[2]));
}

function page_start(string $title, bool $plain = false): void
{
    $u = $plain ? null : user();
    $name = setting('system_name', 'Student Management System');
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
    echo '<title>' . e($title) . ' · ' . e($name) . '</title>';
    echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">';
    echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">';
    echo '<link href="' . url('assets/css/style.css') . '" rel="stylesheet"></head><body class="' . ($u ? 'app' : 'public') . '">';
    echo '<div id="loader"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading</span></div></div>';
    if ($u) {
        $unreadN = (int)val('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0', [$u['id']]);
        $unreadM = (int)val('SELECT COUNT(*) FROM messages WHERE receiver_id=? AND is_read=0', [$u['id']]);
        $here = preg_replace('~^.*/(admin|student|employer|shared)/~', '$1/', $_SERVER['SCRIPT_NAME']);
        $full = $here . (empty($_SERVER['QUERY_STRING']) ? '' : '?' . $_SERVER['QUERY_STRING']);
        $menu = menu_for($u['base']);
        $active = isset($menu[$full]) ? $full : $here;
        echo '<nav class="sidebar offcanvas-lg offcanvas-start" id="side" tabindex="-1"><div class="brand"><i class="bi bi-mortarboard-fill"></i> ' . e(ucfirst($u['base'])) . ' Portal</div><ul class="nav flex-column">';
        foreach ($menu as $href => $item) {
            $badge = $href === 'shared/messages.php' ? $unreadM : ($href === 'shared/notifications.php' ? $unreadN : 0);
            echo '<li><a class="nav-link' . ($href === $active ? ' active' : '') . '" href="' . url($href) . '"><i class="bi bi-' . $item[1] . '"></i> ' . $item[0] . ($badge ? " <span class=\"badge bg-danger ms-auto\">$badge</span>" : '') . '</a></li>';
        }
        echo '<li><form method="post" action="' . url('auth/logout.php') . '">' . csrf() . '<button class="nav-link w-100 border-0 bg-transparent"><i class="bi bi-box-arrow-right"></i> Logout</button></form></li></ul></nav>';
        echo '<div class="main"><header class="topbar"><button class="btn btn-outline-primary d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#side" aria-label="Menu"><i class="bi bi-list"></i></button>';
        echo '<h1>' . e($title) . '</h1><span class="ms-auto small text-muted d-none d-sm-inline">' . e($u['full_name']) . ' · ' . e($u['role_name']) . '</span></header><main class="p-3 p-md-4">';
    } else {
        echo '<main class="container py-4">';
    }
    foreach ($_SESSION['flash'] ?? [] as [$type, $msg]) echo '<div class="alert alert-' . e($type) . ' alert-dismissible fade show">' . e($msg) . '<button class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
    unset($_SESSION['flash']);
}

function page_end(): void
{
    echo '</main>' . (user() ? '</div>' : '') . '<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>';
    echo '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script><script src="' . url('assets/js/app.js') . '"></script></body></html>';
}

/* ---------- UI helpers ---------- */
function errors_box(array $errors): void
{
    if ($errors) echo '<div class="alert alert-danger"><ul class="mb-0">' . implode('', array_map(fn($x) => '<li>' . e($x) . '</li>', $errors)) . '</ul></div>';
}
function field(string $name, string $label, string $type = 'text', $value = '', bool $req = true, string $col = 'col-md-6', array $options = []): void
{
    $id = "f_$name"; $r = $req ? ' required' : '';
    echo "<div class=\"$col\"><label class=\"form-label\" for=\"$id\">" . e($label) . ($req ? ' <span class="text-danger">*</span>' : '') . '</label>';
    if ($type === 'select') {
        echo "<select class=\"form-select\" id=\"$id\" name=\"$name\"$r><option value=\"\">Choose…</option>";
        foreach ($options as $k => $v) echo '<option value="' . e($k) . '"' . ((string)$k === (string)$value ? ' selected' : '') . '>' . e($v) . '</option>';
        echo '</select>';
    } elseif ($type === 'textarea') {
        echo "<textarea class=\"form-control\" id=\"$id\" name=\"$name\" rows=\"3\"$r>" . e($value) . '</textarea>';
    } else {
        $v = in_array($type, ['password', 'file'], true) ? '' : ' value="' . e($value) . '"';
        echo "<input class=\"form-control\" type=\"$type\" id=\"$id\" name=\"$name\"$v$r>";
    }
    echo '</div>';
}
function options(string $sql, array $p = []): array { return array_column(all($sql, $p), 'label', 'id'); }
function cards(array $stats): void
{
    echo '<div class="row g-3 mb-4">';
    foreach ($stats as $label => [$value, $icon]) echo '<div class="col-6 col-md-4 col-xl-3"><div class="card stat"><i class="bi bi-' . $icon . '"></i><div><div class="num">' . e($value) . '</div><div class="lbl">' . e($label) . '</div></div></div></div>';
    echo '</div>';
}
function badge(string $s): string
{
    $map = ['active' => 'success', 'approved' => 'success', 'accepted' => 'success', 'completed' => 'success', 'enrolled' => 'success', 'pending' => 'warning', 'under review' => 'info',
        'shortlisted' => 'primary', 'interview' => 'info', 'registered' => 'info', 'rejected' => 'danger', 'suspended' => 'danger', 'inactive' => 'secondary', 'closed' => 'secondary'];
    return '<span class="badge text-bg-' . ($map[strtolower($s)] ?? 'secondary') . '">' . e(ucfirst($s)) . '</span>';
}
/** $rows are arrays of already-escaped HTML cells. */
function table(array $heads, array $rows, string $empty = 'No records found.'): void
{
    echo '<div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr>';
    foreach ($heads as $h) echo '<th>' . e($h) . '</th>';
    echo '</tr></thead><tbody>';
    if (!$rows) echo '<tr><td colspan="' . count($heads) . '" class="text-center text-muted py-4">' . e($empty) . '</td></tr>';
    foreach ($rows as $r) echo '<tr><td>' . implode('</td><td>', $r) . '</td></tr>';
    echo '</tbody></table></div></div>';
}
/** A one-button POST form (CSRF protected, optional confirmation dialog). */
function action_btn(string $action, int $id, string $label, string $style = 'primary', string $confirm = ''): string
{
    return '<form method="post" class="d-inline"' . ($confirm ? ' data-confirm="' . e($confirm) . '"' : '') . '>' . csrf() .
        '<input type="hidden" name="action" value="' . e($action) . '"><input type="hidden" name="id" value="' . $id . '"><button class="btn btn-sm btn-' . $style . ' m-1">' . e($label) . '</button></form>';
}
function chart(string $title, string $type, array $data, string $col = 'col-lg-6'): void
{
    echo "<div class=\"$col\"><div class=\"card p-3 h-100\"><h2 class=\"h6\">" . e($title) . '</h2><div class="chart-box"><canvas data-type="' . $type . '" data-labels="' . e(json_encode(array_keys($data))) . '" data-values="' . e(json_encode(array_map('intval', array_values($data)))) . '"></canvas></div></div></div>';
}
function filter_bar(array $fields): void
{
    echo '<form method="get" class="card p-3 mb-3"><div class="row g-2 align-items-end">';
    foreach ($_GET as $k => $v) if (!isset($fields[$k]) && is_string($v)) echo '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
    foreach ($fields as $name => $f) field($name, $f[0], $f[1], get($name), false, 'col-sm-6 col-lg-3', $f[2] ?? []);
    echo '<div class="col-auto"><button class="btn btn-primary"><i class="bi bi-search"></i> Search</button></div></div></form>';
}
