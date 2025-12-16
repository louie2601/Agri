-- =============================================
-- Agricultural Patent Registry System Database Schema
-- Complete SQL script for XAMPP/phpMyAdmin import
-- =============================================

-- Create database
DROP DATABASE IF EXISTS agri_patent_system;
CREATE DATABASE agri_patent_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE agri_patent_system;

-- =============================================
-- USERS TABLE
-- =============================================
DROP TABLE IF EXISTS users;
CREATE TABLE users (
    id INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','inventor','public') NOT NULL DEFAULT 'inventor',
    contact VARCHAR(255) NULL,
    organization VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- PATENT APPLICATIONS TABLE
-- =============================================
DROP TABLE IF EXISTS patent_applications;
CREATE TABLE patent_applications (
    id INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT(11) UNSIGNED NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    category VARCHAR(100) NOT NULL,
    subcategory VARCHAR(100) NULL,
    ip_status ENUM('proposed','patented') NOT NULL DEFAULT 'proposed',
    date_registered DATE NULL,
    design_model VARCHAR(150) NULL,
    status ENUM('submitted','under_review','approved','rejected') NOT NULL DEFAULT 'submitted',
    patent_registration_number VARCHAR(50) NULL,
    date_submitted TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    approved_at TIMESTAMP NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY patent_registration_number (patent_registration_number),
    KEY user_id (user_id),
    KEY status (status),
    KEY category (category),
    KEY subcategory (subcategory),
    CONSTRAINT fk_patent_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- PATENT OWNERS TABLE (supports multiple owners per application)
-- =============================================
DROP TABLE IF EXISTS patent_owners;
CREATE TABLE patent_owners (
    id INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    patent_application_id INT(11) UNSIGNED NOT NULL,
    owner_name VARCHAR(255) NOT NULL,
    owner_contact VARCHAR(255) NULL,
    owner_organization VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY patent_application_id (patent_application_id),
    CONSTRAINT fk_owner_patent FOREIGN KEY (patent_application_id) REFERENCES patent_applications(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- DOCUMENTS TABLE
-- =============================================
DROP TABLE IF EXISTS documents;
CREATE TABLE documents (
    id INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    patent_application_id INT(11) UNSIGNED NOT NULL,
    filename VARCHAR(255) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_type VARCHAR(100) NOT NULL,
    file_size INT(11) NOT NULL,
    uploaded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY patent_application_id (patent_application_id),
    CONSTRAINT fk_document_patent FOREIGN KEY (patent_application_id) REFERENCES patent_applications(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- REVIEWS TABLE
-- =============================================
DROP TABLE IF EXISTS reviews;
CREATE TABLE reviews (
    id INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    patent_application_id INT(11) UNSIGNED NOT NULL,
    admin_id INT(11) UNSIGNED NOT NULL,
    status ENUM('approved','rejected') NOT NULL,
    comments TEXT NULL,
    reviewed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY patent_application_id (patent_application_id),
    KEY admin_id (admin_id),
    CONSTRAINT fk_review_patent FOREIGN KEY (patent_application_id) REFERENCES patent_applications(id) ON DELETE CASCADE,
    CONSTRAINT fk_review_admin FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- NOTIFICATIONS TABLE
-- =============================================
DROP TABLE IF EXISTS notifications;
CREATE TABLE notifications (
    id INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT(11) UNSIGNED NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info','success','warning','error') NOT NULL DEFAULT 'info',
    is_read BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY user_id (user_id),
    KEY is_read (is_read),
    KEY type (type),
    link VARCHAR(500) NULL,
    CONSTRAINT fk_notification_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- AUDIT LOGS TABLE
-- =============================================
DROP TABLE IF EXISTS audit_logs;
CREATE TABLE audit_logs (
    id INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT(11) UNSIGNED NULL,
    action VARCHAR(255) NOT NULL,
    table_name VARCHAR(100) NOT NULL,
    record_id INT(11) NULL,
    old_values TEXT NULL,
    new_values TEXT NULL,
    ip_address VARCHAR(45) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY user_id (user_id),
    KEY action (action),
    KEY table_name (table_name),
    KEY created_at (created_at),
    CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- INSERT DEFAULT DATA
-- =============================================

-- Insert default administrator
INSERT INTO users (name, email, password, role, organization) VALUES
('System Administrator', 'admin@agripatent.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi', 'admin', 'Agri Patent Registry');

-- Insert additional administrator
INSERT INTO users (name, email, password, role, organization) VALUES
('Agricultural Admin', 'agriadmin@agripatent.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi', 'admin', 'Ministry of Agriculture');

-- Insert sample inventor
INSERT INTO users (name, email, password, role, organization, contact) VALUES
('Dr. Jane Smith', 'inventor@agripatent.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi', 'inventor', 'AgriTech Research Institute', '+1-555-0123');

-- Insert sample public user
INSERT INTO users (name, email, password, role) VALUES
('John Farmer', 'farmer@agripatent.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi', 'public');

-- Insert sample approved patent application
INSERT INTO patent_applications (user_id, title, description, category, subcategory, status, patent_registration_number, approved_at) VALUES
(2, 'Smart Irrigation System with IoT Sensors', 'An intelligent irrigation system that uses IoT sensors to monitor soil moisture, weather conditions, and crop water requirements in real-time. The system automatically adjusts water distribution to optimize crop yield while conserving water resources. Features include mobile app integration, automated scheduling, and data analytics for precision agriculture.', 'irrigation', NULL, 'approved', 'AGP-2025-0001', DATE_SUB(NOW(), INTERVAL 30 DAY));

-- Insert sample document for the patent
INSERT INTO documents (patent_application_id, filename, original_name, file_path, file_type, file_size) VALUES
(1, 'smart_irrigation_specs.pdf', 'Smart_Irrigation_Technical_Specs.pdf', '/uploads/patents/smart_irrigation_specs.pdf', 'pdf', 2048576);

-- Insert sample notification
INSERT INTO notifications (user_id, title, message, type, is_read) VALUES
(2, 'Welcome to Agri Patent Registry!', 'Thank you for joining our platform. You can now submit your agricultural innovations for patent protection.', 'success', FALSE);

-- Insert sample audit log
INSERT INTO audit_logs (user_id, action, table_name, record_id, new_values, ip_address) VALUES
(1, 'SYSTEM_SETUP', 'database', NULL, '{"setup": "complete", "tables": 6, "users": 3}', '127.0.0.1');

-- =============================================
-- CREATE INDEXES FOR PERFORMANCE
-- =============================================

-- Users table indexes
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_role ON users(role);

-- Patent applications indexes
CREATE INDEX idx_patent_status ON patent_applications(status);
CREATE INDEX idx_patent_category ON patent_applications(category);
CREATE INDEX idx_patent_user_id ON patent_applications(user_id);
CREATE INDEX idx_patent_approved_at ON patent_applications(approved_at);
CREATE INDEX idx_patent_subcategory ON patent_applications(subcategory);

-- Documents indexes
CREATE INDEX idx_documents_patent_id ON documents(patent_application_id);

-- Notifications indexes
CREATE INDEX idx_notifications_user_id ON notifications(user_id);
CREATE INDEX idx_notifications_is_read ON notifications(is_read);

-- Audit logs indexes
CREATE INDEX idx_audit_user_id ON audit_logs(user_id);
CREATE INDEX idx_audit_created_at ON audit_logs(created_at);

-- =============================================
-- DATABASE SCHEMA COMPLETE
-- =============================================

SELECT 'Database schema created successfully!' as status;
SELECT COUNT(*) as total_tables FROM information_schema.tables WHERE table_schema = 'agri_patent_system';
SELECT 'Default accounts created:' as info;
SELECT CONCAT('Admin: ', email, ' / Password: admin123') as admin_account FROM users WHERE role = 'admin';
-- =============================================
-- PATENT REVIEWS TABLE
-- =============================================
DROP TABLE IF EXISTS patent_reviews;
CREATE TABLE patent_reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patent_id INT(11) UNSIGNED NOT NULL,
    user_id INT(11) UNSIGNED NOT NULL,
    rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patent_id) REFERENCES patent_applications(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE (patent_id, user_id) -- A user can only review a patent once
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add index for patent_id and user_id for faster lookups
CREATE INDEX idx_patent_reviews_patent_id ON patent_reviews(patent_id);
CREATE INDEX idx_patent_reviews_user_id ON patent_reviews(user_id);

SELECT CONCAT('Inventor: ', email, ' / Password: inventor123') as inventor_account FROM users WHERE role = 'inventor' LIMIT 1;
