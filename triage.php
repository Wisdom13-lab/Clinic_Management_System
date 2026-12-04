<?php
// triage.php - Nurse Triage Station: Record Vitals & Vitals Assessment
require_once __DIR__ . '/db.php';

$message = '';
$error = '';

// Handle POST vitals submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_vitals') {
    $visit_id = intval($_POST['visit_id']);
    $systolic = intval($_POST['systolic']);
    $diastolic = intval($_POST['diastolic']);
    $pulse = intval($_POST['pulse']);
    $temperature = floatval($_POST['temperature']);
    $spo2 = intval($_POST['spo2']);
    $weight = floatval($_POST['weight']);
    $height = floatval($_POST['height']);
    $pain_scale = intval($_POST['pain_scale']);
    $triage_notes = sanitize_input($_POST['triage_notes']);

    if ($visit_id <= 0 || $systolic <= 0 || $diastolic <= 0 || $temperature <= 0 || $height <= 0 || $weight <= 0) {
        $error = "Please fill in all required vitals metrics with valid numeric values.";
    } else {
        // Calculate BMI: weight (kg) / (height (m))^2
        $height_m = $height / 100.0;
        $bmi = round($weight / ($height_m * $height_m), 1);

        $now = date('Y-m-d H:i:s');

        // Upsert vitals
        $existing_vitals = db_fetch_one("SELECT id FROM vitals WHERE visit_id = ?", "i", [$visit_id]);
        if ($existing_vitals) {
            db_query("UPDATE vitals SET systolic=?, diastolic=?, pulse=?, temperature=?, spo2=?, weight=?, height=?, bmi=?, pain_scale=?, triage_notes=?, recorded_at=? WHERE visit_id=?",
                "iiidddddissi", [$systolic, $diastolic, $pulse, $temperature, $spo2, $weight, $height, $bmi, $pain_scale, $triage_notes, $now, $visit_id]);
        } else {
            db_query("INSERT INTO vitals (visit_id, systolic, diastolic, pulse, temperature, spo2, weight, height, bmi, pain_scale, triage_notes, recorded_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                "iiiiiddddiss", [$visit_id, $systolic, $diastolic, $pulse, $temperature, $spo2, $weight, $height, $bmi, $pain_scale, $triage_notes, $now]);
        }

        // Advance visit status to 'Doctor' (or retain if already past doctor)
        $current_visit = db_fetch_one("SELECT status FROM visits WHERE id = ?", "i", [$visit_id]);
        if ($current_visit && in_array($current_visit['status'], ['Reception', 'Triage'])) {
            db_query("UPDATE visits SET status = 'Doctor', triage_time = ? WHERE id = ?", "si", [$now, $visit_id]);
        }

        $message = "Vitals recorded successfully! Patient queue status moved to 'Doctor Station'.";
    }
}

// Get requested visit_id
$selected_visit_id = isset($_GET['visit_id']) ? intval($_GET['visit_id']) : 0;

// Fetch active patients eligible for triage
$today = date('Y-m-d');
$triage_queue = db_fetch_all("SELECT v.id as visit_id, v.token_no, v.chief_complaint, v.priority, v.status, p.full_name, p.patient_code, p.gender, p.dob, p.allergies 
    FROM visits v 
    JOIN patients p ON v.patient_id = p.id 
    WHERE v.visit_date = ? AND v.status IN ('Reception', 'Triage')
    ORDER BY CASE v.priority WHEN 'Emergency' THEN 1 WHEN 'Urgent' THEN 2 ELSE 3 END, v.checkin_time ASC", "s", [$today]);

// If no visit selected yet, pick the first in queue
if ($selected_visit_id === 0 && !empty($triage_queue)) {
    $selected_visit_id = $triage_queue[0]['visit_id'];
}

// Fetch active visit details if selected
$active_visit = null;
$existing_vitals = null;
if ($selected_visit_id > 0) {
    $active_visit = db_fetch_one("SELECT v.*, p.patient_code, p.full_name, p.dob, p.gender, p.phone, p.blood_group, p.allergies
        FROM visits v 
        JOIN patients p ON v.patient_id = p.id 
        WHERE v.id = ?", "i", [$selected_visit_id]);

    if ($active_visit) {
        $existing_vitals = db_fetch_one("SELECT * FROM vitals WHERE visit_id = ?", "i", [$selected_visit_id]);
    }
}

require_once __DIR__ . '/header.php';
?>

<div class="page-header">
    <div class="page-title">
        <h1>🩺 Nurse Triage Station</h1>
        <p>Assess patient vital signs, calculate BMI, evaluate pain scale, and transfer patient to Doctor queue.</p>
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

<div style="display: grid; grid-template-columns: 320px 1fr; gap: 1.5rem;">

    <!-- Left Column: Triage Patient Selector Queue -->
    <div>
        <div class="card" style="padding: 1rem;">
            <div class="card-title" style="font-size: 1rem;">
                <span>🩺 Waiting Triage List (<?php echo count($triage_queue); ?>)</span>
            </div>

            <?php if (empty($triage_queue)): ?>
                <div class="empty-state" style="padding: 2rem 1rem;">
                    <div class="empty-state-icon">✅</div>
                    <p style="font-size:0.85rem;">All checked-in patients have completed triage!</p>
                </div>
            <?php else: ?>
                <div style="display: flex; flex-direction: column; gap: 0.65rem;">
                    <?php foreach ($triage_queue as $t): ?>
                        <a href="triage.php?visit_id=<?php echo $t['visit_id']; ?>" 
                           style="text-decoration: none; color: inherit;"
                           class="patient-card <?php echo $t['visit_id'] == $selected_visit_id ? 'active-card' : ''; ?>">
                            <div style="display: flex; align-items: center; justify-content: space-between;">
                                <span class="token-badge"><?php echo $t['token_no']; ?></span>
                                <span class="badge badge-<?php echo strtolower($t['priority']); ?>"><?php echo $t['priority']; ?></span>
                            </div>
                            <div style="font-weight:700; font-size:0.95rem; margin-top:0.3rem;">
                                <?php echo htmlspecialchars($t['full_name']); ?>
                            </div>
                            <div style="font-size:0.8rem; color:#64748b;">
                                Code: <?php echo $t['patient_code']; ?> &bull; <?php echo $t['gender']; ?>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Right Column: Vitals Form & Assessment -->
    <div>
        <?php if ($active_visit): ?>
            <?php $age = date_diff(date_create($active_visit['dob']), date_create('today'))->y; ?>

            <div class="card">
                <div class="card-title">
                    <div>
                        <span class="token-badge" style="font-size:1.1rem; vertical-align:middle;"><?php echo $active_visit['token_no']; ?></span>
                        <span style="margin-left:0.5rem; font-size:1.2rem; vertical-align:middle;"><?php echo htmlspecialchars($active_visit['full_name']); ?></span>
                        <span class="badge badge-<?php echo strtolower($active_visit['priority']); ?>" style="margin-left:0.5rem; vertical-align:middle;"><?php echo $active_visit['priority']; ?></span>
                    </div>
                    <div style="font-size:0.85rem; color:#64748b; font-weight:normal;">
                        <?php echo $active_visit['gender']; ?>, <?php echo $age; ?> yrs &bull; Blood Group: <strong><?php echo $active_visit['blood_group']; ?></strong>
                    </div>
                </div>

                <!-- Patient Chief Complaint Banner -->
                <div class="chief-complaint" style="font-size: 0.95rem; margin-bottom: 1.25rem;">
                    <strong>Chief Complaint:</strong> <?php echo htmlspecialchars($active_visit['chief_complaint']); ?>
                    <?php if (!empty($active_visit['allergies']) && strtolower($active_visit['allergies']) !== 'none'): ?>
                        <div style="color:#991b1b; font-weight:700; margin-top:0.3rem;">
                            ⚠️ Known Allergies: <?php echo htmlspecialchars($active_visit['allergies']); ?>
                        </div>
                    <?php endif; ?>
                </div>

                <form method="POST" action="triage.php?visit_id=<?php echo $active_visit['id']; ?>">
                    <input type="hidden" name="action" value="save_vitals">
                    <input type="hidden" name="visit_id" value="<?php echo $active_visit['id']; ?>">

                    <div style="font-weight: 700; color: #334155; margin-bottom: 0.75rem; text-transform: uppercase; font-size: 0.8rem; letter-spacing: 0.04em;">
                        📊 Vital Signs Entry
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label>Systolic BP (mmHg) (*):</label>
                            <input type="number" name="systolic" placeholder="e.g. 120" value="<?php echo $existing_vitals['systolic'] ?? '120'; ?>" min="50" max="250" required>
                        </div>
                        <div class="form-group">
                            <label>Diastolic BP (mmHg) (*):</label>
                            <input type="number" name="diastolic" placeholder="e.g. 80" value="<?php echo $existing_vitals['diastolic'] ?? '80'; ?>" min="30" max="150" required>
                        </div>
                        <div class="form-group">
                            <label>Pulse / Heart Rate (bpm) (*):</label>
                            <input type="number" name="pulse" placeholder="e.g. 72" value="<?php echo $existing_vitals['pulse'] ?? '75'; ?>" min="30" max="220" required>
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label>Temperature (°C) (*):</label>
                            <input type="number" step="0.1" name="temperature" placeholder="e.g. 36.6" value="<?php echo $existing_vitals['temperature'] ?? '36.8'; ?>" min="30" max="45" required>
                        </div>
                        <div class="form-group">
                            <label>Oxygen Saturation SpO2 (%) (*):</label>
                            <input type="number" name="spo2" placeholder="e.g. 98" value="<?php echo $existing_vitals['spo2'] ?? '98'; ?>" min="50" max="100" required>
                        </div>
                        <div class="form-group">
                            <label>Pain Scale (0 - 10):</label>
                            <select name="pain_scale">
                                <?php for($i=0; $i<=10; $i++): ?>
                                    <option value="<?php echo $i; ?>" <?php echo ($existing_vitals['pain_scale'] ?? 0) == $i ? 'selected' : ''; ?>>
                                        <?php echo $i; ?> - <?php echo $i==0 ? 'No Pain' : ($i<=3 ? 'Mild Pain' : ($i<=6 ? 'Moderate Pain' : 'Severe Pain')); ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label>Height (cm) (*):</label>
                            <input type="number" step="0.1" name="height" placeholder="e.g. 170" value="<?php echo $existing_vitals['height'] ?? '170'; ?>" min="40" max="250" required>
                        </div>
                        <div class="form-group">
                            <label>Weight (kg) (*):</label>
                            <input type="number" step="0.1" name="weight" placeholder="e.g. 70" value="<?php echo $existing_vitals['weight'] ?? '70'; ?>" min="2" max="300" required>
                        </div>
                        <div class="form-group">
                            <label>Calculated BMI:</label>
                            <input type="text" value="<?php echo isset($existing_vitals['bmi']) ? $existing_vitals['bmi'] . ' kg/m²' : 'Auto-calculated on save'; ?>" disabled style="background:#f1f5f9; font-weight:bold;">
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom: 1.25rem;">
                        <label>Triage Observations &amp; Nursing Notes:</label>
                        <textarea name="triage_notes" rows="3" placeholder="Note any visible distress, consciousness level, mobility status, or nursing comments..."><?php echo htmlspecialchars($existing_vitals['triage_notes'] ?? ''); ?></textarea>
                    </div>

                    <div style="display:flex; justify-content:flex-end; gap:1rem;">
                        <button type="submit" class="btn btn-primary" style="padding: 0.65rem 1.5rem;">
                            🩺 Save Vitals &amp; Send to Doctor Station
                        </button>
                    </div>
                </form>
            </div>

        <?php else: ?>
            <div class="card">
                <div class="empty-state">
                    <div class="empty-state-icon">📋</div>
                    <h3>No Patient Selected</h3>
                    <p>Select a patient from the left triage list to record vitals.</p>
                </div>
            </div>
        <?php endif; ?>
    </div>

</div>

<?php require_once __DIR__ . '/footer.php'; ?>
