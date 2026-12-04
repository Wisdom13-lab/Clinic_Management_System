<?php
// patient_detail.php - Full Electronic Health Record (EHR) & Visit History
require_once __DIR__ . '/db.php';

$patient_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($patient_id <= 0) {
    header("Location: patients.php");
    exit;
}

// Fetch Patient Info
$patient = db_fetch_one("SELECT * FROM patients WHERE id = ?", "i", [$patient_id]);
if (!$patient) {
    die("Patient record not found.");
}

$age = date_diff(date_create($patient['dob']), date_create('today'))->y;

// Fetch All Visits for this Patient
$sql_visits = "SELECT v.*, 
    vt.systolic, vt.diastolic, vt.pulse, vt.temperature, vt.spo2, vt.weight, vt.height, vt.bmi, vt.pain_scale, vt.triage_notes,
    c.doctor_name, c.diagnosis, c.clinical_notes, c.treatment_plan,
    b.total_amount, b.payment_method, b.payment_status
    FROM visits v
    LEFT JOIN vitals vt ON vt.visit_id = v.id
    LEFT JOIN consultations c ON c.visit_id = v.id
    LEFT JOIN billing b ON b.visit_id = v.id
    WHERE v.patient_id = ?
    ORDER BY v.visit_date DESC, v.id DESC";

$visits = db_fetch_all($sql_visits, "i", [$patient_id]);

require_once __DIR__ . '/header.php';
?>

<div class="page-header">
    <div class="page-title">
        <h1>📂 Electronic Medical Record (EMR)</h1>
        <p>Comprehensive health file and medical history for <strong><?php echo htmlspecialchars($patient['full_name']); ?></strong></p>
    </div>
    <div style="display:flex; gap:0.75rem;">
        <a href="patients.php" class="btn btn-secondary">👥 Patient Directory</a>
        <a href="checkin.php?search_patient=<?php echo urlencode($patient['patient_code']); ?>" class="btn btn-primary">➕ New Visit Check-In</a>
    </div>
</div>

<!-- Patient Summary Banner Card -->
<div class="card" style="background: linear-gradient(135deg, #0f172a, #1e293b); color: #ffffff;">
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem;">
        <div>
            <div style="display:flex; align-items:center; gap:0.75rem;">
                <span style="font-size:1.6rem; font-weight:800;"><?php echo htmlspecialchars($patient['full_name']); ?></span>
                <span class="token-badge" style="background:#0284c7; color:#fff;"><?php echo $patient['patient_code']; ?></span>
            </div>
            <div style="color: #94a3b8; font-size: 0.9rem; margin-top: 0.4rem;">
                Date of Birth: <strong><?php echo date('M d, Y', strtotime($patient['dob'])); ?></strong> (<?php echo $age; ?> years old) &bull; 
                Gender: <strong><?php echo $patient['gender']; ?></strong> &bull; 
                Phone: <strong><?php echo htmlspecialchars($patient['phone']); ?></strong>
            </div>
        </div>

        <div style="text-align: right; display:flex; gap:0.75rem;">
            <div style="background:rgba(255,255,255,0.1); padding:0.5rem 1rem; border-radius:8px; text-align:center;">
                <div style="font-size:0.7rem; text-transform:uppercase; color:#94a3b8;">Blood Group</div>
                <div style="font-size:1.2rem; font-weight:800; color:#38bdf8;"><?php echo $patient['blood_group']; ?></div>
            </div>
            <div style="background:rgba(255,255,255,0.1); padding:0.5rem 1rem; border-radius:8px; text-align:center;">
                <div style="font-size:0.7rem; text-transform:uppercase; color:#94a3b8;">Total Visits</div>
                <div style="font-size:1.2rem; font-weight:800; color:#4ade80;"><?php echo count($visits); ?></div>
            </div>
        </div>
    </div>

    <?php if (!empty($patient['allergies']) && strtolower($patient['allergies']) !== 'none'): ?>
        <div style="background: rgba(239, 68, 68, 0.2); border: 1px solid #f87171; color: #fca5a5; padding: 0.6rem 0.85rem; border-radius: 6px; margin-top: 1rem; font-size: 0.9rem;">
            <strong>🚨 MEDICAL ALLERGY WARNING:</strong> <?php echo htmlspecialchars($patient['allergies']); ?>
        </div>
    <?php endif; ?>
</div>

<!-- Visit Timeline Section -->
<h2 style="font-size: 1.3rem; font-weight: 700; margin-bottom: 1rem; color: #0f172a; display: flex; align-items: center; gap: 0.5rem;">
    📜 Medical Visit History Timeline (<?php echo count($visits); ?>)
</h2>

<?php if (empty($visits)): ?>
    <div class="card">
        <div class="empty-state">
            <div class="empty-state-icon">📋</div>
            <h3>No Past Medical Visits</h3>
            <p>This patient has no recorded clinic visits yet.</p>
        </div>
    </div>
<?php else: ?>
    <?php foreach ($visits as $v): ?>
        <?php 
            // Fetch prescriptions for this visit
            $rx_items = db_fetch_all("SELECT * FROM prescriptions WHERE visit_id = ?", "i", [$v['id']]);
        ?>
        <div class="card" style="border-left: 4px solid <?php echo $v['status'] === 'Completed' ? '#16a34a' : '#0284c7'; ?>;">
            <div class="card-title">
                <div>
                    <span style="font-size:1.1rem; font-weight:800; font-family:monospace; color:#0f172a;"><?php echo $v['token_no']; ?></span>
                    <span style="margin-left:0.5rem; font-size:1rem; font-weight:600; color:#475569;">
                        Visit Date: <?php echo date('F d, Y', strtotime($v['visit_date'])); ?>
                    </span>
                    <span class="badge badge-<?php echo strtolower($v['status']); ?>" style="margin-left:0.5rem;"><?php echo $v['status']; ?></span>
                </div>
                <div>
                    <span class="badge badge-<?php echo strtolower($v['priority']); ?>"><?php echo $v['priority']; ?></span>
                    <span class="badge badge-triage"><?php echo htmlspecialchars($v['visit_type']); ?></span>
                </div>
            </div>

            <!-- Chief Complaint -->
            <div class="chief-complaint" style="margin-bottom:1rem;">
                <strong>Chief Complaint:</strong> <?php echo htmlspecialchars($v['chief_complaint']); ?>
            </div>

            <div style="display:grid; grid-template-columns: 1fr 1fr; gap:1.25rem; margin-bottom:1rem;">
                <!-- Recorded Vitals -->
                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:0.85rem;">
                    <div style="font-size:0.8rem; font-weight:700; color:#475569; text-transform:uppercase; margin-bottom:0.4rem;">🩺 Recorded Vitals</div>
                    <?php if ($v['systolic']): ?>
                        <div style="font-size:0.85rem; display:grid; grid-template-columns:1fr 1fr; gap:0.4rem;">
                            <div>BP: <strong><?php echo $v['systolic']; ?>/<?php echo $v['diastolic']; ?> mmHg</strong></div>
                            <div>Temp: <strong><?php echo $v['temperature']; ?> °C</strong></div>
                            <div>Pulse: <strong><?php echo $v['pulse']; ?> bpm</strong></div>
                            <div>SpO2: <strong><?php echo $v['spo2']; ?>%</strong></div>
                            <div>BMI: <strong><?php echo $v['bmi']; ?> kg/m²</strong></div>
                            <div>Pain Scale: <strong><?php echo $v['pain_scale']; ?>/10</strong></div>
                        </div>
                    <?php else: ?>
                        <div style="font-size:0.85rem; color:#94a3b8; font-style:italic;">No vitals recorded for this visit.</div>
                    <?php endif; ?>
                </div>

                <!-- Doctor Diagnosis -->
                <div style="background:#f0f9ff; border:1px solid #bae6fd; border-radius:8px; padding:0.85rem;">
                    <div style="font-size:0.8rem; font-weight:700; color:#0369a1; text-transform:uppercase; margin-bottom:0.4rem;">👨‍⚕️ Clinical Diagnosis</div>
                    <?php if ($v['diagnosis']): ?>
                        <div style="font-size:1rem; font-weight:800; color:#0c4a6e; margin-bottom:0.25rem;"><?php echo htmlspecialchars($v['diagnosis']); ?></div>
                        <div style="font-size:0.85rem; color:#334155; margin-bottom:0.25rem;"><?php echo htmlspecialchars($v['clinical_notes']); ?></div>
                        <div style="font-size:0.75rem; color:#64748b;">Attending Doctor: <?php echo htmlspecialchars($v['doctor_name']); ?></div>
                    <?php else: ?>
                        <div style="font-size:0.85rem; color:#94a3b8; font-style:italic;">Pending doctor consultation.</div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Prescriptions List -->
            <?php if (!empty($rx_items)): ?>
                <div style="margin-bottom:1rem;">
                    <div style="font-size:0.85rem; font-weight:700; color:#334155; margin-bottom:0.35rem;">💊 Prescribed Medications:</div>
                    <ul style="list-style:none; padding:0; display:flex; flex-wrap:wrap; gap:0.5rem;">
                        <?php foreach ($rx_items as $rx): ?>
                            <li style="background:#ffffff; border:1px solid #cbd5e1; border-radius:6px; padding:0.3rem 0.6rem; font-size:0.85rem;">
                                💊 <strong><?php echo htmlspecialchars($rx['medication_name']); ?></strong> (<?php echo htmlspecialchars($rx['dosage']); ?> - <?php echo htmlspecialchars($rx['frequency']); ?> for <?php echo htmlspecialchars($rx['duration']); ?>)
                                <?php if ($rx['dispensed']): ?>
                                    <span style="color:#16a34a; font-weight:bold; margin-left:0.25rem;">[Dispensed]</span>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <!-- Billing Footer -->
            <?php if ($v['total_amount'] > 0): ?>
                <div style="display:flex; justify-content:space-between; align-items:center; border-top:1px solid #e2e8f0; pt-2; padding-top:0.6rem; font-size:0.85rem; color:#64748b;">
                    <div>Payment Method: <strong><?php echo $v['payment_method']; ?></strong></div>
                    <div>Total Billed &amp; Paid: <strong style="color:#16a34a; font-size:1rem;">$<?php echo number_format($v['total_amount'], 2); ?></strong></div>
                </div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/footer.php'; ?>
