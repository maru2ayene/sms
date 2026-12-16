<?php
const APP_STATUSES = ['Pending', 'Under Review', 'Shortlisted', 'Interview', 'Accepted', 'Rejected'];
// A job is visible to students only if approved, not past its deadline, and from an approved, active employer
const OPEN_JOBS = "SELECT j.*, c.name AS company, c.logo, c.description AS company_description, c.website, e.user_id AS employer_user FROM jobs j
    JOIN companies c ON c.id=j.company_id JOIN employers e ON e.id=c.employer_id JOIN users eu ON eu.id=e.user_id
    WHERE j.status='approved' AND e.approval_status='approved' AND eu.status='active' AND j.deadline>=?";
function today(): string { return date('Y-m-d'); }
function like_qualification(): string
{
    // CONCAT for MySQL; || for the SQLite test database
    return db()->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? "CONCAT('%', LOWER(j.qualification), '%')" : "('%' || LOWER(j.qualification) || '%')";
}
function salary(array $j): string
{
    if (!$j['salary_min'] && !$j['salary_max']) return 'Negotiable';
    return 'KES ' . number_format((int)$j['salary_min']) . ' – ' . number_format((int)$j['salary_max']);
}
