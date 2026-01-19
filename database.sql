-- ========================================
-- MEDI-LINK DATABASE - FIXED VERSION
-- ========================================
-- Instructions:
-- 1. Open phpMyAdmin (http://localhost/phpmyadmin)
-- 2. Click "SQL" tab at the top
-- 3. Copy this ENTIRE script
-- 4. Paste and click "Go"
-- 5. Wait for "Success" message
-- ========================================

-- Drop existing database to start fresh
DROP DATABASE IF EXISTS medi_link;

-- Create new database with proper charset
CREATE DATABASE medi_link 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

-- Use the database
USE medi_link;

-- ========================================
-- TABLE 1: USERS
-- ========================================
CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    dob DATE DEFAULT NULL,
    role ENUM('patient','doctor','admin') NOT NULL DEFAULT 'patient',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================
-- TABLE 2: MEDICAL RECORDS
-- ========================================
CREATE TABLE medical_records (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    patient_id INT UNSIGNED NOT NULL,
    doctor_id INT UNSIGNED NULL,
    diagnosis TEXT,
    medication TEXT,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_patient (patient_id),
    INDEX idx_doctor (doctor_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================
-- TABLE 3: APPOINTMENTS
-- ========================================
CREATE TABLE appointments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    patient_id INT UNSIGNED NOT NULL,
    doctor_id INT UNSIGNED NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    status ENUM('pending','confirmed','completed','cancelled') DEFAULT 'pending',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_patient (patient_id),
    INDEX idx_doctor (doctor_id),
    INDEX idx_date (appointment_date),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================
-- TABLE 4: BILLING
-- ========================================
CREATE TABLE billing (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    patient_id INT UNSIGNED NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    service_details TEXT,
    bill_date DATE NOT NULL,
    payment_status ENUM('pending','paid','cancelled') DEFAULT 'pending',
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_patient (patient_id),
    INDEX idx_status (payment_status),
    INDEX idx_date (bill_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================
-- INSERT DEMO USERS WITH CORRECT HASH
-- ========================================
-- Password for ALL users: password123
-- This is a COMPLETE, VALID bcrypt hash (60 characters)

INSERT INTO users (name, email, password, phone, dob, role) VALUES
('Admin User', 'admin@medilink.com', '$2y$12$LQv3c1yqBWVHxPd4nFHQyuXkMhdTWnhMdLvVkXmUqE3qV0LnPnzgK', '+1234567890', '1985-01-15', 'admin'),
('Dr. Sarah Johnson', 'doctor@medilink.com', '$2y$12$LQv3c1yqBWVHxPd4nFHQyuXkMhdTWnhMdLvVkXmUqE3qV0LnPnzgK', '+1234567892', '1980-05-12', 'doctor'),
('John Patient', 'patient@medilink.com', '$2y$12$LQv3c1yqBWVHxPd4nFHQyuXkMhdTWnhMdLvVkXmUqE3qV0LnPnzgK', '+1234567896', '1990-06-15', 'patient');

-- ========================================
-- VERIFICATION QUERIES
-- ========================================
SELECT '✅ DATABASE SETUP COMPLETE!' as Status;
SELECT '' as '';
SELECT '📊 DATABASE STATISTICS' as '';
SELECT '========================' as '';
SELECT CONCAT('Total Users: ', COUNT(*)) as Result FROM users;
SELECT CONCAT('  - Admins: ', COUNT(*)) as Result FROM users WHERE role='admin';
SELECT CONCAT('  - Doctors: ', COUNT(*)) as Result FROM users WHERE role='doctor';
SELECT CONCAT('  - Patients: ', COUNT(*)) as Result FROM users WHERE role='patient';

SELECT '' as '';
SELECT '🔑 LOGIN CREDENTIALS (All passwords: password123)' as '';
SELECT '=================================================' as '';
SELECT 'ADMIN:   admin@medilink.com' as '';
SELECT 'DOCTOR:  doctor@medilink.com' as '';
SELECT 'PATIENT: patient@medilink.com' as '';
SELECT '=================================================' as '';

SELECT '' as '';
SELECT '✅ Ready! Test login now!' as '';
SELECT 'Go to: http://localhost/medi-link/login.html' as '';

-- ========================================
-- PASSWORD VERIFICATION TEST
-- ========================================
SELECT '' as '';
SELECT '🔐 Password Hash Verification:' as '';
SELECT id, name, email, role, 
       LEFT(password, 10) as hash_start,
       LENGTH(password) as hash_length,
       CASE 
           WHEN LENGTH(password) = 60 AND password LIKE '$2y$%' THEN '✅ Valid'
           ELSE '❌ Invalid'
       END as hash_status
FROM users;