<?php
require __DIR__ . '/../includes/init.php';
require_perm('settings');
$keys = ['system_name' => 'System name', 'institution' => 'Institution name', 'contact_email' => 'Contact email'];
if (is_post()) {
    foreach ($keys as $k => $l) {
        q('DELETE FROM system_settings WHERE setting_key=?', [$k]);
        insert('system_settings', ['setting_key' => $k, 'setting_value' => mb_substr(post($k), 0, 500)]);
    }
    audit('update_settings'); flash('success', 'Settings saved.'); back_here();
}
page_start('System Settings');
echo '<form method="post" class="card p-3 mb-3"><div class="row g-3">' . csrf();
foreach ($keys as $k => $l) field($k, $l, 'text', setting($k), true, 'col-md-4');
echo '<div class="col-12"><button class="btn btn-primary">Save</button></div></div></form>';
echo '<a class="btn btn-outline-primary me-2" href="' . url('admin/manage.php?t=academic_years') . '">Manage academic years</a><a class="btn btn-outline-primary" href="' . url('admin/manage.php?t=semesters') . '">Manage semesters</a>';
page_end();
