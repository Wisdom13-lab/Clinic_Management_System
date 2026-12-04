-- Clinic Flow Management System - Database Schema & Sample Seed Data
-- Database Name: clinic_db
-- Target Server: MySQL 5.7+ / MySQL 8.0+ / MariaDB

CREATE DATABASE IF NOT EXISTS `clinic_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `clinic_db`;

-- --------------------------------------------------------
-- Table structure for table `patients`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `billing`;
DROP TABLE IF EXISTS `prescriptions`;
DROP TABLE IF EXISTS `consultations`;
DROP TABLE IF EXISTS `vitals`;
DROP TABLE IF EXISTS `visits`;
DROP TABLE IF EXISTS `patients`;

CREATE TABLE `patients` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `patient_code` VARCHAR(20) NOT NULL UNIQUE,
    `full_name` VARCHAR(100) NOT NULL,
    `dob` DATE NOT NULL,
    `gender` ENUM('Male', 'Female', 'Other') NOT NULL,
    `phone` VARCHAR(20) NOT NULL,
    `blood_group` VARCHAR(10) DEFAULT 'Unknown',
    `allergies` TEXT DEFAULT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `visits`
-- --------------------------------------------------------

CREATE TABLE `visits` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `patient_id` INT NOT NULL,
    `token_no` VARCHAR(20) NOT NULL,
    `visit_date` DATE NOT NULL,
    `visit_type` VARCHAR(50) DEFAULT 'General Consultation',
    `chief_complaint` TEXT NOT NULL,
    `priority` ENUM('Routine', 'Urgent', 'Emergency') DEFAULT 'Routine',
    `status` ENUM('Reception', 'Triage', 'Doctor', 'Pharmacy', 'Completed', 'Cancelled') DEFAULT 'Reception',
    `checkin_time` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `triage_time` DATETIME DEFAULT NULL,
    `doctor_time` DATETIME DEFAULT NULL,
    `pharmacy_time` DATETIME DEFAULT NULL,
    `completed_time` DATETIME DEFAULT NULL,
    CONSTRAINT `fk_visits_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `vitals`
-- --------------------------------------------------------

CREATE TABLE `vitals` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `visit_id` INT NOT NULL UNIQUE,
    `systolic` INT NOT NULL,
    `diastolic` INT NOT NULL,
    `pulse` INT NOT NULL,
    `temperature` DECIMAL(4,1) NOT NULL,
    `spo2` INT NOT NULL,
    `weight` DECIMAL(5,1) NOT NULL,
    `height` DECIMAL(5,1) NOT NULL,
    `bmi` DECIMAL(4,1) NOT NULL,
    `pain_scale` INT DEFAULT 0,
    `triage_notes` TEXT DEFAULT NULL,
    `recorded_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_vitals_visit` FOREIGN KEY (`visit_id`) REFERENCES `visits` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `consultations`
-- --------------------------------------------------------

CREATE TABLE `consultations` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `visit_id` INT NOT NULL UNIQUE,
    `doctor_name` VARCHAR(100) DEFAULT 'Dr. Sarah Jenkins, MD',
    `diagnosis` TEXT NOT NULL,
    `clinical_notes` TEXT NOT NULL,
    `treatment_plan` TEXT DEFAULT NULL,
    `consulted_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_consultations_visit` FOREIGN KEY (`visit_id`) REFERENCES `visits` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `prescriptions`
-- --------------------------------------------------------

CREATE TABLE `prescriptions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `visit_id` INT NOT NULL,
    `medication_name` VARCHAR(100) NOT NULL,
    `dosage` VARCHAR(50) NOT NULL,
    `frequency` VARCHAR(50) NOT NULL,
    `duration` VARCHAR(50) NOT NULL,
    `dispensed` TINYINT(1) DEFAULT 0,
    CONSTRAINT `fk_prescriptions_visit` FOREIGN KEY (`visit_id`) REFERENCES `visits` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `billing`
-- --------------------------------------------------------

CREATE TABLE `billing` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `visit_id` INT NOT NULL UNIQUE,
    `consultation_fee` DECIMAL(10,2) NOT NULL DEFAULT 40.00,
    `medication_fee` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `procedure_fee` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `total_amount` DECIMAL(10,2) NOT NULL DEFAULT 40.00,
    `payment_method` VARCHAR(50) DEFAULT 'Cash',
    `payment_status` ENUM('Pending', 'Paid', 'Waived') DEFAULT 'Pending',
    `billed_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_billing_visit` FOREIGN KEY (`visit_id`) REFERENCES `visits` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Sample Data Insertion
-- --------------------------------------------------------

INSERT INTO `patients` (`id`, `patient_code`, `full_name`, `dob`, `gender`, `phone`, `blood_group`, `allergies`) VALUES
(1, 'P-1001', 'Eleanor Vance', '1988-04-12', 'Female', '+1 555-0192', 'A+', 'Penicillin'),
(2, 'P-1002', 'Marcus Brody', '1975-09-23', 'Male', '+1 555-0184', 'O+', 'None'),
(3, 'P-1003', 'Sophia Rodriguez', '1995-11-04', 'Female', '+1 555-0177', 'B-', 'Sulfa Drugs'),
(4, 'P-1004', 'David Miller', '1962-02-18', 'Male', '+1 555-0163', 'AB+', 'Dust Mites'),
(5, 'P-1005', 'Amara Okafor', '2001-07-30', 'Female', '+1 555-0158', 'O-', 'None');

INSERT INTO `visits` (`id`, `patient_id`, `token_no`, `visit_date`, `visit_type`, `chief_complaint`, `priority`, `status`, `checkin_time`, `triage_time`, `doctor_time`, `pharmacy_time`, `completed_time`) VALUES
(1, 1, 'Q-101', CURDATE(), 'Emergency', 'Acute chest pressure and shortness of breath', 'Emergency', 'Reception', NOW(), NULL, NULL, NULL, NULL),
(2, 2, 'Q-102', CURDATE(), 'General Consultation', 'High fever (38.8 C), severe body pain and dry cough', 'Urgent', 'Triage', NOW(), NOW(), NULL, NULL, NULL),
(3, 3, 'Q-103', CURDATE(), 'Follow-up', 'Persistent right wrist pain following sports injury', 'Routine', 'Doctor', NOW(), NOW(), NULL, NULL, NULL),
(4, 4, 'Q-104', CURDATE(), 'Consultation', 'Hypertension routine monitoring & prescription renewal', 'Routine', 'Pharmacy', NOW(), NOW(), NOW(), NULL, NULL),
(5, 5, 'Q-100', CURDATE(), 'Lab/X-Ray', 'Seasonal allergic rhinitis & throat itchiness', 'Routine', 'Completed', NOW(), NOW(), NOW(), NOW(), NOW());

INSERT INTO `vitals` (`visit_id`, `systolic`, `diastolic`, `pulse`, `temperature`, `spo2`, `weight`, `height`, `bmi`, `pain_scale`, `triage_notes`) VALUES
(2, 134, 88, 92, 38.8, 97, 82.5, 178.0, 26.0, 6, 'Patient is lethargic, clear breath sounds, elevated temp. Needs doctor review.'),
(3, 118, 76, 72, 36.6, 99, 61.0, 165.0, 22.4, 4, 'Moderate localized swelling over distal radius. No active bleeding.'),
(4, 142, 90, 78, 36.8, 98, 88.0, 172.0, 29.7, 1, 'Stage 1 Hypertension noted. Patient compliant with reduced sodium intake.'),
(5, 112, 70, 68, 36.5, 99, 54.0, 160.0, 21.1, 0, 'Vitals within normal limits. Clear nasal discharge.');

INSERT INTO `consultations` (`visit_id`, `doctor_name`, `diagnosis`, `clinical_notes`, `treatment_plan`) VALUES
(4, 'Dr. Sarah Jenkins, MD', 'Essential Primary Hypertension (ICD-10 I10)', 'BP slightly elevated at 142/90. Heart sounds normal S1/S2, no pedal edema.', 'Continue lifestyle modification. Adjust Amlodipine dosage.'),
(5, 'Dr. Robert Chen, MD', 'Allergic Rhinitis (ICD-10 J30.9)', 'Pharynx mildly erythematous. Lungs clear to auscultation bilaterally.', 'Antihistamine therapy & saline nasal rinse.');

INSERT INTO `prescriptions` (`visit_id`, `medication_name`, `dosage`, `frequency`, `duration`, `dispensed`) VALUES
(4, 'Amlodipine Besylate', '10mg', 'Once daily in the morning', '30 Days', 0),
(4, 'Hydrochlorothiazide', '12.5mg', 'Once daily in the morning', '30 Days', 0),
(5, 'Cetirizine HCl', '10mg', '1 tablet at bedtime', '14 Days', 1),
(5, 'Fluticasone Propionate Nasal Spray', '50mcg/actuation', '2 sprays each nostril daily', '1 Bottle', 1);

INSERT INTO `billing` (`visit_id`, `consultation_fee`, `medication_fee`, `procedure_fee`, `total_amount`, `payment_method`, `payment_status`) VALUES
(4, 45.00, 28.50, 0.00, 73.50, 'Credit Card', 'Pending'),
(5, 40.00, 22.00, 15.00, 77.00, 'Cash', 'Paid');
