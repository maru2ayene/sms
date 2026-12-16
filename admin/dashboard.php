<?php
require __DIR__ . '/../includes/init.php';
require_role('admin');
page_start('Dashboard');
$count = fn($sql) => (int)val($sql);
cards([
    'Registered students' => [$count('SELECT COUNT(*) FROM students'), 'mortarboard'],
    'Registered employers' => [$count('SELECT COUNT(*) FROM employers'), 'building'],
    'Administrators' => [$count("SELECT COUNT(*) FROM users u JOIN roles r ON r.id=u.role_id WHERE r.base='admin'"), 'shield-lock'],
    'Courses' => [$count('SELECT COUNT(*) FROM courses'), 'book'],
    'Job vacancies' => [$count('SELECT COUNT(*) FROM jobs'), 'briefcase'],
    'Job applications' => [$count('SELECT COUNT(*) FROM job_applications'), 'send'],
    'Pending employers' => [$count("SELECT COUNT(*) FROM employers WHERE approval_status='pending'"), 'hourglass-split'],
    'Pending jobs' => [$count("SELECT COUNT(*) FROM jobs WHERE status='pending'"), 'clock'],
]);
$pairs = fn($sql) => array_column(all($sql), 'n', 'k');
echo '<div class="row g-3 mb-4">';
chart('Students by department', 'bar', $pairs('SELECT d.code AS k, COUNT(s.id) AS n FROM departments d LEFT JOIN students s ON s.department_id=d.id GROUP BY d.code'));
chart('Applications by status', 'doughnut', $pairs('SELECT status AS k, COUNT(*) AS n FROM job_applications GROUP BY status'));
echo '</div>';
if (can('audit')) {
    echo '<h2 class="h5">Recent system activities</h2>';
    table(['When', 'User', 'Action', 'Details'], array_map(fn($r) => [e($r['created_at']), e($r['full_name'] ?? '—'), e($r['action']), e($r['details'])],
        all('SELECT a.*, u.full_name FROM audit_logs a LEFT JOIN users u ON u.id=a.user_id ORDER BY a.id DESC LIMIT 8')));
}
page_end();
