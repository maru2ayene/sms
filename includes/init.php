<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/layout.php';

define('ROOT', dirname(__DIR__));
// Web path of the project folder (works for http://localhost/sms/ or a virtual host root)
$dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
define('BASE', rtrim(preg_replace('~/(auth|admin|student|employer|shared)$~', '', $dir), '/'));

ini_set('session.use_strict_mode', '1');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']), 'path' => '/']);
session_name('SMSSESSID');
session_start();
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

if (!empty($_SESSION['uid']) && time() - ($_SESSION['seen'] ?? 0) > SESSION_TIMEOUT) {
    $_SESSION = [];
    flash('warning', 'Your session expired. Please log in again.');
}
$_SESSION['seen'] = time();

// Every POST must carry a valid CSRF token
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals(csrf_token(), (string)($_POST['csrf'] ?? ''))) {
    http_response_code(419);
    exit('Invalid or expired form token (the file may also be too large). Go back, refresh and try again.');
}

/* ---------- basics ---------- */
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function url(string $p = ''): string { return BASE . '/' . $p; }
function redirect(string $p): void { header('Location: ' . url($p)); exit; }
function back_here(): void { header('Location: ' . $_SERVER['REQUEST_URI']); exit; }
function now(): string { return date('Y-m-d H:i:s'); }
function post(string $k): string { return is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : ''; }
function get(string $k): string { return is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : ''; }
function is_post(): bool { return $_SERVER['REQUEST_METHOD'] === 'POST'; }
function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }
function csrf_token(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrf(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function abort(int $code, string $msg): void { http_response_code($code); page_start('Error'); echo '<div class="alert alert-danger">' . e($msg) . '</div>'; page_end(); exit; }

/* ---------- database (prepared statements only) ---------- */
function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }
function all(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function row(string $sql, array $p = []): ?array { return q($sql, $p)->fetch() ?: null; }
function val(string $sql, array $p = []) { return q($sql, $p)->fetchColumn(); }
function insert(string $table, array $data): int
{
    q("INSERT INTO $table (" . implode(',', array_keys($data)) . ') VALUES (' . implode(',', array_fill(0, count($data), '?')) . ')', array_values($data));
    return (int)db()->lastInsertId();
}
function update(string $table, array $data, int $id): void
{
    q("UPDATE $table SET " . implode(',', array_map(fn($k) => "$k=?", array_keys($data))) . ' WHERE id=?', [...array_values($data), $id]);
}

/* ---------- auth ---------- */
function user(): ?array
{
    static $u = false;
    if ($u !== false) return $u;
    if (empty($_SESSION['uid'])) return $u = null;
    $u = row('SELECT u.*, r.base, r.name AS role_name, r.permissions FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id=?', [$_SESSION['uid']]);
    // Deactivated accounts and changed passwords end existing sessions immediately
    if (!$u || $u['status'] !== 'active' || ($_SESSION['pw'] ?? '') !== substr(hash('sha256', $u['password_hash']), 0, 16)) { $_SESSION = []; $u = null; }
    return $u;
}
function sign_in(array $u): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = $u['id'];
    $_SESSION['pw'] = substr(hash('sha256', $u['password_hash']), 0, 16);
    $_SESSION['seen'] = time();
}
function require_role(string ...$bases): array
{
    $u = user();
    if (!$u) { flash('warning', 'Please log in to continue.'); redirect('auth/login.php?role=' . $bases[0]); }
    if (!in_array($u['base'], $bases, true)) abort(403, 'You do not have permission to open this page.');
    return $u;
}
function can(string $perm): bool
{
    $u = user();
    if (!$u || $u['base'] !== 'admin') return false;
    return $u['permissions'] === '*' || in_array($perm, explode(',', $u['permissions']), true);
}
function require_perm(string $perm): array
{
    $u = require_role('admin');
    if (!can($perm)) abort(403, 'Your admin role does not include this module.');
    return $u;
}
function current_student(): array
{
    $u = require_role('student');
    return row('SELECT s.*, u.email, u.full_name, d.name AS department, p.name AS program FROM students s JOIN users u ON u.id=s.user_id
        JOIN departments d ON d.id=s.department_id JOIN programs p ON p.id=s.program_id WHERE s.user_id=?', [$u['id']]) ?? abort(404, 'Student record not found.');
}
function current_employer(bool $mustBeApproved = false): array
{
    $u = require_role('employer');
    $r = row('SELECT e.*, c.id AS company_id, c.name AS company, c.address, c.website, c.industry, c.description, c.logo FROM employers e JOIN companies c ON c.employer_id=e.id WHERE e.user_id=?', [$u['id']]);
    if ($mustBeApproved && $r['approval_status'] !== 'approved') abort(403, 'This feature opens after the administrator approves your employer account.');
    return $r;
}

/* ---------- logging / notifications ---------- */
function audit(string $action, string $details = '', ?int $uid = null): void
{
    insert('audit_logs', ['user_id' => $uid ?? ($_SESSION['uid'] ?? null), 'action' => $action, 'details' => mb_substr($details, 0, 500), 'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '', 'created_at' => now()]);
}
function notify(int $userId, string $msg, string $link = ''): void
{
    insert('notifications', ['user_id' => $userId, 'message' => mb_substr($msg, 0, 500), 'link' => $link, 'created_at' => now()]);
}
function notify_admins(string $msg, string $link = ''): void
{
    foreach (all("SELECT u.id FROM users u JOIN roles r ON r.id=u.role_id WHERE r.base='admin' AND u.status='active'") as $a) notify((int)$a['id'], $msg, $link);
}
function setting(string $k, string $default = ''): string
{
    $v = val('SELECT setting_value FROM system_settings WHERE setting_key=?', [$k]);
    return $v === false ? $default : $v;
}

/* ---------- validation ---------- */
function password_errors(string $pw, string $confirm): array
{
    $err = [];
    if (strlen($pw) < 8 || !preg_match('/[A-Z]/', $pw) || !preg_match('/[a-z]/', $pw) || !preg_match('/\d/', $pw) || !preg_match('/[^A-Za-z0-9]/', $pw))
        $err[] = 'Password needs 8+ characters with upper case, lower case, a number and a symbol.';
    if ($pw !== $confirm) $err[] = 'Confirm password does not match.';
    return $err;
}
function required(array $fields): array
{
    $err = [];
    foreach ($fields as $k => $label) if (post($k) === '') $err[] = "$label is required.";
    return $err;
}
function valid_date(string $d): bool { $x = DateTime::createFromFormat('Y-m-d', $d); return $x && $x->format('Y-m-d') === $d; }
function email_taken(string $email): bool { return (bool)val('SELECT 1 FROM users WHERE email=?', [strtolower($email)]); }

/* ---------- file uploads ---------- */
const IMAGE_TYPES = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
const DOC_TYPES = ['pdf' => 'application/pdf', 'doc' => 'application/msword', 'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
const PROOF_TYPES = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];

/** Returns null if no file was chosen; adds to $errors if the file is not acceptable. */
function check_upload(string $field, array $types, array &$errors): ?array
{
    $f = $_FILES[$field] ?? null;
    if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > MAX_UPLOAD_BYTES) { $errors[] = 'File upload failed or is larger than 2 MB.'; return null; }
    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $zipDoc = $ext === 'docx' && in_array($mime, ['application/zip', 'application/octet-stream'], true);
    $oldDoc = $ext === 'doc' && in_array($mime, ['application/CDFV2', 'application/x-ole-storage'], true);
    if (!isset($types[$ext]) || ($types[$ext] !== $mime && !$zipDoc && !$oldDoc)) { $errors[] = 'Allowed file types: ' . implode(', ', array_keys($types)) . '.'; return null; }
    return $f + ['ext' => $ext];
}
/** Stores a checked upload under a random name. $area is "public" (images) or "private" (documents). */
function save_upload(?array $f, string $area): ?string
{
    if (!$f) return null;
    $name = bin2hex(random_bytes(16)) . '.' . $f['ext'];
    if (!move_uploaded_file($f['tmp_name'], ROOT . "/uploads/$area/$name")) abort(500, 'Could not save the file. Check that the uploads folder is writable.');
    return $name;
}

/* ---------- academics ---------- */
function grade_for(float $score): array
{
    foreach ([[70, 'A', 4.0], [60, 'B', 3.0], [50, 'C', 2.0], [40, 'D', 1.0]] as [$min, $l, $p]) if ($score >= $min) return [$l, $p];
    return ['F', 0.0];
}
function results(int $studentId): array
{
    return all('SELECT sc.id, sc.status, c.code, c.title, c.credits, s.name AS semester, y.name AS year, s.id AS semester_id, g.score, g.letter, g.points
        FROM student_courses sc JOIN courses c ON c.id=sc.course_id JOIN semesters s ON s.id=sc.semester_id JOIN academic_years y ON y.id=s.academic_year_id
        LEFT JOIN grades g ON g.student_course_id=sc.id WHERE sc.student_id=? ORDER BY y.start_date, s.name, c.code', [$studentId]);
}
/** Credit-weighted grade point average over graded courses: [gpa, credits]. */
function gpa(array $rows): array
{
    $pts = 0; $cr = 0;
    foreach ($rows as $r) if ($r['points'] !== null) { $pts += $r['points'] * $r['credits']; $cr += $r['credits']; }
    return [$cr ? round($pts / $cr, 2) : 0.0, $cr];
}
/** Current GPA = the latest semester that has grades. */
function current_gpa(array $rows): float
{
    $graded = array_filter($rows, fn($r) => $r['points'] !== null);
    if (!$graded) return 0.0;
    $last = end($graded)['semester_id'];
    return gpa(array_filter($graded, fn($r) => $r['semester_id'] == $last))[0];
}
