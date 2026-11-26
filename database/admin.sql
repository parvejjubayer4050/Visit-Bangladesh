-- Creates (or resets) the admin account.
-- Email: admin@visitbangladesh.com   Password: VisitBD@2026
USE vb_site;

INSERT INTO users (name, email, password, role)
VALUES ('Site Admin', 'admin@visitbangladesh.com', '$2y$10$VfVpcUPCnHpMevUIV4NszuGkW85ns18W7QWOLicfWgDE6NwrzkOT6', 'admin')
ON DUPLICATE KEY UPDATE password = VALUES(password), role = 'admin', name = VALUES(name);

SELECT id, name, email, role FROM users WHERE email = 'admin@visitbangladesh.com';
