-- ================================================
-- Ducon CRM - Modul Proiecte + Timesheets + Finance Angajat
-- Adaptat pentru structura existentă (Database::pdo())
-- ================================================

CREATE TABLE IF NOT EXISTS projects (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  code VARCHAR(64) UNIQUE,
  client VARCHAR(255),
  start_date DATE,
  end_date DATE,
  status ENUM('draft','active','on_hold','completed','cancelled') DEFAULT 'draft',
  manager_id INT NULL,
  description TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX (status), INDEX (start_date), INDEX (end_date),
  INDEX (manager_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS project_employees (
  id INT AUTO_INCREMENT PRIMARY KEY,
  project_id INT NOT NULL,
  employee_id INT NOT NULL,
  role VARCHAR(128),
  allocation_pct TINYINT,
  start_date DATE,
  end_date DATE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_proj_emp (project_id, employee_id),
  INDEX (employee_id),
  CONSTRAINT fk_pe_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
  CONSTRAINT fk_pe_employee FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS project_timesheets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  project_id INT NOT NULL,
  employee_id INT NOT NULL,
  work_date DATE NOT NULL,
  hours DECIMAL(5,2) NOT NULL DEFAULT 8.00,
  overtime_hours DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  task VARCHAR(128),
  status ENUM('draft','submitted','approved','rejected') DEFAULT 'submitted',
  pay_rate DECIMAL(10,2) NULL,
  cost_rate DECIMAL(10,2) NULL,
  notes VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_ts (project_id, employee_id, work_date, task),
  INDEX (employee_id, work_date),
  INDEX (project_id, work_date),
  CONSTRAINT fk_ts_proj FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
  CONSTRAINT fk_ts_emp  FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS employee_project_rates (
  id INT AUTO_INCREMENT PRIMARY KEY,
  employee_id INT NOT NULL,
  project_id INT NULL,
  valid_from DATE NOT NULL,
  valid_to DATE NULL,
  pay_rate DECIMAL(10,2) NOT NULL,
  cost_rate DECIMAL(10,2) NULL,
  overtime_mult DECIMAL(5,2) DEFAULT 1.5,
  notes VARCHAR(255),
  UNIQUE KEY uq_rate_span (employee_id, project_id, valid_from),
  INDEX (employee_id, project_id, valid_from),
  CONSTRAINT fk_epr_emp FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
  CONSTRAINT fk_epr_proj FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS employee_payments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  employee_id INT NOT NULL,
  project_id INT NULL,
  amount DECIMAL(12,2) NOT NULL,
  paid_at DATE NOT NULL,
  method ENUM('cash','bank','card','other') DEFAULT 'bank',
  reference VARCHAR(128),
  notes VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (employee_id, paid_at),
  INDEX (project_id, paid_at),
  CONSTRAINT fk_ep_emp FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
  CONSTRAINT fk_ep_proj FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS employee_adjustments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  employee_id INT NOT NULL,
  project_id INT NULL,
  amount DECIMAL(12,2) NOT NULL,
  reason VARCHAR(255),
  effective_date DATE NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (employee_id, effective_date),
  INDEX (project_id, effective_date),
  CONSTRAINT fk_ea_emp FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
  CONSTRAINT fk_ea_proj FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE employees
  ADD COLUMN IF NOT EXISTS default_pay_rate DECIMAL(10,2) NULL,
  ADD COLUMN IF NOT EXISTS default_overtime_mult DECIMAL(5,2) DEFAULT 1.5;

DROP VIEW IF EXISTS v_employee_project_earned;
CREATE VIEW v_employee_project_earned AS
SELECT
  t.employee_id, t.project_id,
  SUM(CASE WHEN t.status='approved'
      THEN (t.hours * COALESCE(t.pay_rate, e.default_pay_rate)
           + t.overtime_hours * COALESCE(t.pay_rate, e.default_pay_rate) * COALESCE(e.default_overtime_mult, 1.5))
      ELSE 0 END) AS earned
FROM project_timesheets t
LEFT JOIN employees e ON e.id = t.employee_id
GROUP BY t.employee_id, t.project_id;