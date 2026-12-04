-- Aldalil Academic Portal schema (SQLite flavour; translated automatically for MySQL by DB::migrate)
-- Dates are stored as 'YYYY-MM-DD HH:MM:SS' strings for portability.

CREATE TABLE IF NOT EXISTS departments (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  code VARCHAR(30) NOT NULL UNIQUE,
  name_ar VARCHAR(190) NOT NULL,
  name_en VARCHAR(190) NOT NULL
);

CREATE TABLE IF NOT EXISTS users (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  username VARCHAR(100) NOT NULL UNIQUE,
  email VARCHAR(190),
  password_hash VARCHAR(255) NOT NULL,
  role VARCHAR(30) NOT NULL,
  full_name VARCHAR(190) NOT NULL,
  department_id INTEGER,
  is_active INTEGER NOT NULL DEFAULT 1,
  email_verified INTEGER NOT NULL DEFAULT 0,
  verify_code_hash VARCHAR(255),
  verify_expires VARCHAR(19),
  must_change_password INTEGER NOT NULL DEFAULT 0,
  last_login VARCHAR(19),
  created_at VARCHAR(19) NOT NULL,
  FOREIGN KEY (department_id) REFERENCES departments(id)
);

CREATE TABLE IF NOT EXISTS students (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  university_no VARCHAR(30) NOT NULL UNIQUE,
  full_name VARCHAR(190) NOT NULL,
  id_type VARCHAR(20) NOT NULL DEFAULT 'national',
  id_number VARCHAR(60) NOT NULL,
  department_id INTEGER NOT NULL,
  semester_no INTEGER NOT NULL DEFAULT 1,
  advisor_id INTEGER,
  user_id INTEGER,
  cert_origin VARCHAR(10) NOT NULL DEFAULT 'local',
  equivalence_confirmed INTEGER NOT NULL DEFAULT 0,
  equivalence_by INTEGER,
  equivalence_at VARCHAR(19),
  docs_status VARCHAR(20) NOT NULL DEFAULT 'incomplete',
  docs_locked INTEGER NOT NULL DEFAULT 0,
  created_at VARCHAR(19) NOT NULL,
  FOREIGN KEY (department_id) REFERENCES departments(id),
  FOREIGN KEY (advisor_id) REFERENCES users(id),
  FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS documents (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  student_id INTEGER NOT NULL,
  kind VARCHAR(20) NOT NULL,
  stored_name VARCHAR(80) NOT NULL,
  original_name VARCHAR(190) NOT NULL,
  mime VARCHAR(80) NOT NULL,
  size INTEGER NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'pending',
  reason VARCHAR(500),
  reviewed_by INTEGER,
  reviewed_at VARCHAR(19),
  created_at VARCHAR(19) NOT NULL,
  FOREIGN KEY (student_id) REFERENCES students(id)
);

CREATE TABLE IF NOT EXISTS change_requests (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  student_id INTEGER NOT NULL,
  note VARCHAR(1000) NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'pending',
  decided_by INTEGER,
  decided_at VARCHAR(19),
  created_at VARCHAR(19) NOT NULL,
  FOREIGN KEY (student_id) REFERENCES students(id)
);

CREATE TABLE IF NOT EXISTS terms (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  code VARCHAR(30) NOT NULL UNIQUE,
  name_ar VARCHAR(190) NOT NULL,
  name_en VARCHAR(190) NOT NULL,
  kind VARCHAR(10) NOT NULL DEFAULT 'fall',
  is_active INTEGER NOT NULL DEFAULT 0,
  registration_open INTEGER NOT NULL DEFAULT 0,
  appeal_days INTEGER NOT NULL DEFAULT 7,
  remote_appeals INTEGER NOT NULL DEFAULT 0
);

CREATE TABLE IF NOT EXISTS courses (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  code VARCHAR(30) NOT NULL UNIQUE,
  name_ar VARCHAR(190) NOT NULL,
  name_en VARCHAR(190) NOT NULL,
  units INTEGER NOT NULL,
  department_id INTEGER NOT NULL,
  semester_no INTEGER NOT NULL,
  FOREIGN KEY (department_id) REFERENCES departments(id)
);

CREATE TABLE IF NOT EXISTS study_plans (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  department_id INTEGER NOT NULL,
  title VARCHAR(190) NOT NULL,
  stored_name VARCHAR(80) NOT NULL,
  original_name VARCHAR(190) NOT NULL,
  mime VARCHAR(80) NOT NULL,
  uploaded_by INTEGER NOT NULL,
  created_at VARCHAR(19) NOT NULL,
  FOREIGN KEY (department_id) REFERENCES departments(id)
);

CREATE TABLE IF NOT EXISTS registrations (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  student_id INTEGER NOT NULL,
  term_id INTEGER NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'draft',
  total_units INTEGER NOT NULL DEFAULT 0,
  student_signed_at VARCHAR(19),
  advisor_by INTEGER,
  advisor_at VARCHAR(19),
  head_by INTEGER,
  head_at VARCHAR(19),
  registrar_by INTEGER,
  registrar_at VARCHAR(19),
  return_reason VARCHAR(500),
  created_at VARCHAR(19) NOT NULL,
  UNIQUE (student_id, term_id),
  FOREIGN KEY (student_id) REFERENCES students(id),
  FOREIGN KEY (term_id) REFERENCES terms(id)
);

CREATE TABLE IF NOT EXISTS registration_lines (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  registration_id INTEGER NOT NULL,
  course_id INTEGER NOT NULL,
  category VARCHAR(20) NOT NULL,
  attempt_no INTEGER NOT NULL DEFAULT 1,
  UNIQUE (registration_id, course_id),
  FOREIGN KEY (registration_id) REFERENCES registrations(id),
  FOREIGN KEY (course_id) REFERENCES courses(id)
);

CREATE TABLE IF NOT EXISTS grade_batches (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  term_id INTEGER NOT NULL,
  kind VARCHAR(15) NOT NULL DEFAULT 'upload',
  status VARCHAR(15) NOT NULL,
  stored_name VARCHAR(80),
  original_name VARCHAR(190),
  sha256 VARCHAR(64),
  row_count INTEGER NOT NULL DEFAULT 0,
  errors_json LONGTEXT,
  uploaded_by INTEGER NOT NULL,
  created_at VARCHAR(19) NOT NULL,
  published_by INTEGER,
  published_at VARCHAR(19),
  verified_by INTEGER,
  verified_at VARCHAR(19),
  approved_by INTEGER,
  approved_at VARCHAR(19),
  FOREIGN KEY (term_id) REFERENCES terms(id)
);

CREATE TABLE IF NOT EXISTS grade_entries (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  student_id INTEGER NOT NULL,
  course_id INTEGER NOT NULL,
  term_id INTEGER NOT NULL,
  batch_id INTEGER NOT NULL,
  score REAL NOT NULL,
  status VARCHAR(15) NOT NULL,
  version INTEGER NOT NULL DEFAULT 1,
  supersedes_id INTEGER,
  superseded_by INTEGER,
  reason VARCHAR(500),
  published_at VARCHAR(19),
  created_by INTEGER NOT NULL,
  created_at VARCHAR(19) NOT NULL,
  FOREIGN KEY (student_id) REFERENCES students(id),
  FOREIGN KEY (course_id) REFERENCES courses(id),
  FOREIGN KEY (term_id) REFERENCES terms(id),
  FOREIGN KEY (batch_id) REFERENCES grade_batches(id)
);

CREATE TABLE IF NOT EXISTS appeals (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  entry_id INTEGER NOT NULL,
  student_id INTEGER NOT NULL,
  reason VARCHAR(1000) NOT NULL,
  method VARCHAR(10) NOT NULL DEFAULT 'onsite',
  status VARCHAR(20) NOT NULL DEFAULT 'submitted',
  decided_by INTEGER,
  decided_at VARCHAR(19),
  decision_note VARCHAR(500),
  new_entry_id INTEGER,
  handled_by INTEGER,
  handled_at VARCHAR(19),
  handled_note VARCHAR(500),
  created_at VARCHAR(19) NOT NULL,
  FOREIGN KEY (entry_id) REFERENCES grade_entries(id),
  FOREIGN KEY (student_id) REFERENCES students(id)
);

CREATE TABLE IF NOT EXISTS audit_log (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id INTEGER,
  action VARCHAR(60) NOT NULL,
  entity VARCHAR(40),
  entity_id INTEGER,
  payload LONGTEXT NOT NULL,
  ip VARCHAR(45),
  created_at VARCHAR(19) NOT NULL,
  prev_hash VARCHAR(64) NOT NULL,
  hash VARCHAR(64) NOT NULL
);

CREATE TABLE IF NOT EXISTS login_attempts (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  ident VARCHAR(120) NOT NULL,
  ip VARCHAR(45),
  created_at VARCHAR(19) NOT NULL
);

CREATE INDEX IF NOT EXISTS idx_attempts_ident ON login_attempts (ident, created_at);
CREATE INDEX IF NOT EXISTS idx_students_dept ON students (department_id);
CREATE INDEX IF NOT EXISTS idx_docs_student ON documents (student_id);
CREATE INDEX IF NOT EXISTS idx_reg_status ON registrations (status);
CREATE INDEX IF NOT EXISTS idx_entries_student ON grade_entries (student_id, term_id);
CREATE INDEX IF NOT EXISTS idx_entries_batch ON grade_entries (batch_id);
CREATE INDEX IF NOT EXISTS idx_appeals_status ON appeals (status);
CREATE INDEX IF NOT EXISTS idx_audit_entity ON audit_log (entity, entity_id);
