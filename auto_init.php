<?php
// auto_init.php - Database schema setup & mock data seeder

$conn = mysqli_connect('127.0.0.1', 'root', '');
if (!$conn) {
    die("Error connecting to MySQL root: " . mysqli_connect_error());
}

// 1. Create database
mysqli_query($conn, "CREATE DATABASE IF NOT EXISTS clinic_db DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
mysqli_select_db($conn, 'clinic_db');

// 2. Create Patients Table
$sql_patients = "CREATE TABLE IF NOT EXISTS patients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_code VARCHAR(20) NOT NULL UNIQUE,
    full_name VARCHAR(100) NOT NULL,
    dob DATE NOT NULL,
    gender ENUM('Male', 'Female', 'Other') NOT NULL,
    phone VARCHAR(20) NOT NULL,
    blood_group VARCHAR(10) DEFAULT 'Unknown',
    allergies TEXT DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
mysqli_query($conn, $sql_patients);

// 3. Create Visits Table
$sql_visits = "CREATE TABLE IF NOT EXISTS visits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    token_no VARCHAR(20) NOT NULL,
    visit_date DATE NOT NULL,
    visit_type VARCHAR(50) DEFAULT 'General Consultation',
    chief_complaint TEXT NOT NULL,
    priority ENUM('Routine', 'Urgent', 'Emergency') DEFAULT 'Routine',
    status ENUM('Reception', 'Triage', 'Doctor', 'Pharmacy', 'Completed', 'Cancelled') DEFAULT 'Reception',
    checkin_time DATETIME DEFAULT CURRENT_TIMESTAMP,
    triage_time DATETIME DEFAULT NULL,
    doctor_time DATETIME DEFAULT NULL,
    pharmacy_time DATETIME DEFAULT NULL,
    completed_time DATETIME DEFAULT NULL,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
mysqli_query($conn, $sql_visits);

// 4. Create Vitals Table
$sql_vitals = "CREATE TABLE IF NOT EXISTS vitals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    visit_id INT NOT NULL UNIQUE,
    systolic INT NOT NULL,
    diastolic INT NOT NULL,
    pulse INT NOT NULL,
    temperature DECIMAL(4,1) NOT NULL,
    spo2 INT NOT NULL,
    weight DECIMAL(5,1) NOT NULL,
    height DECIMAL(5,1) NOT NULL,
    bmi DECIMAL(4,1) NOT NULL,
    pain_scale INT DEFAULT 0,
    triage_notes TEXT DEFAULT NULL,
    recorded_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (visit_id) REFERENCES visits(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
mysqli_query($conn, $sql_vitals);

// 5. Create Consultations Table
$sql_consultations = "CREATE TABLE IF NOT EXISTS consultations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    visit_id INT NOT NULL UNIQUE,
    doctor_name VARCHAR(100) DEFAULT 'Dr. Sarah Jenkins, MD',
    diagnosis TEXT NOT NULL,
    clinical_notes TEXT NOT NULL,
    treatment_plan TEXT DEFAULT NULL,
    consulted_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (visit_id) REFERENCES visits(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
mysqli_query($conn, $sql_consultations);

// 6. Create Prescriptions Table
$sql_prescriptions = "CREATE TABLE IF NOT EXISTS prescriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    visit_id INT NOT NULL,
    medication_name VARCHAR(100) NOT NULL,
    dosage VARCHAR(50) NOT NULL,
    frequency VARCHAR(50) NOT NULL,
    duration VARCHAR(50) NOT NULL,
    dispensed TINYINT(1) DEFAULT 0,
    FOREIGN KEY (visit_id) REFERENCES visits(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
mysqli_query($conn, $sql_prescriptions);

// 7. Create Billing Table
$sql_billing = "CREATE TABLE IF NOT EXISTS billing (
    id INT AUTO_INCREMENT PRIMARY KEY,
    visit_id INT NOT NULL UNIQUE,
    consultation_fee DECIMAL(10,2) NOT NULL DEFAULT 40.00,
    medication_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    procedure_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    total_amount DECIMAL(10,2) NOT NULL DEFAULT 40.00,
    payment_method VARCHAR(50) DEFAULT 'Cash',
    payment_status ENUM('Pending', 'Paid', 'Waived') DEFAULT 'Pending',
    billed_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (visit_id) REFERENCES visits(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
mysqli_query($conn, $sql_billing);

// Check if seeding is needed
$res = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM patients");
$row = mysqli_fetch_assoc($res);
if ($row['cnt'] == 0) {
    // Seed Patients
    $today = date('Y-m-d');
    $now = date('Y-m-d H:i:s');
    
    $p1 = "INSERT INTO patients (patient_code, full_name, dob, gender, phone, blood_group, allergies) VALUES 
    ('P-1001', 'Eleanor Vance', '1988-04-12', 'Female', '+1 555-0192', 'A+', 'Penicillin'),
    ('P-1002', 'Marcus Brody', '1975-09-23', 'Male', '+1 555-0184', 'O+', 'None'),
    ('P-1003', 'Sophia Rodriguez', '1995-11-04', 'Female', '+1 555-0177', 'B-', 'Sulfa Drugs'),
    ('P-1004', 'David Miller', '1962-02-18', 'Male', '+1 555-0163', 'AB+', 'Dust Mites'),
    ('P-1005', 'Amara Okafor', '2001-07-30', 'Female', '+1 555-0158', 'O-', 'None');";
    mysqli_query($conn, $p1);

    // Seed Visits across different stages of clinic flow:
    // 1. Reception (Waiting Triage) - Eleanor Vance (Emergency)
    $v1 = "INSERT INTO visits (patient_id, token_no, visit_date, visit_type, chief_complaint, priority, status, checkin_time) VALUES 
    (1, 'Q-101', '$today', 'Emergency', 'Acute chest pressure and shortness of breath', 'Emergency', 'Reception', DATE_SUB('$now', INTERVAL 15 MINUTE));";
    mysqli_query($conn, $v1);

    // 2. Triage (Nurse Station) - Marcus Brody (Urgent)
    $v2 = "INSERT INTO visits (patient_id, token_no, visit_date, visit_type, chief_complaint, priority, status, checkin_time, triage_time) VALUES 
    (2, 'Q-102', '$today', 'General Consultation', 'High fever (38.8 C), severe body pain and dry cough', 'Urgent', 'Triage', DATE_SUB('$now', INTERVAL 35 MINUTE), DATE_SUB('$now', INTERVAL 20 MINUTE));";
    mysqli_query($conn, $v2);
    $v2_id = mysqli_insert_id($conn);

    // Vitals for Marcus Brody
    mysqli_query($conn, "INSERT INTO vitals (visit_id, systolic, diastolic, pulse, temperature, spo2, weight, height, bmi, pain_scale, triage_notes) VALUES 
    ($v2_id, 134, 88, 92, 38.8, 97, 82.5, 178.0, 26.0, 6, 'Patient is lethargic, clear breath sounds, elevated temp. Needs doctor review.');");

    // 3. Doctor Consultation - Sophia Rodriguez (Waiting for Doctor)
    $v3 = "INSERT INTO visits (patient_id, token_no, visit_date, visit_type, chief_complaint, priority, status, checkin_time, triage_time) VALUES 
    (3, 'Q-103', '$today', 'Follow-up', 'Persistent right wrist pain following sports injury', 'Routine', 'Doctor', DATE_SUB('$now', INTERVAL 50 MINUTE), DATE_SUB('$now', INTERVAL 30 MINUTE));";
    mysqli_query($conn, $v3);
    $v3_id = mysqli_insert_id($conn);

    mysqli_query($conn, "INSERT INTO vitals (visit_id, systolic, diastolic, pulse, temperature, spo2, weight, height, bmi, pain_scale, triage_notes) VALUES 
    ($v3_id, 118, 76, 72, 36.6, 99, 61.0, 165.0, 22.4, 4, 'Moderate localized swelling over distal radius. No active bleeding.');");

    // 4. Pharmacy & Billing - David Miller (Waiting Dispense & Bill)
    $v4 = "INSERT INTO visits (patient_id, token_no, visit_date, visit_type, chief_complaint, priority, status, checkin_time, triage_time, doctor_time) VALUES 
    (4, 'Q-104', '$today', 'Consultation', 'Hypertension routine monitoring & prescription renewal', 'Routine', 'Pharmacy', DATE_SUB('$now', INTERVAL 75 MINUTE), DATE_SUB('$now', INTERVAL 60 MINUTE), DATE_SUB('$now', INTERVAL 25 MINUTE));";
    mysqli_query($conn, $v4);
    $v4_id = mysqli_insert_id($conn);

    mysqli_query($conn, "INSERT INTO vitals (visit_id, systolic, diastolic, pulse, temperature, spo2, weight, height, bmi, pain_scale, triage_notes) VALUES 
    ($v4_id, 142, 90, 78, 36.8, 98, 88.0, 172.0, 29.7, 1, 'Stage 1 Hypertension noted. Patient compliant with reduced sodium intake.');");

    mysqli_query($conn, "INSERT INTO consultations (visit_id, doctor_name, diagnosis, clinical_notes, treatment_plan) VALUES 
    ($v4_id, 'Dr. Sarah Jenkins, MD', 'Essential Primary Hypertension (ICD-10 I10)', 'BP slightly elevated at 142/90. Heart sounds normal S1/S2, no pedal edema.', 'Continue lifestyle modification. Adjust Amlodipine dosage.');");

    mysqli_query($conn, "INSERT INTO prescriptions (visit_id, medication_name, dosage, frequency, duration, dispensed) VALUES 
    ($v4_id, 'Amlodipine Besylate', '10mg', 'Once daily in the morning', '30 Days', 0),
    ($v4_id, 'Hydrochlorothiazide', '12.5mg', 'Once daily in the morning', '30 Days', 0);");

    mysqli_query($conn, "INSERT INTO billing (visit_id, consultation_fee, medication_fee, procedure_fee, total_amount, payment_method, payment_status) VALUES 
    ($v4_id, 45.00, 28.50, 0.00, 73.50, 'Credit Card', 'Pending');");

    // 5. Completed Visit - Amara Okafor
    $v5 = "INSERT INTO visits (patient_id, token_no, visit_date, visit_type, chief_complaint, priority, status, checkin_time, triage_time, doctor_time, pharmacy_time, completed_time) VALUES 
    (5, 'Q-100', '$today', 'Lab/X-Ray', 'Seasonal allergic rhinitis & throat itchiness', 'Routine', 'Completed', DATE_SUB('$now', INTERVAL 120 MINUTE), DATE_SUB('$now', INTERVAL 105 MINUTE), DATE_SUB('$now', INTERVAL 70 MINUTE), DATE_SUB('$now', INTERVAL 40 MINUTE), DATE_SUB('$now', INTERVAL 10 MINUTE));";
    mysqli_query($conn, $v5);
    $v5_id = mysqli_insert_id($conn);

    mysqli_query($conn, "INSERT INTO vitals (visit_id, systolic, diastolic, pulse, temperature, spo2, weight, height, bmi, pain_scale, triage_notes) VALUES 
    ($v5_id, 112, 70, 68, 36.5, 99, 54.0, 160.0, 21.1, 0, 'Vitals within normal limits. Clear nasal discharge.');");

    mysqli_query($conn, "INSERT INTO consultations (visit_id, doctor_name, diagnosis, clinical_notes, treatment_plan) VALUES 
    ($v5_id, 'Dr. Robert Chen, MD', 'Allergic Rhinitis (ICD-10 J30.9)', 'Pharynx mildly erythematous. Lungs clear to auscultation bilaterally.', 'Antihistamine therapy & saline nasal rinse.');");

    mysqli_query($conn, "INSERT INTO prescriptions (visit_id, medication_name, dosage, frequency, duration, dispensed) VALUES 
    ($v5_id, 'Cetirizine HCl', '10mg', '1 tablet at bedtime', '14 Days', 1),
    ($v5_id, 'Fluticasone Propionate Nasal Spray', '50mcg/actuation', '2 sprays each nostril daily', '1 Bottle', 1);");

    mysqli_query($conn, "INSERT INTO billing (visit_id, consultation_fee, medication_fee, procedure_fee, total_amount, payment_method, payment_status) VALUES 
    ($v5_id, 40.00, 22.00, 15.00, 77.00, 'Cash', 'Paid');");
}

mysqli_close($conn);
?>
