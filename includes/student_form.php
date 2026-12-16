<?php
// Shared by self-registration, student profile and admin add/edit.
function student_fields(array $v, bool $self = false): void
{
    field('first_name', 'First name', 'text', $v['first_name'] ?? '', true, 'col-md-4');
    field('middle_name', 'Middle name', 'text', $v['middle_name'] ?? '', false, 'col-md-4');
    field('last_name', 'Last name', 'text', $v['last_name'] ?? '', true, 'col-md-4');
    field('gender', 'Gender', 'select', $v['gender'] ?? '', true, 'col-md-4', ['Female' => 'Female', 'Male' => 'Male', 'Other' => 'Other']);
    field('date_of_birth', 'Date of birth', 'date', $v['date_of_birth'] ?? '', true, 'col-md-4');
    field('phone', 'Phone number', 'tel', $v['phone'] ?? '', true, 'col-md-4');
    field('address', 'Address', 'text', $v['address'] ?? '', true, 'col-12');
    if ($self) return;
    field('department_id', 'Department', 'select', $v['department_id'] ?? '', true, 'col-md-6', options('SELECT id, name AS label FROM departments ORDER BY name'));
    field('program_id', 'Program', 'select', $v['program_id'] ?? '', true, 'col-md-6', options('SELECT id, name AS label FROM programs ORDER BY name'));
    echo '<script type="application/json" id="programMap">' . json_encode(array_column(all('SELECT id, department_id FROM programs'), 'department_id', 'id'), JSON_FORCE_OBJECT) . '</script>';
    field('year_level', 'Academic year (year of study)', 'select', $v['year_level'] ?? '', true, 'col-md-6', array_combine(range(1, 6), array_map(fn($i) => "Year $i", range(1, 6))));
    field('enrollment_year', 'Enrollment year', 'number', $v['enrollment_year'] ?? date('Y'), true, 'col-md-6');
}
/** Validates posted student data; returns [columns, errors]. */
function student_input(bool $self = false): array
{
    $labels = ['first_name' => 'First name', 'last_name' => 'Last name', 'gender' => 'Gender', 'date_of_birth' => 'Date of birth', 'phone' => 'Phone number', 'address' => 'Address'];
    if (!$self) $labels += ['department_id' => 'Department', 'program_id' => 'Program', 'year_level' => 'Academic year', 'enrollment_year' => 'Enrollment year'];
    $err = required($labels);
    $d = [];
    foreach (array_keys($labels) as $k) $d[$k] = post($k);
    $d['middle_name'] = post('middle_name') ?: null;
    if ($d['date_of_birth'] && (!valid_date($d['date_of_birth']) || $d['date_of_birth'] >= date('Y-m-d'))) $err[] = 'Enter a valid date of birth.';
    if ($d['phone'] && !preg_match('/^\+?[0-9 ()-]{7,20}$/', $d['phone'])) $err[] = 'Enter a valid phone number.';
    if ($d['gender'] && !in_array($d['gender'], ['Female', 'Male', 'Other'], true)) $err[] = 'Choose a gender.';
    if (!$self) {
        if (!val('SELECT 1 FROM programs WHERE id=? AND department_id=?', [(int)$d['program_id'], (int)$d['department_id']])) $err[] = 'The program must belong to the chosen department.';
        if ((int)$d['year_level'] < 1 || (int)$d['year_level'] > 6) $err[] = 'Choose a year of study.';
        if ((int)$d['enrollment_year'] < 1990 || (int)$d['enrollment_year'] > date('Y') + 1) $err[] = 'Enter a valid enrollment year.';
    }
    return [$d, $err];
}
function full_name(array $d): string { return trim(implode(' ', array_filter([$d['first_name'], $d['middle_name'] ?? '', $d['last_name']]))); }

/** Creates the user + student rows. Student ID is derived from the row id, so it is always unique. */
function create_student(array $d, string $email, string $password, ?string $photo): int
{
    db()->beginTransaction();
    $uid = insert('users', ['role_id' => 1, 'full_name' => full_name($d), 'email' => strtolower($email), 'password_hash' => password_hash($password, PASSWORD_DEFAULT), 'created_at' => now()]);
    $sid = insert('students', $d + ['user_id' => $uid, 'photo' => $photo]);
    update('students', ['student_no' => sprintf('STU-%d-%05d', $d['enrollment_year'], $sid)], $sid);
    db()->commit();
    return $sid;
}
