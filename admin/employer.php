<?php
require __DIR__ . '/../includes/init.php';
require ROOT . '/includes/company_form.php';
require_perm('employers');
$r = row('SELECT e.*, c.id AS cid, c.name AS company_name, c.address, c.website, c.industry, c.description, c.verification_doc, u.email FROM employers e
    JOIN companies c ON c.employer_id=e.id JOIN users u ON u.id=e.user_id WHERE e.id=?', [(int)get('id')]) ?? abort(404, 'Employer not found.');
$errors = [];
if (is_post()) {
    [$emp, $co, $errors] = company_input();
    if (!$errors) {
        update('employers', $emp, (int)$r['id']);
        update('companies', $co, (int)$r['cid']);
        update('users', ['full_name' => $emp['contact_person']], (int)$r['user_id']);
        audit('update_employer', $co['name']);
        flash('success', 'Employer updated.');
        back_here();
    }
}
page_start($r['company_name']);
errors_box($errors);
echo '<div class="card p-3 mb-3"><p class="mb-1"><b>' . e($r['employer_no']) . '</b> · ' . e($r['email']) . ' · ' . badge($r['approval_status']) . '</p>';
echo $r['verification_doc'] ? '<a href="' . url('shared/download.php?type=proof&id=' . $r['id']) . '">Download business verification document</a>' : 'No verification document uploaded.';
echo '</div><form method="post" class="card p-3"><div class="row g-3">' . csrf();
company_fields(is_post() ? $_POST : $r);
echo '<div class="col-12"><button class="btn btn-primary">Save changes</button> <a class="btn btn-light" href="' . url('admin/employers.php') . '">Back to approve / reject</a></div></div></form>';
page_end();
