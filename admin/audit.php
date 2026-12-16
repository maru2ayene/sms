<?php
require __DIR__ . '/../includes/init.php';
require_perm('audit');
page_start('Audit Logs');
filter_bar(['search' => ['User, action or details', 'text']]);
$s = '%' . get('search') . '%';
table(['When', 'User', 'Action', 'Details', 'IP'], array_map(fn($r) => [e($r['created_at']), e($r['full_name'] ?? '—'), e($r['action']), e($r['details']), e($r['ip_address'])],
    all("SELECT a.*, u.full_name FROM audit_logs a LEFT JOIN users u ON u.id=a.user_id WHERE COALESCE(u.full_name,'') LIKE ? OR a.action LIKE ? OR COALESCE(a.details,'') LIKE ? ORDER BY a.id DESC LIMIT 500", [$s, $s, $s])));
page_end();
