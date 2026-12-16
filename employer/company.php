<?php
require __DIR__ . '/../includes/init.php';
require ROOT . '/includes/company_form.php';
$emp = current_employer();
$errors = [];
if (is_post()) {
    [$e1, $co, $errors] = company_input();
    $logo = check_upload('logo', IMAGE_TYPES, $errors);
    if (!$errors) {
        if ($logo) $co['logo'] = save_upload($logo, 'public');
        update('employers', $e1, (int)$emp['id']);
        update('companies', $co, (int)$emp['company_id']);
        update('users', ['full_name' => $e1['contact_person']], (int)$emp['user_id']);
        // A renamed company must be verified again
        if ($emp['approval_status'] === 'approved' && $co['name'] !== $emp['company']) {
            update('employers', ['approval_status' => 'pending', 'verified_at' => null], (int)$emp['id']);
            notify_admins("Company name changed, re-verify: {$co['name']}", 'admin/employers.php?status=pending');
        }
        audit('company_updated'); flash('success', 'Company profile saved.'); back_here();
    }
}
page_start('Company Profile');
errors_box($errors);
echo '<div class="card p-3 mb-3"><div><b>' . e($emp['employer_no']) . '</b> · ' . badge($emp['approval_status']) . '</div>';
if ($emp['logo']) echo '<img src="' . url('uploads/public/' . $emp['logo']) . '" alt="Company logo" style="max-height:90px;max-width:220px" class="mt-2">';
echo '</div><form method="post" enctype="multipart/form-data" class="card p-3"><div class="row g-3">' . csrf();
company_fields(is_post() ? $_POST : $emp + ['company_name' => $emp['company']]);
field('logo', 'New logo (JPG/PNG)', 'file', '', false);
echo '<div class="col-12"><button class="btn btn-primary">Save</button></div></div></form>';
page_end();
