"""Builds a throwaway SQLite copy of the MySQL schema + seed for automated tests."""
import re, sqlite3, sys, pathlib
root = pathlib.Path(__file__).resolve().parent.parent
def convert(sql):
    sql = re.sub(r'^(CREATE DATABASE|USE)\b.*?;\s*$', '', sql, flags=re.M)
    sql = sql.replace('INT AUTO_INCREMENT PRIMARY KEY', 'INTEGER PRIMARY KEY AUTOINCREMENT')
    sql = sql.replace(') ENGINE=InnoDB;', ');')
    return re.sub(r'UNIQUE KEY \w+ \(', 'UNIQUE (', sql)
path = pathlib.Path(sys.argv[1]); path.unlink(missing_ok=True)
db = sqlite3.connect(path)
db.executescript(convert((root / 'database/schema.sql').read_text()))
db.executescript(convert((root / 'database/seed.sql').read_text()))
db.commit()
