-- SIGECFIS · Modelo relacional para MariaDB (referencia; en Laravel se implementa con migraciones)
-- Dinero: DECIMAL(12,2). Estados: ENUM.

CREATE TABLE clients (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company VARCHAR(150) NOT NULL,
  contact_name VARCHAR(120),
  email VARCHAR(150),
  phone VARCHAR(30),
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL
);

CREATE TABLE users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','gestor','cliente') NOT NULL,
  client_id BIGINT UNSIGNED NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  FOREIGN KEY (client_id) REFERENCES clients(id)
);

CREATE TABLE projects (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  client_id BIGINT UNSIGNED NOT NULL,
  manager_id BIGINT UNSIGNED NOT NULL,
  status ENUM('propuesta','aprobado','en_desarrollo','terminado','cancelado') NOT NULL DEFAULT 'propuesta',
  start_date DATE, end_date_estimated DATE,
  progress_percent TINYINT UNSIGNED NOT NULL DEFAULT 0,
  budget_initial DECIMAL(12,2) NOT NULL,
  budget_current DECIMAL(12,2) NOT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'MXN',
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  FOREIGN KEY (client_id) REFERENCES clients(id),
  FOREIGN KEY (manager_id) REFERENCES users(id),
  INDEX (client_id), INDEX (status)
);

CREATE TABLE technologies (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL UNIQUE
);

CREATE TABLE project_technologies (
  project_id BIGINT UNSIGNED NOT NULL,
  technology_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (project_id, technology_id),
  FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
  FOREIGN KEY (technology_id) REFERENCES technologies(id)
);

CREATE TABLE project_members (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  project_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  role_in_project VARCHAR(80),
  hourly_rate DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE extra_cost_percentages (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  project_id BIGINT UNSIGNED NOT NULL,
  concept VARCHAR(100) NOT NULL,
  percent DECIMAL(5,2) NOT NULL,
  FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
);

CREATE TABLE expenses (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  project_id BIGINT UNSIGNED NOT NULL,
  type ENUM('horas','licencia','infraestructura','otro') NOT NULL,
  description VARCHAR(255),
  amount DECIMAL(12,2) NOT NULL,
  hours DECIMAL(6,2) NULL,
  expense_date DATE NOT NULL,
  registered_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  FOREIGN KEY (project_id) REFERENCES projects(id),
  FOREIGN KEY (registered_by) REFERENCES users(id),
  INDEX (project_id, expense_date)
);

CREATE TABLE invoices (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  project_id BIGINT UNSIGNED NOT NULL,
  number VARCHAR(40) NOT NULL UNIQUE,
  amount DECIMAL(12,2) NOT NULL,
  issue_date DATE NOT NULL,
  due_date DATE NOT NULL,
  status ENUM('pendiente','pagada','vencida') NOT NULL DEFAULT 'pendiente',
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  FOREIGN KEY (project_id) REFERENCES projects(id),
  INDEX (project_id, status, due_date)
);

CREATE TABLE payments (  -- incluye anticipos
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  project_id BIGINT UNSIGNED NOT NULL,
  invoice_id BIGINT UNSIGNED NULL,
  type ENUM('anticipo','pago') NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  payment_date DATE NOT NULL,
  method VARCHAR(40),
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  FOREIGN KEY (project_id) REFERENCES projects(id),
  FOREIGN KEY (invoice_id) REFERENCES invoices(id)
);

CREATE TABLE change_requests (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  project_id BIGINT UNSIGNED NOT NULL,
  requested_by BIGINT UNSIGNED NOT NULL,
  title VARCHAR(150) NOT NULL,
  description TEXT,
  status ENUM('pendiente','aprobada','rechazada') NOT NULL DEFAULT 'pendiente',
  estimated_cost_delta DECIMAL(12,2) NULL,
  estimated_days_delta INT NULL,
  reviewed_by BIGINT UNSIGNED NULL,
  justification TEXT NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  FOREIGN KEY (project_id) REFERENCES projects(id),
  FOREIGN KEY (requested_by) REFERENCES users(id),
  FOREIGN KEY (reviewed_by) REFERENCES users(id)
);

CREATE TABLE budget_changes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  project_id BIGINT UNSIGNED NOT NULL,
  change_request_id BIGINT UNSIGNED NULL,
  previous_budget DECIMAL(12,2) NOT NULL,
  new_budget DECIMAL(12,2) NOT NULL,
  justification TEXT NOT NULL,
  approved_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NULL,
  FOREIGN KEY (project_id) REFERENCES projects(id),
  FOREIGN KEY (change_request_id) REFERENCES change_requests(id),
  FOREIGN KEY (approved_by) REFERENCES users(id)
);

CREATE TABLE risk_alerts (  -- Radar Inteligente
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  project_id BIGINT UNSIGNED NOT NULL,
  client_id BIGINT UNSIGNED NOT NULL,
  type ENUM('gasto_excede_presupuesto','pago_pendiente','desviacion_tiempo','cambio_sin_cotizar') NOT NULL,
  severity ENUM('baja','media','alta') NOT NULL,
  message VARCHAR(255) NOT NULL,
  recommendation VARCHAR(255),
  resolved TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  FOREIGN KEY (project_id) REFERENCES projects(id),
  FOREIGN KEY (client_id) REFERENCES clients(id),
  INDEX (project_id, resolved)
);

CREATE TABLE audit_logs (  -- auditoría de cliente y de proyecto
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  scope ENUM('cliente','proyecto','sistema') NOT NULL,
  client_id BIGINT UNSIGNED NULL,
  project_id BIGINT UNSIGNED NULL,
  user_id BIGINT UNSIGNED NULL,
  action ENUM('create','update','delete','login') NOT NULL,
  table_name VARCHAR(60) NOT NULL,
  record_id BIGINT UNSIGNED NULL,
  before_data JSON NULL,
  after_data JSON NULL,
  ip VARCHAR(45),
  created_at TIMESTAMP NULL,
  INDEX (scope, project_id, created_at),
  INDEX (client_id, created_at)
);
