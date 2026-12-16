<?php
require __DIR__ . '/../includes/init.php';
require ROOT . '/includes/company_form.php';
$errors = [];
if (is_post()) {
    [$emp, $co, $errors] = company_input();
    $email = strtolower(post('email'));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid company email.';
    elseif (email_taken($email)) $errors[] = 'That email is already registered.';
    $errors = array_merge($errors, password_errors((string)($_POST['password'] ?? ''), (string)($_POST['confirm'] ?? '')));
    $logo = check_upload('logo', IMAGE_TYPES, $errors);
    $doc = check_upload('verification_doc', PROOF_TYPES, $errors);
    if (!$doc && !$errors) $errors[] = 'A business verification document is required.';
    if (!$errors) {
        $logoName = save_upload($logo, 'public');
        $docName = save_upload($doc, 'private');
        db()->beginTransaction();
        $uid = insert('users', ['role_id' => 2, 'full_name' => $emp['contact_person'], 'email' => $email, 'password_hash' => password_hash($_POST['password'], PASSWORD_DEFAULT), 'created_at' => now()]);
        $eid = insert('employers', $emp + ['user_id' => $uid]);
        update('employers', ['employer_no' => sprintf('EMP-%05d', $eid)], $eid);
        insert('companies', $co + ['employer_id' => $eid, 'logo' => $logoName, 'verification_doc' => $docName]);
        db()->commit();
        notify_admins("New employer awaiting approval: {$co['name']}", 'admin/employers.php?status=pending');
        audit('employer_registered', $email);
        flash('success', 'Registration received. An administrator must approve your account before you can post jobs.');
        redirect('auth/login.php?role=employer');
    }
}
page_start('Employer Registration', true);
echo '<div class="card wide-card p-4"><h1 class="h4">Employer Registration</h1><p class="text-muted small">Your Employer ID is generated automatically.</p>';
errors_box($errors);
echo '<form method="post" enctype="multipart/form-data" class="row g-3">' . csrf();
company_fields($_POST);
field('email', 'Company email', 'email', post('email'));
field('logo', 'Company logo (JPG/PNG)', 'file', '', false);
field('verification_doc', 'Business verification document (PDF/JPG/PNG)', 'file');
field('password', 'Password', 'password');
field('confirm', 'Confirm password', 'password');
echo '<div class="col-12"><button class="btn btn-primary">Register</button> <a class="btn btn-link" href="' . url('auth/login.php?role=employer') . '">I already have an account</a></div></form></div>';
page_end();
