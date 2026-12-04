<?php
// consultation.php - Doctor Station: Clinical Examination, Diagnosis & Prescription
require_once __DIR__ . '/db.php';

$message = '';
$error = '';

// Handle POST Consultation & Prescription saving
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_consultation') {
    $visit_id = intval($_POST['visit_id']);
    $doctor_name = sanitize_input($_POST['doctor_name'] ?? 'Dr. Sarah Jenkins, MD');
    $diagnosis = sanitize_input($_POST['diagnosis'] ?? '');
    $clinical_notes = sanitize_input($_POST['clinical_notes'] ?? '');
    $treatment_plan = sanitize_input($_POST['treatment_plan'] ?? '');
    $next_stage = sanitize_input($_POST['next_stage'] ?? 'Pharmacy');

    if ($visit_id <= 0 || empty($diagnosis) || empty($clinical_notes)) {
        $error = "Please provide both a Diagnosis and Clinical Notes for this consultation.";
    } else {
        $now = date('Y-m-d H:i:s');

        // Upsert Consultation
        $existing_c = db_fetch_one("SELECT id FROM consultations WHERE visit_id = ?", "i", [$visit_id]);
        if ($existing_c) {
            db_query("UPDATE consultations SET doctor_name=?, diagnosis=?, clinical_notes=?, treatment_plan=?, consulted_at=? WHERE visit_id=?",
                "sssssi", [$doctor_name, $diagnosis, $clinical_notes, $treatment_plan, $now, $visit_id]);
        } else {
            db_query("INSERT INTO consultations (visit_id, doctor_name, diagnosis, clinical_notes, treatment_plan, consulted_at) VALUES (?, ?, ?, ?, ?, ?)",
                "isssss", [$visit_id, $doctor_name, $diagnosis, $clinical_notes, $treatment_plan, $now]);
        }

        // Handle Prescriptions List
        db_query("DELETE FROM prescriptions WHERE visit_id = ?", "i", [$visit_id]);
        
        $med_names = $_POST['med_name'] ?? [];
        $dosages = $_POST['dosage'] ?? [];
        $frequencies = $_POST['frequency'] ?? [];
        $durations = $_POST['duration'] ?? [];

        $rx_count = 0;
        for ($i = 0; $i < count($med_names); $i++) {
            $m_name = sanitize_input($med_names[$i]);
            $d_dose = sanitize_input($dosages[$i] ?? '');
            $f_freq = sanitize_input($frequencies[$i] ?? '');
            $dur = sanitize_input($durations[$i] ?? '');

            if (!empty($m_name)) {
                db_query("INSERT INTO prescriptions (visit_id, medication_name, dosage, frequency, duration, dispensed) VALUES (?, ?, ?, ?, ?, 0)",
                    "issss", [$visit_id, $m_name, $d_dose, $f_freq, $dur]);
                $rx_count++;
            }
        }

        // Ensure Billing record exists for this visit
        $med_fee = $rx_count * 12.50; // default estimated fee per rx
        $existing_bill = db_fetch_one("SELECT id FROM billing WHERE visit_id = ?", "i", [$visit_id]);
        if (!$existing_bill) {
            $consult_fee = 40.00;
            $total = $consult_fee + $med_fee;
            db_query("INSERT INTO billing (visit_id, consultation_fee, medication_fee, procedure_fee, total_amount, payment_method, payment_status) VALUES (?, ?, ?, 0.00, ?, 'Cash', 'Pending')",
                "iddd", [$visit_id, $consult_fee, $med_fee, $total]);
        } else {
            db_query("UPDATE billing SET medication_fee = ?, total_amount = (consultation_fee + procedure_fee + ?) WHERE visit_id = ?", "ddi", [$med_fee, $med_fee, $visit_id]);
        }

        // Update Visit Status
        if ($next_stage === 'Pharmacy') {
            db_query("UPDATE visits SET status = 'Pharmacy', doctor_time = ? WHERE id = ?", "si", [$now, $visit_id]);
            $message = "Consultation recorded! Patient transferred to Pharmacy & Billing station.";
        } else {
            db_query("UPDATE visits SET status = 'Completed', doctor_time = ?, completed_time = ? WHERE id = ?", "ssi", [$now, $now, $visit_id]);
            $message = "Consultation saved and visit marked as Completed!";
        }
    }
}

// Get selected visit_id
$selected_visit_id = isset($_GET['visit_id']) ? intval($_GET['visit_id']) : 0;

// Fetch patients waiting for doctor
$today = date('Y-m-d');
$doctor_queue = db_fetch_all("SELECT v.id as visit_id, v.token_no, v.chief_complaint, v.priority, v.status, p.full_name, p.patient_code, p.gender, p.dob, p.allergies 
    FROM visits v 
    JOIN patients p ON v.patient_id = p.id 
    WHERE v.visit_date = ? AND v.status IN ('Doctor', 'Triage')
    ORDER BY CASE v.priority WHEN 'Emergency' THEN 1 WHEN 'Urgent' THEN 2 ELSE 3 END, v.triage_time ASC, v.checkin_time ASC", "s", [$today]);

if ($selected_visit_id === 0 && !empty($doctor_queue)) {
    $selected_visit_id = $doctor_queue[0]['visit_id'];
}

// Fetch details for active consultation
$active_visit = null;
$vitals = null;
$consultation = null;
$prescriptions = [];
$past_history = [];

if ($selected_visit_id > 0) {
    $active_visit = db_fetch_one("SELECT v.*, p.patient_code, p.full_name, p.dob, p.gender, p.phone, p.blood_group, p.allergies, p.id as p_id
        FROM visits v 
        JOIN patients p ON v.patient_id = p.id 
        WHERE v.id = ?", "i", [$selected_visit_id]);

    if ($active_visit) {
        $vitals = db_fetch_one("SELECT * FROM vitals WHERE visit_id = ?", "i", [$selected_visit_id]);
        $consultation = db_fetch_one("SELECT * FROM consultations WHERE visit_id = ?", "i", [$selected_visit_id]);
        $prescriptions = db_fetch_all("SELECT * FROM prescriptions WHERE visit_id = ?", "i", [$selected_visit_id]);
        
        // Fetch past visits for history
        $past_history = db_fetch_all("SELECT v.visit_date, v.chief_complaint, c.diagnosis, c.treatment_plan, c.doctor_name
            FROM visits v
            JOIN consultations c ON c.visit_id = v.id
            WHERE v.patient_id = ? AND v.id != ?
            ORDER BY v.visit_date DESC LIMIT 5", "ii", [$active_visit['p_id'], $selected_visit_id]);
    }
}

require_once __DIR__ . '/header.php';
?>

<div class="page-header">
    <div class="page-title">
        <h1>👨‍⚕️ Doctor Consultation Station</h1>
        <p>Examine patient vitals, enter clinical findings, prescribe medications, and define treatment plans.</p>
    </div>
    <div>
        <a href="index.php" class="btn btn-secondary">📋 Queue Board</a>
    </div>
</div>

<?php if (!empty($message)): ?>
    <div class="alert alert-success">✅ <?php echo $message; ?></div>
<?php endif; ?>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger">⚠️ <?php echo $error; ?></div>
<?php endif; ?>

<div style="display: grid; grid-template-columns: 300px 1fr; gap: 1.5rem;">

    <!-- Left Column: Doctor Queue -->
    <div>
        <div class="card" style="padding: 1rem;">
            <div class="card-title" style="font-size: 1rem;">
                <span>👨‍⚕️ Doctor Queue (<?php echo count($doctor_queue); ?>)</span>
            </div>

            <?php if (empty($doctor_queue)): ?>
                <div class="empty-state" style="padding: 2rem 1rem;">
                    <div class="empty-state-icon">☕</div>
                    <p style="font-size: 0.85rem;">No patients waiting in Doctor Queue.</p>
                </div>
            <?php else: ?>
                <div style="display: flex; flex-direction: column; gap: 0.65rem;">
                    <?php foreach ($doctor_queue as $d): ?>
                        <a href="consultation.php?visit_id=<?php echo $d['visit_id']; ?>" 
                           style="text-decoration: none; color: inherit;"
                           class="patient-card <?php echo $d['visit_id'] == $selected_visit_id ? 'active-card' : ''; ?>">
                            <div style="display: flex; align-items: center; justify-content: space-between;">
                                <span class="token-badge"><?php echo $d['token_no']; ?></span>
                                <span class="badge badge-<?php echo strtolower($d['priority']); ?>"><?php echo $d['priority']; ?></span>
                            </div>
                            <div style="font-weight:700; font-size:0.95rem; margin-top:0.3rem;">
                                <?php echo htmlspecialchars($d['full_name']); ?>
                            </div>
                            <div style="font-size:0.8rem; color:#64748b;">
                                Code: <?php echo $d['patient_code']; ?> &bull; <?php echo $d['gender']; ?>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Right Column: Patient Details & Doctor Consultation Form -->
    <div>
        <?php if ($active_visit): ?>
            <?php $age = date_diff(date_create($active_visit['dob']), date_create('today'))->y; ?>

            <!-- Patient Header Banner -->
            <div class="card" style="margin-bottom: 1.25rem;">
                <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
                    <div>
                        <span class="token-badge" style="font-size: 1.2rem; vertical-align: middle;"><?php echo $active_visit['token_no']; ?></span>
                        <span style="font-size: 1.4rem; font-weight: 800; margin-left: 0.5rem; vertical-align: middle;"><?php echo htmlspecialchars($active_visit['full_name']); ?></span>
                        <span class="badge badge-<?php echo strtolower($active_visit['priority']); ?>" style="margin-left: 0.5rem; vertical-align: middle;"><?php echo $active_visit['priority']; ?> Priority</span>
                    </div>
                    <div style="font-size: 0.9rem; color: #475569;">
                        Code: <strong><?php echo $active_visit['patient_code']; ?></strong> &bull; 
                        Age: <strong><?php echo $age; ?> yrs</strong> (<?php echo $active_visit['gender']; ?>) &bull; 
                        Blood Group: <span style="background:#e0f2fe; color:#0369a1; padding:0.15rem 0.4rem; border-radius:4px; font-weight:bold;"><?php echo $active_visit['blood_group']; ?></span>
                    </div>
                </div>

                <?php if (!empty($active_visit['allergies']) && strtolower($active_visit['allergies']) !== 'none'): ?>
                    <div class="alert alert-danger" style="margin-top: 1rem; margin-bottom: 0;">
                        <strong>🚨 ALLERGY ALERT:</strong> Patient is allergic to: <u><?php echo htmlspecialchars($active_visit['allergies']); ?></u>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Vitals Summary Card -->
            <div class="card" style="margin-bottom: 1.25rem; background: #fafafa;">
                <div style="font-size: 0.85rem; font-weight: 700; text-transform: uppercase; color: #475569; letter-spacing: 0.04em; margin-bottom: 0.5rem;">
                    🩺 Triage Vitals Summary
                </div>

                <?php if ($vitals): ?>
                    <div class="vitals-box-grid">
                        <div class="vital-item <?php echo ($vitals['systolic'] > 130 || $vitals['diastolic'] > 85) ? 'warning' : ''; ?>">
                            <div class="vital-name">Blood Pressure</div>
                            <div class="vital-val"><?php echo $vitals['systolic']; ?>/<?php echo $vitals['diastolic']; ?> <span style="font-size:0.75rem;">mmHg</span></div>
                        </div>
                        <div class="vital-item <?php echo ($vitals['temperature'] > 37.5) ? 'danger' : ''; ?>">
                            <div class="vital-name">Temperature</div>
                            <div class="vital-val"><?php echo $vitals['temperature']; ?> °C</div>
                        </div>
                        <div class="vital-item <?php echo ($vitals['pulse'] > 100 || $vitals['pulse'] < 60) ? 'warning' : ''; ?>">
                            <div class="vital-name">Pulse Rate</div>
                            <div class="vital-val"><?php echo $vitals['pulse']; ?> <span style="font-size:0.75rem;">bpm</span></div>
                        </div>
                        <div class="vital-item <?php echo ($vitals['spo2'] < 95) ? 'danger' : ''; ?>">
                            <div class="vital-name">SpO2</div>
                            <div class="vital-val"><?php echo $vitals['spo2']; ?>%</div>
                        </div>
                        <div class="vital-item">
                            <div class="vital-name">BMI</div>
                            <div class="vital-val"><?php echo $vitals['bmi']; ?></div>
                        </div>
                        <div class="vital-item <?php echo ($vitals['pain_scale'] >= 5) ? 'warning' : ''; ?>">
                            <div class="vital-name">Pain Scale</div>
                            <div class="vital-val"><?php echo $vitals['pain_scale']; ?> / 10</div>
                        </div>
                    </div>
                    <?php if (!empty($vitals['triage_notes'])): ?>
                        <div style="font-size:0.85rem; color:#475569; background:#ffffff; padding:0.5rem 0.75rem; border:1px solid #e2e8f0; border-radius:6px; margin-top:0.5rem;">
                            <strong>Nurse Notes:</strong> <?php echo htmlspecialchars($vitals['triage_notes']); ?>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <p style="font-size:0.85rem; color:#94a3b8; font-style:italic;">No vitals recorded for this visit yet.</p>
                <?php endif; ?>
            </div>

            <!-- Doctor Consultation Form -->
            <div class="card">
                <div class="card-title">
                    <span>📝 Consultation &amp; Prescription Record</span>
                </div>

                <form method="POST" action="consultation.php?visit_id=<?php echo $active_visit['id']; ?>">
                    <input type="hidden" name="action" value="save_consultation">
                    <input type="hidden" name="visit_id" value="<?php echo $active_visit['id']; ?>">

                    <div class="form-grid">
                        <div class="form-group" style="grid-column: span 2;">
                            <label>Attending Doctor (*):</label>
                            <input type="text" name="doctor_name" value="<?php echo htmlspecialchars($consultation['doctor_name'] ?? 'Dr. Sarah Jenkins, MD'); ?>" required>
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom: 1.25rem;">
                        <label>Diagnosis / Clinical Impression (*):</label>
                        <input type="text" name="diagnosis" placeholder="e.g. Acute Pharyngitis (ICD-10 J02.9) or Hypertension Stage 1" value="<?php echo htmlspecialchars($consultation['diagnosis'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group" style="margin-bottom: 1.25rem;">
                        <label>Clinical Exam &amp; Subjective Notes (*):</label>
                        <textarea name="clinical_notes" rows="3" placeholder="Record physical examination findings, symptom onset, history of present illness..." required><?php echo htmlspecialchars($consultation['clinical_notes'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-group" style="margin-bottom: 1.5rem;">
                        <label>Treatment Plan &amp; Advice:</label>
                        <textarea name="treatment_plan" rows="2" placeholder="Dietary instructions, rest, recommended diagnostic tests or follow-up timeframe..."><?php echo htmlspecialchars($consultation['treatment_plan'] ?? ''); ?></textarea>
                    </div>

                    <hr style="border:0; border-top:1px solid #e2e8f0; margin:1.5rem 0;">

                    <!-- Dynamic Prescriptions Section -->
                    <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:1rem;">
                        <h3 style="font-size:1.05rem; font-weight:700; color:#0f172a;">💊 Medication Prescriptions</h3>
                    </div>

                    <table class="table" style="margin-bottom: 1rem;" id="rxTable">
                        <thead>
                            <tr>
                                <th>Medication / Drug Name</th>
                                <th>Dosage</th>
                                <th>Frequency</th>
                                <th>Duration</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $rx_rows = !empty($prescriptions) ? $prescriptions : [
                                ['medication_name'=>'', 'dosage'=>'', 'frequency'=>'', 'duration'=>''],
                                ['medication_name'=>'', 'dosage'=>'', 'frequency'=>'', 'duration'=>'']
                            ];
                            foreach ($rx_rows as $rx): 
                            ?>
                                <tr>
                                    <td>
                                        <input type="text" name="med_name[]" placeholder="e.g. Amoxicillin 500mg" value="<?php echo htmlspecialchars($rx['medication_name']); ?>">
                                    </td>
                                    <td>
                                        <input type="text" name="dosage[]" placeholder="e.g. 1 capsule" value="<?php echo htmlspecialchars($rx['dosage']); ?>">
                                    </td>
                                    <td>
                                        <input type="text" name="frequency[]" placeholder="e.g. 3 times daily" value="<?php echo htmlspecialchars($rx['frequency']); ?>">
                                    </td>
                                    <td>
                                        <input type="text" name="duration[]" placeholder="e.g. 7 Days" value="<?php echo htmlspecialchars($rx['duration']); ?>">
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <div style="display:flex; justify-content:space-between; align-items:center; margin-top:1.5rem; flex-wrap:wrap; gap:1rem;">
                        <div style="display:flex; align-items:center; gap:0.5rem;">
                            <label style="margin:0;">Next Flow Stage:</label>
                            <select name="next_stage" style="width:auto;">
                                <option value="Pharmacy">Transfer to Pharmacy &amp; Billing (Standard)</option>
                                <option value="Completed">Complete Visit Now (No Medications)</option>
                            </select>
                        </div>

                        <button type="submit" class="btn btn-primary" style="padding: 0.65rem 1.75rem;">
                            💾 Complete Consultation &amp; Save
                        </button>
                    </div>
                </form>
            </div>

            <!-- Past Visit History for this Patient -->
            <?php if (!empty($past_history)): ?>
                <div class="card" style="margin-top: 1.5rem;">
                    <div class="card-title">
                        <span>📜 Past Medical Visits for <?php echo htmlspecialchars($active_visit['full_name']); ?></span>
                    </div>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Chief Complaint</th>
                                    <th>Diagnosis</th>
                                    <th>Doctor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($past_history as $ph): ?>
                                    <tr>
                                        <td><strong><?php echo date('M d, Y', strtotime($ph['visit_date'])); ?></strong></td>
                                        <td><?php echo htmlspecialchars($ph['chief_complaint']); ?></td>
                                        <td><span class="badge badge-triage"><?php echo htmlspecialchars($ph['diagnosis']); ?></span></td>
                                        <td><?php echo htmlspecialchars($ph['doctor_name']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <div class="card">
                <div class="empty-state">
                    <div class="empty-state-icon">👨‍⚕️</div>
                    <h3>No Patient Selected</h3>
                    <p>Select a patient from the left doctor queue to begin consultation.</p>
                </div>
            </div>
        <?php endif; ?>
    </div>

</div>

<?php require_once __DIR__ . '/footer.php'; ?>
