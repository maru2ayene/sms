<?php
function company_fields(array $v): void
{
    field('company_name', 'Company name', 'text', $v['company_name'] ?? '');
    field('contact_person', 'Contact person', 'text', $v['contact_person'] ?? '');
    field('phone', 'Phone number', 'tel', $v['phone'] ?? '');
    field('address', 'Company address', 'text', $v['address'] ?? '');
    field('website', 'Company website', 'url', $v['website'] ?? '', false);
    field('industry', 'Industry', 'text', $v['industry'] ?? '');
    field('description', 'Company description', 'textarea', $v['description'] ?? '', true, 'col-12');
}
/** Returns [employerColumns, companyColumns, errors]. */
function company_input(): array
{
    $err = required(['company_name' => 'Company name', 'contact_person' => 'Contact person', 'phone' => 'Phone number', 'address' => 'Company address', 'industry' => 'Industry', 'description' => 'Company description']);
    $web = post('website');
    if ($web && (!filter_var($web, FILTER_VALIDATE_URL) || !preg_match('~^https?://~i', $web))) $err[] = 'Website must start with http:// or https://';
    if (post('phone') && !preg_match('/^\+?[0-9 ()-]{7,20}$/', post('phone'))) $err[] = 'Enter a valid phone number.';
    return [['contact_person' => post('contact_person'), 'phone' => post('phone')],
        ['name' => post('company_name'), 'address' => post('address'), 'website' => $web ?: null, 'industry' => post('industry'), 'description' => post('description')], $err];
}
