-- 002_seed.sql
INSERT INTO roles (name) VALUES ('admin'), ('sales'), ('dispatcher');

INSERT INTO users (email, password, full_name) VALUES (
  'admin@ducon.local',
  '$2y$10$JxQpQv1m2P5mW8iQ7v0Qyu8x3W3o8QH0y7o2xqf4mYQe1u0GdM4f.',
  'Admin User'
);
-- parola pentru hashul de mai sus: admin123

INSERT INTO user_roles (user_id, role_id)
  SELECT u.id, r.id FROM users u CROSS JOIN roles r WHERE u.email='admin@ducon.local' AND r.name='admin';
