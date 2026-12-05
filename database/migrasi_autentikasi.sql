USE praktikumflow;

-- Jalankan sekali pada database versi lama yang masih memakai role assistant_lead.
ALTER TABLE users
    MODIFY role ENUM('admin', 'assistant_lead', 'ketua_asisten') NOT NULL;

UPDATE users
SET role = 'ketua_asisten'
WHERE role = 'assistant_lead';

ALTER TABLE users
    MODIFY role ENUM('admin', 'ketua_asisten') NOT NULL;

-- Memastikan akun demo tersedia dan memakai kata sandi "PraktikumFlow2026".
INSERT INTO users (name, email, password, role, is_active) VALUES
    ('Admin PraktikumFlow', 'admin@praktikumflow.local', '$2y$10$8hni9JMuGhWNIh.FkvIpO.YJAyhmTzQfE/1GMfgGjcbko6O9F7Uw2', 'admin', 1),
    ('Ketua Asisten Demo', 'ketua@praktikumflow.local', '$2y$10$8hni9JMuGhWNIh.FkvIpO.YJAyhmTzQfE/1GMfgGjcbko6O9F7Uw2', 'ketua_asisten', 1)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    password = VALUES(password),
    role = VALUES(role),
    is_active = VALUES(is_active);
