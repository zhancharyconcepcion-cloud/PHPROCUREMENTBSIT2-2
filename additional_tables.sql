-- ============================================================
-- Additional tables for Account & Profile: "Users & access" and
-- "Notifications" tabs.
-- Import this file the same way as schema.sql:
-- phpMyAdmin > gpp_portal database > Import > choose this file > Go.
-- Safe to run even if you already imported schema.sql — it only
-- adds new tables and does not touch your existing data.
-- ============================================================

USE gpp_portal;

-- ------------------------------------------------------------
-- Additional users who can access a supplier account
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS supplier_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    supplier_id INT NOT NULL,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(150) NOT NULL,
    role ENUM('owner','admin','member') NOT NULL DEFAULT 'member',
    status ENUM('active','invited') NOT NULL DEFAULT 'invited',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Notification preferences, one row per supplier account
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS notification_preferences (
    supplier_id INT PRIMARY KEY,
    notify_new_opportunities TINYINT(1) NOT NULL DEFAULT 1,
    notify_submission_status TINYINT(1) NOT NULL DEFAULT 1,
    notify_award_notices TINYINT(1) NOT NULL DEFAULT 1,
    notify_document_expiry TINYINT(1) NOT NULL DEFAULT 1,
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE CASCADE
) ENGINE=InnoDB;
