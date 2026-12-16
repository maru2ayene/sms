<?php
require __DIR__ . '/../includes/init.php';
require_perm('jobs');
page_start('Manage Applications');
filter_bar(['search' => ['Student, job or company', 'text'], 'status' => ['Status', 'select', array_combine($st = ['Pending', 'Under Review', 'Shortlisted', 'Interview', 'Accepted', 'Rejected'], $st)]]);
$where = ['1=1']; $p = [];
if ($s = get('search')) { $where[] = '(u.full_name LIKE ? OR j.title LIKE ? OR c.name LIKE ?)'; array_push($p, "%$s%", "%$s%", "%$s%"); }
if (get('status')) { $where[] = 'a.status=?'; $p[] = get('status'); }
table(['Student', 'Job', 'Company', 'Applied', 'Status'], array_map(fn($r) => [e($r['full_name']), e($r['title']), e($r['company']), e($r['applied_at']), badge($r['status'])],
    all('SELECT a.*, u.full_name, j.title, c.name AS company FROM job_applications a JOIN students s ON s.id=a.student_id JOIN users u ON u.id=s.user_id JOIN jobs j ON j.id=a.job_id JOIN companies c ON c.id=j.company_id
        WHERE ' . implode(' AND ', $where) . ' ORDER BY a.id DESC', $p)));
page_end();
