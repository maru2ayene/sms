"""Test helpers: starts PHP's built-in server against a temporary SQLite database."""
import os, re, subprocess, sys, tempfile, time, pathlib, shutil, requests
root = pathlib.Path(__file__).resolve().parent.parent
tmp = pathlib.Path(tempfile.mkdtemp())
app = tmp / 'sms'
shutil.copytree(root, app, ignore=shutil.ignore_patterns('__pycache__'))
dbfile = tmp / 'test.db'
subprocess.run([sys.executable, str(root / 'tests/make_sqlite.py'), str(dbfile)], check=True)
PORT = 8765
BASE = f'http://127.0.0.1:{PORT}/'
log = open(tmp / 'php.log', 'w')
server = subprocess.Popen(['php', '-d', 'display_errors=1', '-d', 'error_reporting=32767', '-S', f'127.0.0.1:{PORT}', '-t', str(app)],
                          env={**os.environ, 'SMS_TEST_DSN': f'sqlite:{dbfile}'}, stdout=log, stderr=log)
time.sleep(0.8)
failed, passed = [], [0]
def check(name, cond):
    if cond: passed[0] += 1
    else: failed.append(name); print('FAIL:', name)
BAD = re.compile(r'(Fatal error|Warning</b>|Notice</b>|Deprecated</b>|Parse error|Uncaught)')
class Client:
    def __init__(self): self.s = requests.Session(); self.token = None; self.last = None
    def _done(self, r):
        if r.headers.get('content-type', '').startswith('text/html') and BAD.search(r.text):
            failed.append(f'PHP error on {r.url}'); print('PHP ERROR', r.url, r.text[BAD.search(r.text).start()-100:][:600])
        m = re.search(r'name="csrf" value="(\w+)"', r.text) if 'text/html' in r.headers.get('content-type', '') else None
        if m: self.token = m.group(1)
        self.last = r
        return r
    def get(self, p): return self._done(self.s.get(BASE + p))
    def post(self, p, data=None, files=None, csrf=True):
        if csrf and not self.token: self.get(p)
        return self._done(self.s.post(BASE + p, data={**(data or {}), **({'csrf': self.token} if csrf else {})}, files=files))
    def login(self, role, email, pw):
        self.token = None
        self.get(f'auth/login.php?role={role}')
        return self.post(f'auth/login.php?role={role}', {'email': email, 'password': pw})
def finish():
    server.terminate()
    print(f'{passed[0]} checks passed, {len(failed)} failed')
    sys.exit(1 if failed else 0)
PDF = b'%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF'
PNG = bytes.fromhex('89504e470d0a1a0a0000000d4948445200000001000000010806000000' '1f15c4890000000d49444154789c6360000002000154a24f5d0000000049454e44ae426082')
