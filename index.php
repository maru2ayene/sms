<?php
require __DIR__ . '/includes/init.php';
if ($u = user()) redirect($u['base'] . '/dashboard.php');
page_start('Welcome', true);
echo '<div class="text-center text-white my-5"><h1>' . e(setting('system_name', 'Student Management System')) . '</h1><p class="lead">' . e(setting('institution')) . ' — choose your portal</p></div><div class="row g-4 justify-content-center">';
foreach (['student' => ['Student', 'mortarboard', 'Results, transcripts and job applications'], 'employer' => ['Employer', 'building', 'Post vacancies and find graduates'], 'admin' => ['Administrator', 'shield-lock', 'Manage the whole system']] as $role => [$label, $icon, $text]) {
    echo '<div class="col-md-4"><div class="card portal text-center p-4 h-100"><i class="bi bi-' . $icon . '"></i><h2 class="h4 mt-2">' . $label . '</h2><p class="text-muted">' . $text . '</p><a class="btn btn-primary mt-auto" href="' . url("auth/login.php?role=$role") . '">' . $label . ' Login</a></div></div>';
}
echo '</div>';
page_end();
