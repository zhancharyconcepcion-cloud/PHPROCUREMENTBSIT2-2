-- ============================================================
-- Admin side tables.
-- Import this the same way as schema.sql / additional_tables.sql:
-- phpMyAdmin > gpp_portal database > Import > choose this file > Go.
-- Safe to run even if you already imported the others — it only
-- adds a new table and a default admin login, and does not touch
-- your existing suppliers/submissions/opportunities data.
-- ============================================================

USE gpp_portal;

CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_sign_in DATETIME DEFAULT NULL
) ENGINE=InnoDB;

-- Default admin login: username "admin", password "Admin123!"
INSERT IGNORE INTO admins (id, full_name, username, password_hash)
VALUES (1, 'BAC Secretariat', 'admin', '$2y$10$OUR.Rrh5w31QxiZA5BTOW.HyUVaZ1t/lEZZ/kiOLHVMjbpOWt6wYG');
