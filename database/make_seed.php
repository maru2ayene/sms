<?php
// Developer tool: regenerates database/seed.sql (sample data with real password hashes).
if (PHP_SAPI !== 'cli') exit;
$q = fn($v) => $v === null ? 'NULL' : (is_string($v) ? "'" . str_replace("'", "''", $v) . "'" : $v);
$out = "-- Sample data. Import AFTER schema.sql.\nUSE sms_db;\n";
$ins = function ($t, $cols, $rows) use (&$out, $q) {
    foreach ($rows as $r) $out .= "INSERT INTO $t ($cols) VALUES (" . implode(',', array_map($q, $r)) . ");\n";
};
$h = fn($p) => password_hash($p, PASSWORD_DEFAULT);
$ins('roles', 'id,name,base,permissions', [[1,'Student','student',''],[2,'Employer','employer',''],
    [3,'Super Admin','admin','*'],[4,'Registrar','admin','students,departments,courses,grades,reports']]);
$s = $h('Student@123'); $e = $h('Employer@123');
$ins('users', 'id,role_id,full_name,email,password_hash', [
    [1,3,'System Administrator','admin@sms.test',$h('Admin@123')],
    [2,4,'Grace Registrar','registrar@sms.test',$h('Admin@123')],
    [3,1,'Amina Wanjiru Otieno','amina@sms.test',$s],
    [4,1,'Brian Mwangi','brian@sms.test',$s],
    [5,2,'Peter Kamau','hr@savannatech.test',$e],
    [6,2,'Lucy Achieng','jobs@lakeview.test',$e]]);
$ins('departments', 'id,code,name,description', [[1,'CS','Computer Science','Computing and software'],[2,'BUS','Business','Business and management']]);
$ins('programs', 'id,department_id,code,name,duration_years', [[1,1,'BSC-CS','BSc Computer Science',4],[2,1,'BSC-IT','BSc Information Technology',4],[3,2,'BBA','Bachelor of Business Administration',4]]);
$ins('academic_years', 'id,name,start_date,end_date,is_current', [[1,'2025/2026','2025-09-01','2026-08-31',0],[2,'2026/2027','2026-09-01','2027-08-31',1]]);
$ins('semesters', 'id,academic_year_id,name,is_current', [[1,1,'Semester 1',0],[2,1,'Semester 2',0],[3,2,'Semester 1',1]]);
$ins('courses', 'id,department_id,code,title,credits,year_level', [[1,1,'CS101','Introduction to Programming',4,1],[2,1,'CS102','Discrete Mathematics',3,1],
    [3,1,'CS201','Data Structures',4,2],[4,1,'CS202','Database Systems',3,2],[5,2,'BUS101','Principles of Management',3,1]]);
$ins('students', 'id,user_id,student_no,first_name,middle_name,last_name,gender,date_of_birth,phone,address,department_id,program_id,year_level,enrollment_year,skills', [
    [1,3,'STU-2025-00001','Amina','Wanjiru','Otieno','Female','2004-03-14','0700000001','Nairobi',1,1,2,2025,'PHP, SQL, JavaScript'],
    [2,4,'STU-2026-00002','Brian',null,'Mwangi','Male','2005-07-02','0700000002','Nakuru',2,3,1,2026,'Marketing, Excel']]);
$ins('employers', 'id,user_id,employer_no,contact_person,phone,approval_status', [[1,5,'EMP-00001','Peter Kamau','0711000001','approved'],[2,6,'EMP-00002','Lucy Achieng','0711000002','pending']]);
$ins('companies', 'id,employer_id,name,address,website,industry,description', [
    [1,1,'Savanna Tech Ltd','Westlands, Nairobi','https://savannatech.test','Software','We build web and mobile products.'],
    [2,2,'Lakeview Consulting','Kisumu',null,'Consulting','Business advisory firm.']]);
$ins('student_courses', 'id,student_id,course_id,semester_id,status', [[1,1,1,1,'completed'],[2,1,2,2,'completed'],[3,1,3,3,'registered'],[4,1,4,3,'registered'],[5,2,5,3,'registered']]);
$ins('grades', 'student_course_id,score,letter,points,entered_by', [[1,82,'A',4.0,1],[2,66,'B',3.0,1]]);
$ins('jobs', 'id,company_id,title,description,requirements,qualification,salary_min,salary_max,location,deadline,status', [
    [1,1,'Junior Web Developer','Build and maintain web applications.','PHP, MySQL and JavaScript basics.','Computer Science',60000,90000,'Nairobi','2027-06-30','approved'],
    [2,1,'IT Support Intern','Support staff and maintain equipment.','Good communication skills.','Information Technology',20000,30000,'Mombasa','2027-03-31','pending']]);
$ins('system_settings', 'setting_key,setting_value', [['system_name','Student Management System'],['institution','Sample University'],['contact_email','info@sms.test']]);
file_put_contents(__DIR__ . '/seed.sql', $out);
