<?php
require __DIR__ . '/../includes/init.php';
require_perm('employers');
if (is_post()) {
    $emp = row('SELECT e.*, c.name FROM employers e JOIN companies c ON c.employer_id=e.id WHERE e.id=?', [(int)post('id')]) ?? abort(404, 'Employer not found.');
    $new = ['approve' => 'approved', 'reject' => 'rejected', 'suspend' => 'suspended'][post('action')] ?? abort(400, 'Unknown action.');
    update('employers', ['approval_status' => $new, 'verified_at' => $new === 'approved' ? now() : null], (int)$emp['id']);
    notify((int)$emp['user_id'], "Your employer account was $new.", 'employer/dashboard.php');
    audit("employer_$new", $emp['name']);
    flash('success', "{$emp['name']}: $new.");
    back_here();
}
page_start('Manage Employers');
filter_bar(['search' => ['Company, ID or email', 'text'], 'status' => ['Status', 'select', ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'suspended' => 'Suspended']]]);
$where = ['1=1']; $p = [];
if ($s = get('search')) { $where[] = '(c.name LIKE ? OR e.employer_no LIKE ? OR u.email LIKE ?)'; array_push($p, "%$s%", "%$s%", "%$s%"); }
if (get('status')) { $where[] = 'e.approval_status=?'; $p[] = get('status'); }
$rows = array_map(function ($r) {
    $id = (int)$r['id']; $s = $r['approval_status'];
    $b = '<a class="btn btn-sm btn-outline-primary m-1" href="' . url("admin/employer.php?id=$id") . '">Verify / edit</a>';
    if ($s !== 'approved') $b .= action_btn('approve', $id, $s === 'suspended' ? 'Reinstate' : 'Approve', 'success', 'Approve this employer?');
    if ($s === 'pending') $b .= action_btn('reject', $id, 'Reject', 'outline-danger', 'Reject this registration?');
    if ($s === 'approved') $b .= action_btn('suspend', $id, 'Suspend', 'outline-warning', 'Suspend this employer? Their jobs will be hidden.');
    return [e($r['employer_no']), e($r['name']), e($r['contact_person']), e($r['email']), badge($s), $b];
}, all('SELECT e.*, c.name, u.email FROM employers e JOIN companies c ON c.employer_id=e.id JOIN users u ON u.id=e.user_id WHERE ' . implode(' AND ', $where) . ' ORDER BY e.id DESC', $p));
table(['Employer ID', 'Company', 'Contact', 'Email', 'Status', 'Actions'], $rows);
page_end();
