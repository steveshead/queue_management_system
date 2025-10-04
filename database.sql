-- Queue Management System Database Setup
CREATE DATABASE IF NOT EXISTS queue_system;
USE queue_system;

-- Queue table to store customer information
CREATE TABLE IF NOT EXISTS queue (
 id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL,
 phone VARCHAR(20),
 service_type VARCHAR(50),
 status ENUM('waiting', 'serving', 'completed', 'no_show') DEFAULT 'waiting',
 position INT,
 notes TEXT,
 service_start_time TIMESTAMP NULL,
 service_end_time TIMESTAMP NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- If upgrading existing database, run this to add missing columns:
-- ALTER TABLE queue ADD COLUMN notes TEXT AFTER position;
-- ALTER TABLE queue ADD COLUMN service_start_time TIMESTAMP NULL AFTER notes;
-- ALTER TABLE queue ADD COLUMN service_end_time TIMESTAMP NULL AFTER service_start_time;
-- ALTER TABLE queue MODIFY COLUMN status ENUM('waiting', 'serving', 'completed', 'no_show') DEFAULT 'waiting';

-- Settings table for configuration
CREATE TABLE IF NOT EXISTS settings (
id INT AUTO_INCREMENT PRIMARY KEY,
setting_name VARCHAR(50) UNIQUE,
setting_value VARCHAR(255)
);

-- Admin users table
CREATE TABLE IF NOT EXISTS admin_users (
id INT AUTO_INCREMENT PRIMARY KEY,
username VARCHAR(50) UNIQUE NOT NULL,
password_hash VARCHAR(255) NOT NULL,
full_name VARCHAR(100),
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
last_login TIMESTAMP NULL,
is_active BOOLEAN DEFAULT TRUE
);

-- Insert default settings
INSERT IGNORE INTO settings (setting_name, setting_value) VALUES
('store_name', 'Customer Service Center'),
('estimated_time_per_customer', '15'),
('max_queue_size', '50');

-- Insert default admin user (username: admin, password: admin123)
INSERT IGNORE INTO admin_users (username, password_hash, full_name) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator');

-- Sample data for testing
INSERT INTO queue (name, phone, service_type, status, position) VALUES
('John Doe', '555-0123', 'General Inquiry', 'waiting', 1),
('Jane Smith', '555-0456', 'Technical Support', 'waiting', 2),
('Bob Johnson', '555-0789', 'Sales', 'waiting', 3);