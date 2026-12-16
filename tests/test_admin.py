from lib import *
a = Client(); a.login('admin', 'admin@sms.test', 'Admin@123')
for p in ['dashboard', 'manage.php?t=departments', 'manage.php?t=programs', 'manage.php?t=courses', 'manage.php?t=academic_years', 'manage.php?t=semesters',
          'students', 'student', 'student.php?id=1', 'grades', 'employers', 'employer.php?id=1', 'jobs', 'applications', 'users', 'settings', 'audit']:
    u = f'admin/{p}' if '.php' in p else f'admin/{p}.php'
    check(f'page {u}', a.get(u).status_code == 200)
check('add department', 'Saved.' in a.post('admin/manage.php?t=departments', {'code': 'ENG', 'name': 'Engineering'}).text)
check('duplicate department', 'already exists' in a.post('admin/manage.php?t=departments', {'code': 'ENG', 'name': 'Engineering'}).text)
check('edit department', 'Engineering &amp; Tech' in a.post('admin/manage.php?t=departments&id=3', {'code': 'ENG', 'name': 'Engineering & Tech'}).text)
check('delete department', 'Deleted.' in a.post('admin/manage.php?t=departments', {'action': 'delete', 'id': '3'}).text)
check('delete used department blocked', 'Cannot delete' in a.post('admin/manage.php?t=departments', {'action': 'delete', 'id': '1'}).text)
check('add course', 'CS301' in a.post('admin/manage.php?t=courses', dict(department_id='1', code='CS301', title='Networks', credits='3', year_level='3')).text)
check('enrol', 'Enrolled.' in a.post('admin/student.php?id=1', {'action': 'enrol', 'course_id': '6', 'semester_id': '3'}).text)
check('double enrol', 'Already enrolled' in a.post('admin/student.php?id=1', {'action': 'enrol', 'course_id': '6', 'semester_id': '3'}).text)
t = a.post('admin/grades.php', {'score[3]': '75', 'score[4]': '101'}).text
check('grade saved, invalid ignored', '1 grade(s) saved' in t and '1 entry' in t)
# 82*4cr(A=4) + 66*3cr(B=3) + 75*4cr(A=4) => (16+9+16)/11
check('cgpa', 'CGPA 3.73 (11 credits)' in a.get('admin/student.php?id=1').text)
new = dict(action='save', first_name='Carl', last_name='Ode', gender='Male', date_of_birth='2003-05-05', phone='0712345678', address='X', department_id='1', program_id='2', year_level='1', enrollment_year='2026', email='carl@sms.test', password='Str0ng!pass')
check('add student', 'Student saved.' in a.post('admin/student.php', new).text)
check('filter', 'Brian' not in a.get('admin/students.php?department=1').text)
a.post('admin/students.php', {'action': 'deactivate', 'id': '2'})
check('deactivated cannot log in', 'not active' in Client().login('student', 'brian@sms.test', 'Student@123').text)
check('delete student', 'Student deleted.' in a.post('admin/students.php', {'action': 'delete', 'id': '2'}).text)
check('job of unapproved... approve pending job ok', 'Job approved.' in a.post('admin/jobs.php', {'action': 'approve', 'id': '2'}).text)
check('approve employer', 'approved.' in a.post('admin/employers.php', {'action': 'approve', 'id': '2'}).text)
check('settings', 'Test Uni' in a.post('admin/settings.php', dict(system_name='SMS', institution='Test Uni', contact_email='a@b.test')).text)
check('add role', 'Role created.' in a.post('admin/users.php', {'action': 'save_role', 'id': '0', 'name': 'Auditor', 'perms[]': 'audit'}).text)
check('add admin', 'Administrator added.' in a.post('admin/users.php', dict(action='add_admin', full_name='Au', email='au@sms.test', password='Str0ng!pass', role_id='5')).text)
r = Client(); r.login('admin', 'au@sms.test', 'Str0ng!pass')
check('limited admin allowed page', r.get('admin/audit.php').status_code == 200)
for p in ['students', 'grades', 'users', 'settings', 'employers']:
    check(f'limited admin blocked {p}', r.get(f'admin/{p}.php').status_code == 403)
check('limited admin blocked POST', r.post('admin/users.php', {'action': 'add_admin'}).status_code == 403)
finish()
