-- RBAC simple para PHP puro + MySQL
-- Borra la estructura anterior y crea: usuarios, roles, permisos y reportes.
-- Usuarios demo: todos usan password Demo123!

CREATE DATABASE IF NOT EXISTS permisos
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE permisos;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS report_permissions;
DROP TABLE IF EXISTS user_report_permissions;
DROP TABLE IF EXISTS user_roles;
DROP TABLE IF EXISTS role_permissions;
DROP TABLE IF EXISTS reports;
DROP TABLE IF EXISTS actions;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS roles;
DROP TABLE IF EXISTS permissions;
DROP TABLE IF EXISTS menu_items;
DROP TABLE IF EXISTS resource_actions;
DROP TABLE IF EXISTS resources;
DROP TABLE IF EXISTS user_permission_overrides;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(160) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  last_login_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE roles (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  slug VARCHAR(80) NOT NULL UNIQUE,
  description VARCHAR(255) NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE permissions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  slug VARCHAR(100) NOT NULL UNIQUE,
  description VARCHAR(255) NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE role_permissions (
  role_id BIGINT UNSIGNED NOT NULL,
  permission_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (role_id, permission_id),
  CONSTRAINT fk_role_permissions_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
  CONSTRAINT fk_role_permissions_permission FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE user_roles (
  user_id BIGINT UNSIGNED NOT NULL,
  role_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (user_id, role_id),
  CONSTRAINT fk_user_roles_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_user_roles_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE actions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  slug VARCHAR(50) NOT NULL UNIQUE,
  description VARCHAR(255) NULL,
  active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE reports (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(140) NOT NULL,
  slug VARCHAR(100) NOT NULL UNIQUE,
  description VARCHAR(255) NULL,
  query_base TEXT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE report_permissions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  role_id BIGINT UNSIGNED NOT NULL,
  report_id BIGINT UNSIGNED NOT NULL,
  action_id BIGINT UNSIGNED NOT NULL,
  allowed TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY uq_report_permission (role_id, report_id, action_id),
  CONSTRAINT fk_report_permissions_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
  CONSTRAINT fk_report_permissions_report FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE CASCADE,
  CONSTRAINT fk_report_permissions_action FOREIGN KEY (action_id) REFERENCES actions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE user_report_permissions (
  user_id BIGINT UNSIGNED NOT NULL,
  report_id BIGINT UNSIGNED NOT NULL,
  action_id BIGINT UNSIGNED NOT NULL,
  allowed TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (user_id, report_id, action_id),
  CONSTRAINT fk_user_report_permissions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_user_report_permissions_report FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE CASCADE,
  CONSTRAINT fk_user_report_permissions_action FOREIGN KEY (action_id) REFERENCES actions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO users (name, email, password_hash, active) VALUES
  ('Admin Demo', 'admin@demo.local', '$2y$12$xvLGjAMzacgx609/YY9wSOsvUQbCiKZpuD8Drp0o1uKnEhqszncoO', 1),
  ('Gerente Demo', 'gerente@demo.local', '$2y$12$xvLGjAMzacgx609/YY9wSOsvUQbCiKZpuD8Drp0o1uKnEhqszncoO', 1),
  ('Vendedor Demo', 'vendedor@demo.local', '$2y$12$xvLGjAMzacgx609/YY9wSOsvUQbCiKZpuD8Drp0o1uKnEhqszncoO', 1),
  ('Auditor Demo', 'auditor@demo.local', '$2y$12$xvLGjAMzacgx609/YY9wSOsvUQbCiKZpuD8Drp0o1uKnEhqszncoO', 1);

INSERT INTO roles (name, slug, description, active) VALUES
  ('Administrador', 'admin', 'Administra usuarios, roles, permisos y reportes', 1),
  ('Gerente', 'manager', 'Acceso de gestion y reportes operativos', 1),
  ('Vendedor', 'seller', 'Acceso basico a ventas y reportes limitados', 1),
  ('Auditor', 'auditor', 'Acceso de consulta y reportes sin administracion', 1);

INSERT INTO permissions (name, slug, description, active) VALUES
  ('Ver dashboard', 'dashboard.view', 'Puede entrar al panel principal', 1),
  ('Gestionar usuarios', 'users.manage', 'Puede crear, editar y asignar roles a usuarios', 1),
  ('Gestionar roles', 'roles.manage', 'Puede crear roles y asignar permisos', 1),
  ('Gestionar permisos', 'permissions.manage', 'Puede crear y editar permisos', 1),
  ('Gestionar reportes', 'reports.manage', 'Puede crear reportes y configurar acciones por rol', 1),
  ('Ver ventas', 'sales.view', 'Puede ver seccion de ventas demo', 1),
  ('Crear ventas', 'sales.create', 'Puede crear ventas demo', 1),
  ('Editar ventas', 'sales.edit', 'Puede editar ventas demo', 1);

INSERT INTO actions (name, slug, description, active) VALUES
  ('Ver', 'view', 'Permite ver el reporte', 1),
  ('Exportar', 'export', 'Permite exportar el reporte', 1),
  ('Imprimir', 'print', 'Permite imprimir el reporte', 1),
  ('Filtrar', 'filter', 'Permite aplicar filtros', 1);

INSERT INTO reports (name, slug, description, query_base, active) VALUES
  ('Resumen de ventas', 'sales_summary', 'Reporte demo de ventas por periodo', 'SELECT * FROM sales WHERE date BETWEEN :from AND :to', 1),
  ('Actividad de usuarios', 'user_activity', 'Reporte demo de accesos y actividad', 'SELECT * FROM user_logs WHERE created_at BETWEEN :from AND :to', 1),
  ('Inventario bajo', 'low_inventory', 'Reporte demo de productos con bajo stock', 'SELECT * FROM products WHERE stock <= min_stock', 1),
  ('Auditoria general', 'audit_log', 'Reporte demo de eventos sensibles', 'SELECT * FROM audit_logs ORDER BY created_at DESC', 1);

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p WHERE r.slug = 'admin';

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p ON p.slug IN ('dashboard.view', 'sales.view', 'sales.create', 'sales.edit') WHERE r.slug = 'manager';

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p ON p.slug IN ('dashboard.view', 'sales.view', 'sales.create') WHERE r.slug = 'seller';

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p ON p.slug IN ('dashboard.view', 'sales.view') WHERE r.slug = 'auditor';

INSERT INTO user_roles (user_id, role_id)
SELECT u.id, r.id
FROM users u
JOIN roles r ON r.slug = CASE u.email
  WHEN 'admin@demo.local' THEN 'admin'
  WHEN 'gerente@demo.local' THEN 'manager'
  WHEN 'vendedor@demo.local' THEN 'seller'
  WHEN 'auditor@demo.local' THEN 'auditor'
END;

INSERT INTO report_permissions (role_id, report_id, action_id, allowed)
SELECT r.id, rep.id, a.id, 1
FROM roles r
JOIN reports rep
JOIN actions a
WHERE r.slug = 'admin';

INSERT INTO report_permissions (role_id, report_id, action_id, allowed)
SELECT r.id, rep.id, a.id, 1
FROM roles r
JOIN reports rep ON rep.slug IN ('sales_summary', 'low_inventory')
JOIN actions a ON a.slug IN ('view', 'filter', 'export')
WHERE r.slug = 'manager';

INSERT INTO report_permissions (role_id, report_id, action_id, allowed)
SELECT r.id, rep.id, a.id, 1
FROM roles r
JOIN reports rep ON rep.slug = 'sales_summary'
JOIN actions a ON a.slug IN ('view', 'filter')
WHERE r.slug = 'seller';

INSERT INTO report_permissions (role_id, report_id, action_id, allowed)
SELECT r.id, rep.id, a.id, 1
FROM roles r
JOIN reports rep ON rep.slug IN ('sales_summary', 'user_activity', 'audit_log')
JOIN actions a ON a.slug IN ('view', 'filter', 'print')
WHERE r.slug = 'auditor';

INSERT INTO user_report_permissions (user_id, report_id, action_id, allowed)
SELECT ur.user_id, rp.report_id, rp.action_id, rp.allowed
FROM user_roles ur
JOIN report_permissions rp ON rp.role_id = ur.role_id;
