<?php
// checkin.php - Patient Registration & Reception Check-in
require_once __DIR__ . '/db.php';

$message = '';
$error = '';
$generated_ticket = null;

// Search existing patient via query
$search_term = isset($_GET['search_patient']) ? sanitize_input($_GET['search_patient']) : '';
$found_patients = [];

if (!empty($search_term)) {
    $st = db_escape($search_term);
    $found_patients = db_fetch_all("SELECT * FROM patients WHERE full_name LIKE '%$st%' OR patient_code LIKE '%$st%' OR phone LIKE '%$st%' ORDER BY full_name ASC LIMIT 10");
} else {
    $found_patients = db_fetch_all("SELECT * FROM patients ORDER BY id DESC LIMIT 5");
}

// Handle POST check-in form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $today = date('Y-m-d');
    $now = date('Y-m-d H:i:s');
    
    // Auto-generate Token No (e.g., Q-101)
    $last_token_row = db_fetch_one("SELECT token_no FROM visits WHERE visit_date = ? ORDER BY id DESC LIMIT 1", "s", [$today]);
    $next_num = 101;
    if ($last_token_row && preg_match('/Q-(\d+)/', $last_token_row['token_no'], $matches)) {
        $next_num = intval($matches[1]) + 1;
    }
    $token_no = "Q-" . $next_num;

    $visit_type = sanitize_input($_POST['visit_type'] ?? 'General Consultation');
    $priority = sanitize_input($_POST['priority'] ?? 'Routine');
    $chief_complaint = sanitize_input($_POST['chief_complaint'] ?? '');

    if (empty($chief_complaint)) {
        $error = "Please enter the patient's chief complaint or reason for visit.";
    } else {
        $patient_id = 0;

        if ($action === 'existing_patient_checkin') {
            $patient_id = intval($_POST['patient_id']);
            if ($patient_id <= 0) {
                $error = "Please select a valid existing patient.";
            }
        } elseif ($action === 'new_patient_checkin') {
            $full_name = sanitize_input($_POST['full_name'] ?? '');
            $dob = sanitize_input($_POST['dob'] ?? '');
            $gender = sanitize_input($_POST['gender'] ?? 'Male');
            $phone = sanitize_input($_POST['phone'] ?? '');
            $blood_group = sanitize_input($_POST['blood_group'] ?? 'Unknown');
            $allergies = sanitize_input($_POST['allergies'] ?? '');

            if (empty($full_name) || empty($dob) || empty($phone)) {
                $error = "Full Name, Date of Birth, and Phone number are required to register a new patient.";
            } else {
                // Generate Patient Code e.g., P-1006
                $last_p = db_fetch_one("SELECT patient_code FROM patients ORDER BY id DESC LIMIT 1");
                $p_num = 1001;
                if ($last_p && preg_match('/P-(\d+)/', $last_p['patient_code'], $p_m)) {
                    $p_num = intval($p_m[1]) + 1;
                }
                $patient_code = "P-" . $p_num;

                $res = db_query("INSERT INTO patients (patient_code, full_name, dob, gender, phone, blood_group, allergies) VALUES (?, ?, ?, ?, ?, ?, ?)",
                    "sssssss", [$patient_code, $full_name, $dob, $gender, $phone, $blood_group, $allergies]);
                
                if (is_array($res) && isset($res['insert_id'])) {
                    $patient_id = $res['insert_id'];
                } else {
                    $error = "Failed to register new patient. Please check input values.";
                }
            }
        }

        if ($patient_id > 0 && empty($error)) {
            // Check if patient already has an active visit today
            $active_check = db_fetch_one("SELECT id, token_no FROM visits WHERE patient_id = ? AND visit_date = ? AND status != 'Completed' AND status != 'Cancelled'", "is", [$patient_id, $today]);
            
            if ($active_check) {
                $error = "Patient already has an active check-in ticket (" . $active_check['token_no'] . ") in the queue for today.";
            } else {
                // Insert new visit
                $v_res = db_query("INSERT INTO visits (patient_id, token_no, visit_date, visit_type, chief_complaint, priority, status, checkin_time) VALUES (?, ?, ?, ?, ?, ?, 'Reception', ?)",
                    "issssss", [$patient_id, $token_no, $today, $visit_type, $chief_complaint, $priority, $now]);
                
                if (is_array($v_res) && isset($v_res['insert_id'])) {
                    $visit_id = $v_res['insert_id'];
                    $patient_info = db_fetch_one("SELECT * FROM patients WHERE id = ?", "i", [$patient_id]);
                    $generated_ticket = [
                        'token_no' => $token_no,
                        'patient_code' => $patient_info['patient_code'],
                        'full_name' => $patient_info['full_name'],
                        'gender' => $patient_info['gender'],
                        'phone' => $patient_info['phone'],
                        'visit_type' => $visit_type,
                        'priority' => $priority,
                        'checkin_time' => $now
                    ];
                    $message = "Patient successfully checked in! Token Ticket " . $token_no . " generated.";
                } else {
                    $error = "Failed to generate visit record.";
                }
            }
        }
    }
}

require_once __DIR__ . '/header.php';
?>

<div class="page-header">
    <div class="page-title">
        <h1>➕ Reception &amp; Patient Check-In</h1>
        <p>Register new patients or check in returning patients into the active clinic queue.</p>
    </div>
    <div>
        <a href="index.php" class="btn btn-secondary">📋 Back to Queue Board</a>
    </div>
</div>

<?php if (!empty($message)): ?>
    <div class="alert alert-success">✅ <?php echo $message; ?></div>
<?php endif; ?>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger">⚠️ <?php echo $error; ?></div>
<?php endif; ?>

<?php if ($generated_ticket): ?>
    <!-- Generated Queue Ticket Card -->
    <div class="ticket-card">
        <div style="font-size:0.85rem; font-weight:700; color:#64748b; text-transform:uppercase; letter-spacing:0.05em;">St. Jude Clinic Queue Ticket</div>
        <div class="ticket-token"><?php echo $generated_ticket['token_no']; ?></div>
        <div style="font-size:1.1rem; font-weight:700; color:#0f172a;"><?php echo htmlspecialchars($generated_ticket['full_name']); ?></div>
        <div style="font-size:0.85rem; color:#64748b; margin-top:0.2rem;">
            Code: <?php echo $generated_ticket['patient_code']; ?> &bull; Phone: <?php echo $generated_ticket['phone']; ?>
        </div>
        
        <div style="margin:1rem 0; display:flex; justify-content:center; gap:0.5rem;">
            <span class="badge badge-<?php echo strtolower($generated_ticket['priority']); ?>"><?php echo $generated_ticket['priority']; ?> Priority</span>
            <span class="badge badge-triage"><?php echo htmlspecialchars($generated_ticket['visit_type']); ?></span>
        </div>
        
        <div style="font-size:0.8rem; color:#94a3b8; margin-bottom:1.5rem;">
            Checked in at <?php echo date('H:i, M d Y', strtotime($generated_ticket['checkin_time'])); ?>
        </div>

        <div style="display:flex; gap:0.5rem; justify-content:center;" class="no-print">
            <button onclick="window.print();" class="btn btn-secondary btn-sm">🖨️ Print Ticket</button>
            <a href="index.php" class="btn btn-primary btn-sm">Go to Queue Board</a>
            <a href="checkin.php" class="btn btn-outline btn-sm">Check In Another</a>
        </div>
    </div>
<?php else: ?>

    <div style="display: grid; grid-template-columns: 1fr 1.2fr; gap: 1.5rem;">

        <!-- Left Column: Returning Patient Check-In -->
        <div>
            <div class="card">
                <div class="card-title">
                    <span>🔍 Returning Patient Check-In</span>
                </div>

                <form method="GET" action="checkin.php" style="margin-bottom: 1.25rem;">
                    <div class="form-group">
                        <label>Search Patient Directory:</label>
                        <div style="display:flex; gap:0.5rem;">
                            <input type="text" name="search_patient" placeholder="Name, Patient Code or Phone..." value="<?php echo htmlspecialchars($search_term); ?>">
                            <button type="submit" class="btn btn-secondary">Search</button>
                        </div>
                    </div>
                </form>

                <form method="POST" action="checkin.php">
                    <input type="hidden" name="action" value="existing_patient_checkin">

                    <div class="form-group" style="margin-bottom: 1rem;">
                        <label>Select Patient (*):</label>
                        <select name="patient_id" required>
                            <option value="">-- Choose Existing Patient --</option>
                            <?php foreach ($found_patients as $p): ?>
                                <option value="<?php echo $p['id']; ?>">
                                    <?php echo htmlspecialchars($p['full_name']); ?> (<?php echo $p['patient_code']; ?> - <?php echo $p['phone']; ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group" style="margin-bottom: 1rem;">
                        <label>Visit Type:</label>
                        <select name="visit_type">
                            <option value="General Consultation">General Consultation</option>
                            <option value="Emergency">Emergency</option>
                            <option value="Follow-up">Follow-up</option>
                            <option value="Lab/X-Ray">Lab / Diagnostic Test</option>
                            <option value="Routine Checkup">Routine Checkup</option>
                        </select>
                    </div>

                    <div class="form-group" style="margin-bottom: 1rem;">
                        <label>Priority Level:</label>
                        <select name="priority">
                            <option value="Routine">🟢 Routine (Standard Queue)</option>
                            <option value="Urgent">⚡ Urgent (Elevated Priority)</option>
                            <option value="Emergency">🚨 Emergency (Immediate Triage)</option>
                        </select>
                    </div>

                    <div class="form-group" style="margin-bottom: 1.25rem;">
                        <label>Chief Complaint / Symptoms (*):</label>
                        <textarea name="chief_complaint" rows="3" placeholder="Describe the reason for visit or primary symptoms..." required></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary btn-full">
                        🎟️ Issue Ticket &amp; Check In Patient
                    </button>
                </form>
            </div>
        </div>

        <!-- Right Column: Register New Patient & Check In -->
        <div>
            <div class="card">
                <div class="card-title">
                    <span>👤 Register New Patient &amp; Check-In</span>
                </div>

                <form method="POST" action="checkin.php">
                    <input type="hidden" name="action" value="new_patient_checkin">

                    <div class="form-grid">
                        <div class="form-group">
                            <label>Full Name (*):</label>
                            <input type="text" name="full_name" placeholder="e.g. John Doe" required>
                        </div>
                        <div class="form-group">
                            <label>Date of Birth (*):</label>
                            <input type="date" name="dob" required>
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label>Gender (*):</label>
                            <select name="gender" required>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Phone Number (*):</label>
                            <input type="tel" name="phone" placeholder="+1 555-0100" required>
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label>Blood Group:</label>
                            <select name="blood_group">
                                <option value="Unknown">Unknown</option>
                                <option value="A+">A+</option>
                                <option value="A-">A-</option>
                                <option value="B+">B+</option>
                                <option value="B-">B-</option>
                                <option value="O+">O+</option>
                                <option value="O-">O-</option>
                                <option value="AB+">AB+</option>
                                <option value="AB-">AB-</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Known Allergies (if any):</label>
                            <input type="text" name="allergies" placeholder="e.g. Penicillin, Peanut, Latex">
                        </div>
                    </div>

                    <hr style="border:0; border-top:1px solid #e2e8f0; margin:1rem 0;">

                    <div class="form-grid">
                        <div class="form-group">
                            <label>Visit Type:</label>
                            <select name="visit_type">
                                <option value="General Consultation">General Consultation</option>
                                <option value="Emergency">Emergency</option>
                                <option value="Follow-up">Follow-up</option>
                                <option value="Lab/X-Ray">Lab / Diagnostic Test</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Priority Level:</label>
                            <select name="priority">
                                <option value="Routine">🟢 Routine</option>
                                <option value="Urgent">⚡ Urgent</option>
                                <option value="Emergency">🚨 Emergency</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom: 1.25rem;">
                        <label>Chief Complaint / Symptoms (*):</label>
                        <textarea name="chief_complaint" rows="3" placeholder="Describe the reason for visit..." required></textarea>
                    </div>

                    <button type="submit" class="btn btn-success btn-full">
                        ✨ Register Patient &amp; Issue Queue Token
                    </button>
                </form>
            </div>
        </div>

    </div>

<?php endif; ?>

<?php require_once __DIR__ . '/footer.php'; ?>
