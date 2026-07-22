-- ============================================================
-- GPP eProcurement Portal — Database Schema
-- Import this file in phpMyAdmin: Databases > Create "gpp_portal"
-- then select it > Import > choose this file > Go.
-- ============================================================

CREATE DATABASE IF NOT EXISTS gpp_portal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gpp_portal;

-- ------------------------------------------------------------
-- Suppliers (agency/company accounts that register + sign in)
-- ------------------------------------------------------------
CREATE TABLE suppliers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    business_name VARCHAR(150) NOT NULL,
    dti_sec_no VARCHAR(50) NOT NULL,
    tin VARCHAR(30) DEFAULT NULL,
    business_category VARCHAR(80) NOT NULL,
    work_email VARCHAR(150) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    business_address VARCHAR(255) DEFAULT NULL,
    contact_person VARCHAR(120) DEFAULT NULL,
    contact_number VARCHAR(30) DEFAULT NULL,
    logo_path VARCHAR(255) DEFAULT NULL,
    status ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_sign_in DATETIME DEFAULT NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Bid opportunities (posted by procuring agencies)
-- ------------------------------------------------------------
CREATE TABLE bid_opportunities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reference_no VARCHAR(30) NOT NULL UNIQUE,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    procuring_entity VARCHAR(150) NOT NULL,
    approved_budget DECIMAL(14,2) NOT NULL,
    mode_of_procurement VARCHAR(80) NOT NULL DEFAULT 'Public Bidding',
    delivery_period VARCHAR(50) DEFAULT NULL,
    pre_bid_conference DATETIME DEFAULT NULL,
    bid_submission_deadline DATETIME NOT NULL,
    contact_person VARCHAR(120) DEFAULT NULL,
    contact_email VARCHAR(150) DEFAULT NULL,
    office_hours VARCHAR(80) DEFAULT NULL,
    status ENUM('open','closing_soon','closed') NOT NULL DEFAULT 'open',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Files attached to an opportunity (Invitation to Bid, etc.)
-- ------------------------------------------------------------
CREATE TABLE bid_documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    opportunity_id INT NOT NULL,
    file_name VARCHAR(180) NOT NULL,
    file_size_kb INT NOT NULL DEFAULT 0,
    file_path VARCHAR(255) DEFAULT NULL,
    uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (opportunity_id) REFERENCES bid_opportunities(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Timeline milestones shown on the opportunity detail page
-- ------------------------------------------------------------
CREATE TABLE bid_timeline (
    id INT AUTO_INCREMENT PRIMARY KEY,
    opportunity_id INT NOT NULL,
    event_title VARCHAR(150) NOT NULL,
    event_date VARCHAR(60) NOT NULL,
    is_completed TINYINT(1) NOT NULL DEFAULT 0,
    sort_order INT NOT NULL DEFAULT 0,
    FOREIGN KEY (opportunity_id) REFERENCES bid_opportunities(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Supplier bid submissions against an opportunity
-- ------------------------------------------------------------
CREATE TABLE submissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    supplier_id INT NOT NULL,
    opportunity_id INT NOT NULL,
    bid_amount DECIMAL(14,2) DEFAULT NULL,
    status ENUM('draft','under_evaluation','accepted','rejected','bid_bond_due') NOT NULL DEFAULT 'draft',
    submitted_at DATETIME DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE CASCADE,
    FOREIGN KEY (opportunity_id) REFERENCES bid_opportunities(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Awards granted on accepted submissions
-- ------------------------------------------------------------
CREATE TABLE awards (
    id INT AUTO_INCREMENT PRIMARY KEY,
    submission_id INT NOT NULL,
    awarded_date DATE NOT NULL,
    contract_value DECIMAL(14,2) NOT NULL,
    status ENUM('notice_to_proceed_pending','in_delivery','completed') NOT NULL DEFAULT 'notice_to_proceed_pending',
    performance_notes TEXT,
    FOREIGN KEY (submission_id) REFERENCES submissions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Supplier eligibility documents (Mayor's Permit, PhilGEPS, etc.)
-- ------------------------------------------------------------
CREATE TABLE eligibility_documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    supplier_id INT NOT NULL,
    doc_name VARCHAR(150) NOT NULL,
    status ENUM('valid','expiring','expired') NOT NULL DEFAULT 'valid',
    file_path VARCHAR(255) DEFAULT NULL,
    uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Activity feed shown on the dashboard
-- ------------------------------------------------------------
CREATE TABLE activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    supplier_id INT NOT NULL,
    description VARCHAR(255) NOT NULL,
    meta VARCHAR(150) DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- Sample data so the portal isn't empty on first login
-- Demo login: username "mariposa"  password "Password123!"
-- ============================================================

INSERT INTO suppliers (business_name, dti_sec_no, tin, business_category, work_email, username, password_hash, business_address, contact_person, contact_number, status, last_sign_in)
VALUES (
  'Mariposa Construction Supply Inc.', 'CN202610223', '123-456-789-000', 'Goods supplier',
  'contact@mariposa.com', 'mariposa',
  '$2y$10$Le2SzX4QwjCjsG1OkyB2Pu/5tgDuhTuwLzNvmvSvdXg2zLv7Vw6XG', -- Password123!
  'Calamba, Laguna, Philippines', 'Juan Dela Cruz', '0917-123-4567', 'verified', NOW()
);

INSERT INTO bid_opportunities (reference_no, title, description, procuring_entity, approved_budget, mode_of_procurement, delivery_period, pre_bid_conference, bid_submission_deadline, contact_person, contact_email, office_hours, status)
VALUES
('GPP-26-0417', 'Supply of Office Furniture and Fixtures',
 'The Department of Public Works and Highways, Region IV-A, invites eligible suppliers to bid for the supply and delivery of office furniture and fixtures for its district engineering offices, in accordance with the 2016 Revised Implementing Rules and Regulations of RA 9184.',
 'DPWH - Region IV-A', 1850000.00, 'Public Bidding', '45 calendar days', '2026-06-20 14:00:00', '2026-07-03 10:00:00',
 'Eng. R. Santos', 'bac.r4a@dpwh.gov.ph', 'Mon-Fri, 8AM-5PM', 'closing_soon'),
('GPP-26-0392', 'Rehabilitation of Barangay Health Station',
 'Rehabilitation works for a barangay health station facility including structural repairs and utilities upgrade.',
 'DOH - CALABARZON', 3200000.00, 'Public Bidding', '90 calendar days', '2026-06-24 14:00:00', '2026-07-06 10:00:00',
 'Eng. M. Reyes', 'bac@doh4a.gov.ph', 'Mon-Fri, 8AM-5PM', 'open'),
('GPP-26-0405', 'Procurement of Laptop Units for Field Offices',
 'Supply and delivery of laptop computer units for use in DICT field offices nationwide.',
 'DICT', 980000.00, 'Public Bidding', '30 calendar days', '2026-06-27 14:00:00', '2026-07-09 10:00:00',
 'Ms. L. Torres', 'bac@dict.gov.ph', 'Mon-Fri, 8AM-5PM', 'open');

INSERT INTO bid_timeline (opportunity_id, event_title, event_date, is_completed, sort_order) VALUES
(1, 'Invitation to bid published', 'Jun 12, 2026', 1, 1),
(1, 'Pre-bid conference held', 'Jun 20, 2026', 1, 2),
(1, 'Bid submission and opening', 'Jul 3, 2026, 10:00 AM', 0, 3),
(1, 'Post-qualification and award', 'Expected Jul 17, 2026', 0, 4);

INSERT INTO bid_documents (opportunity_id, file_name, file_size_kb) VALUES
(1, 'Invitation to Bid.pdf', 412),
(1, 'Bid Bulletin No. 1.pdf', 98),
(1, 'Technical Specifications.xlsx', 63);

INSERT INTO submissions (supplier_id, opportunity_id, bid_amount, status, submitted_at) VALUES
(1, 1, 1792400.00, 'bid_bond_due', '2026-06-28 09:00:00'),
(1, 2, 930000.00, 'under_evaluation', '2026-06-22 09:00:00');

INSERT INTO eligibility_documents (supplier_id, doc_name, status) VALUES
(1, "Mayor's Permit 2026.pdf", 'valid'),
(1, 'PhilGEPS Registration.pdf', 'valid'),
(1, 'Tax Clearance Certificate.pdf', 'expiring');

INSERT INTO activity_log (supplier_id, description, meta) VALUES
(1, 'Submission accepted - GPP-26-0301, Hospital Bedding Supplies', 'Jun 24, 2026 - BAC Secretariat, DOH'),
(1, 'Eligibility documents verified for 2026 renewal', 'Jun 18, 2026'),
(1, 'Bid bond required for GPP-26-0417 - due before closing', 'Due Jul 3, 2026');
