from lib import *
import io, zipfile, openpyxl
s = Client(); s.login('student', 'amina@sms.test', 'Student@123')
e = Client(); e.login('employer', 'hr@savannatech.test', 'Employer@123')
a = Client(); a.login('admin', 'admin@sms.test', 'Admin@123')
p = Client(); p.login('employer', 'jobs@lakeview.test', 'Employer@123')
for u in ['student/dashboard', 'student/profile', 'student/courses', 'student/results', 'student/jobs', 'student/job.php?id=1', 'student/applications', 'shared/transcript', 'shared/messages', 'shared/notifications', 'shared/settings']:
    u = u if '.php' in u else u + '.php'; check(f'student {u}', s.get(u).status_code == 200)
for u in ['dashboard', 'company', 'job-edit', 'jobs', 'students', 'student.php?id=1', 'applications']:
    u = u if '.php' in u else u + '.php'; check(f'employer {u}', e.get('employer/' + u).status_code == 200)
for u in ['job-edit', 'students', 'applications', 'jobs']:
    check(f'pending employer blocked {u}', p.get(f'employer/{u}.php').status_code == 403)
check('pending employer messaging blocked', p.get('shared/messages.php').status_code == 403)
check('filter hides', 'Junior Web' not in s.get('student/jobs.php?location=Kisumu').text)
check('unapproved job hidden', s.get('student/job.php?id=2').status_code == 404)

check('apply needs cv', 'upload one' in s.post('student/job.php?id=1', {'cover_letter': 'Hi'}).text)
check('apply', 'Application submitted' in s.post('student/job.php?id=1', {'cover_letter': 'Hi'}, files={'cv': ('My CV.pdf', PDF)}).text)
check('no double apply', 'You applied for this job' in s.get('student/job.php?id=1').text)
check('cv owner download', s.get('shared/download.php?type=cv&id=1').content == PDF)
check('employer cv download', e.get('shared/download.php?type=cv&id=1').content == PDF)
check('pending employer no cv', p.get('shared/download.php?type=cv&id=1').status_code == 403)
s2 = Client(); s2.login('student', 'brian@sms.test', 'Student@123')
check('other student no cv', s2.get('shared/download.php?type=cv&id=1').status_code == 403)
check('student no proof doc', s.get('shared/download.php?type=proof&id=1').status_code == 403)

check('interview needs details', 'needs a future' in e.post('employer/applications.php', {'id': '1', 'status': 'Interview'}).text)
check('interview', 'notified' in e.post('employer/applications.php', {'id': '1', 'status': 'Interview', 'interview_at': '2027-01-10T10:00', 'interview_details': 'Room 4'}).text)
check('student sees interview', 'Room 4' in s.get('student/applications.php').text)
check('student notified', 'Interview on 2027-01-10' in s.get('shared/notifications.php').text)

job = dict(title='QA Tester', description='Test <b>', requirements='Care', qualification='Computer Science', location='Nairobi', deadline='2027-05-01', salary_min='100', salary_max='200')
check('bad salary', 'below the minimum' in e.post('employer/job-edit.php', {**job, 'salary_max': '1'}).text)
check('post job', 'after administrator approval' in e.post('employer/job-edit.php', job).text)
check('new job hidden', 'QA Tester' not in s.get('student/jobs.php').text)
a.post('admin/jobs.php', {'action': 'approve', 'id': '3'})
check('approved job visible', 'QA Tester' in s.get('student/jobs.php').text)
a.post('admin/employers.php', {'action': 'approve', 'id': '2'})
check('other employer cannot edit job', p.get('employer/job-edit.php?id=3').status_code == 404)
check('other employer cannot update application', p.post('employer/applications.php', {'id': '1', 'status': 'Rejected'}).status_code == 404)
a.post('admin/employers.php', {'action': 'suspend', 'id': '1'})
check('suspended employer jobs hidden', 'QA Tester' not in s.get('student/jobs.php').text)
a.post('admin/employers.php', {'action': 'approve', 'id': '1'})

check('message', 'Hello there' in s.post('shared/messages.php?with=5', {'body': 'Hello there'}).text)
check('employer reads', 'Hello there' in e.get('shared/messages.php?with=3').text)
check('student cannot message student', s.get('shared/messages.php?with=4').status_code == 403)
check('script escaped', '<script>alert' not in s.post('shared/messages.php?with=5', {'body': '<script>alert(1)</script>'}).text)

pdf = s.post('shared/transcript.php?student=2', {'action': 'pdf'})
check('own transcript pdf only', pdf.content.startswith(b'%PDF') and b'Amina' in pdf.content and b'Brian' not in pdf.content)
open(tmp.parent / 'sms_transcript.pdf', 'wb').write(pdf.content)
check('admin transcript', 'Brian' in a.get('shared/transcript.php?student=2').text)
check('employer no transcript', e.get('shared/transcript.php?student=1').status_code == 403)
for t in ['students', 'employers', 'academic', 'applications']:
    check(f'report {t}', a.get(f'admin/reports.php?type={t}').status_code == 200)
    check(f'pdf {t}', a.get(f'admin/reports.php?type={t}&format=pdf').content.startswith(b'%PDF'))
    x = a.get(f'admin/reports.php?type={t}&format=xlsx').content
    check(f'xlsx {t}', openpyxl.load_workbook(io.BytesIO(x)).active.max_row >= 2 and zipfile.ZipFile(io.BytesIO(x)).testzip() is None)

s.get('shared/settings.php')
check('wrong current pw', 'incorrect' in s.post('shared/settings.php', {'current': 'x', 'password': 'N3w!passw0rd', 'confirm': 'N3w!passw0rd'}).text)
check('change pw', 'Password changed' in s.post('shared/settings.php', {'current': 'Student@123', 'password': 'N3w!passw0rd', 'confirm': 'N3w!passw0rd'}).text)
check('profile update', 'Profile saved' in s.post('student/profile.php', dict(action='profile', first_name='Amina', last_name='Otieno', gender='Female', date_of_birth='2004-03-14', phone='0700000009', address='X', skills='PHP', year_level='6', department_id='2'), files={'photo': ('p.png', PNG)}).text)
check('student cannot change academics', 'BSc Computer Science' in s.last.text and 'Year 2' in s.last.text)
check('company update', 'Company profile saved' in e.post('employer/company.php', dict(company_name='Savanna Tech Ltd', contact_person='Peter', phone='0711000001', address='W', industry='Software', description='d'), files={'logo': ('l.png', PNG)}).text)
finish()
