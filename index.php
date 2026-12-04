<?php
// index.php - Live Clinic Flow Kanban Queue Board
require_once __DIR__ . '/db.php';

// Handle quick stage transition POST if submitted directly from queue card
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'move_stage') {
    $visit_id = intval($_POST['visit_id']);
    $next_status = sanitize_input($_POST['next_status']);
    
    $allowed_statuses = ['Reception', 'Triage', 'Doctor', 'Pharmacy', 'Completed', 'Cancelled'];
    if (in_array($next_status, $allowed_statuses) && $visit_id > 0) {
        $time_col = strtolower($next_status) . '_time';
        if ($next_status === 'Triage') $time_col = 'triage_time';
        if ($next_status === 'Doctor') $time_col = 'doctor_time';
        if ($next_status === 'Pharmacy') $time_col = 'pharmacy_time';
        if ($next_status === 'Completed') $time_col = 'completed_time';
        
        $now = date('Y-m-d H:i:s');
        db_query("UPDATE visits SET status = ?, $time_col = ? WHERE id = ?", "ssi", [$next_status, $now, $visit_id]);
        header("Location: index.php?msg=updated");
        exit;
    }
}

// Fetch Stats for Today
$today = date('Y-m-d');
$stats = db_fetch_one("SELECT 
    COUNT(*) as total_today,
    SUM(CASE WHEN status = 'Reception' THEN 1 ELSE 0 END) as reception_cnt,
    SUM(CASE WHEN status = 'Triage' THEN 1 ELSE 0 END) as triage_cnt,
    SUM(CASE WHEN status = 'Doctor' THEN 1 ELSE 0 END) as doctor_cnt,
    SUM(CASE WHEN status = 'Pharmacy' THEN 1 ELSE 0 END) as pharmacy_cnt,
    SUM(CASE WHEN status = 'Completed' THEN 1 ELSE 0 END) as completed_cnt
    FROM visits WHERE visit_date = ?", "s", [$today]);

// Priority filter & search
$priority_filter = isset($_GET['priority']) ? sanitize_input($_GET['priority']) : '';
$search_query = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';

$where_clause = "WHERE v.visit_date = '$today' AND v.status != 'Completed' AND v.status != 'Cancelled'";
if (!empty($priority_filter)) {
    $where_clause .= " AND v.priority = '" . db_escape($priority_filter) . "'";
}
if (!empty($search_query)) {
    $sq = db_escape($search_query);
    $where_clause .= " AND (p.full_name LIKE '%$sq%' OR p.patient_code LIKE '%$sq%' OR v.token_no LIKE '%$sq%')";
}

// Fetch active queue items with patient & vitals details
$sql_queue = "SELECT v.*, p.patient_code, p.full_name, p.dob, p.gender, p.blood_group, p.allergies,
    vt.systolic, vt.diastolic, vt.pulse, vt.temperature, vt.spo2, vt.bmi, vt.pain_scale
    FROM visits v
    JOIN patients p ON v.patient_id = p.id
    LEFT JOIN vitals vt ON vt.visit_id = v.id
    $where_clause
    ORDER BY 
        CASE v.priority WHEN 'Emergency' THEN 1 WHEN 'Urgent' THEN 2 ELSE 3 END,
        v.checkin_time ASC";

$queue_items = db_fetch_all($sql_queue);

// Categorize queue items by stage column
$cols = [
    'Reception' => [],
    'Triage'    => [],
    'Doctor'    => [],
    'Pharmacy'  => []
];

foreach ($queue_items as $item) {
    if (isset($cols[$item['status']])) {
        $cols[$item['status']][] = $item;
    }
}

require_once __DIR__ . '/header.php';
?>

<div class="page-header">
    <div class="page-title">
        <h1>🏥 Clinic Live Queue Board</h1>
        <p>Real-time patient flow tracking from Check-in to Nurse Triage, Doctor Consultation, and Pharmacy Checkout.</p>
    </div>
    <div style="display: flex; gap: 0.75rem;">
        <a href="checkin.php" class="btn btn-primary">➕ New Patient Check-In</a>
    </div>
</div>

<!-- Stat Metric Cards -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-info">
            <div class="stat-label">Active Today</div>
            <div class="stat-value"><?php echo ($stats['total_today'] - $stats['completed_cnt']); ?></div>
        </div>
        <div class="stat-icon reception">📋</div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <div class="stat-label">Waiting Triage</div>
            <div class="stat-value" style="color:#4338ca;"><?php echo $stats['reception_cnt']; ?></div>
        </div>
        <div class="stat-icon triage">🩺</div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <div class="stat-label">Waiting Doctor</div>
            <div class="stat-value" style="color:#1d4ed8;"><?php echo $stats['triage_cnt']; ?></div>
        </div>
        <div class="stat-icon doctor">👨‍⚕️</div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <div class="stat-label">Pharmacy &amp; Bill</div>
            <div class="stat-value" style="color:#7e22ce;"><?php echo $stats['pharmacy_cnt'] + $stats['doctor_cnt']; ?></div>
        </div>
        <div class="stat-icon pharmacy">💊</div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <div class="stat-label">Completed Today</div>
            <div class="stat-value" style="color:#047857;"><?php echo $stats['completed_cnt']; ?></div>
        </div>
        <div class="stat-icon completed">✅</div>
    </div>
</div>

<!-- Filters Bar -->
<div class="card" style="padding: 1rem; margin-bottom: 1.25rem;">
    <form method="GET" action="index.php" style="display: flex; gap: 1rem; align-items: center; flex-wrap: wrap;">
        <div style="flex: 1; min-width: 220px;">
            <input type="text" name="search" placeholder="Search token (e.g. Q-102), patient name or code..." value="<?php echo htmlspecialchars($search_query); ?>">
        </div>
        <div>
            <select name="priority" onchange="this.form.submit()">
                <option value="">All Priorities</option>
                <option value="Emergency" <?php echo $priority_filter == 'Emergency' ? 'selected' : ''; ?>>🚨 Emergency Only</option>
                <option value="Urgent" <?php echo $priority_filter == 'Urgent' ? 'selected' : ''; ?>>⚡ Urgent Only</option>
                <option value="Routine" <?php echo $priority_filter == 'Routine' ? 'selected' : ''; ?>>🟢 Routine Only</option>
            </select>
        </div>
        <button type="submit" class="btn btn-secondary">Filter</button>
        <?php if (!empty($search_query) || !empty($priority_filter)): ?>
            <a href="index.php" class="btn btn-outline" style="color:#64748b;">Clear Filters</a>
        <?php endif; ?>
    </form>
</div>

<!-- Kanban Stage Columns -->
<div class="queue-board">

    <!-- Column 1: Reception / Check-in -->
    <div class="queue-column">
        <div class="column-header">
            <h2><span>📋 1. Check-In</span></h2>
            <span class="count-badge"><?php echo count($cols['Reception']); ?></span>
        </div>
        <div class="cards-container">
            <?php if (empty($cols['Reception'])): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">🛋️</div>
                    <p style="font-size: 0.85rem;">No patients waiting in Reception.</p>
                </div>
            <?php else: ?>
                <?php foreach ($cols['Reception'] as $p): ?>
                    <?php 
                        $age = date_diff(date_create($p['dob']), date_create('today'))->y;
                        $wait_mins = round((strtotime('now') - strtotime($p['checkin_time'])) / 60);
                    ?>
                    <div class="patient-card">
                        <div class="card-top">
                            <span class="token-badge"><?php echo $p['token_no']; ?></span>
                            <span class="badge badge-<?php echo strtolower($p['priority']); ?>">
                                <?php echo $p['priority']; ?>
                            </span>
                        </div>
                        <div class="patient-name"><?php echo htmlspecialchars($p['full_name']); ?></div>
                        <div class="patient-meta">
                            <?php echo $p['gender']; ?>, <?php echo $age; ?> yrs &bull; Code: <?php echo $p['patient_code']; ?>
                            <br><span style="color:#94a3b8;">Checked in <?php echo $wait_mins; ?> mins ago</span>
                        </div>
                        <div class="chief-complaint">
                            <strong>Chief Complaint:</strong><br>
                            <?php echo htmlspecialchars($p['chief_complaint']); ?>
                        </div>
                        <div class="card-actions">
                            <a href="triage.php?visit_id=<?php echo $p['id']; ?>" class="btn btn-primary btn-sm btn-full">
                                🩺 Record Vitals (Triage)
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Column 2: Triage / Nurse Station -->
    <div class="queue-column">
        <div class="column-header">
            <h2><span>🩺 2. Nurse Triage</span></h2>
            <span class="count-badge"><?php echo count($cols['Triage']); ?></span>
        </div>
        <div class="cards-container">
            <?php if (empty($cols['Triage'])): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">🩺</div>
                    <p style="font-size: 0.85rem;">No patients waiting in Nurse Triage.</p>
                </div>
            <?php else: ?>
                <?php foreach ($cols['Triage'] as $p): ?>
                    <?php 
                        $age = date_diff(date_create($p['dob']), date_create('today'))->y;
                        $wait_mins = round((strtotime('now') - strtotime($p['checkin_time'])) / 60);
                    ?>
                    <div class="patient-card" style="border-top: 3px solid #4338ca;">
                        <div class="card-top">
                            <span class="token-badge"><?php echo $p['token_no']; ?></span>
                            <span class="badge badge-<?php echo strtolower($p['priority']); ?>">
                                <?php echo $p['priority']; ?>
                            </span>
                        </div>
                        <div class="patient-name"><?php echo htmlspecialchars($p['full_name']); ?></div>
                        <div class="patient-meta">
                            <?php echo $p['gender']; ?>, <?php echo $age; ?> yrs &bull; Waiting: <?php echo $wait_mins; ?>m
                        </div>
                        
                        <?php if ($p['systolic']): ?>
                            <div class="vitals-mini">
                                <span class="vitals-pill">BP: <?php echo $p['systolic']; ?>/<?php echo $p['diastolic']; ?></span>
                                <span class="vitals-pill" style="<?php echo $p['temperature'] > 37.5 ? 'color:#991b1b; font-weight:bold;' : ''; ?>">
                                    Temp: <?php echo $p['temperature']; ?>°C
                                </span>
                                <span class="vitals-pill">HR: <?php echo $p['pulse']; ?></span>
                                <span class="vitals-pill">SpO2: <?php echo $p['spo2']; ?>%</span>
                            </div>
                        <?php endif; ?>

                        <div class="chief-complaint">
                            <strong>Complaint:</strong> <?php echo htmlspecialchars($p['chief_complaint']); ?>
                        </div>

                        <div class="card-actions">
                            <a href="consultation.php?visit_id=<?php echo $p['id']; ?>" class="btn btn-primary btn-sm btn-full" style="background:#1d4ed8;">
                                👨‍⚕️ Send to Doctor
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Column 3: Doctor Station -->
    <div class="queue-column">
        <div class="column-header">
            <h2><span>👨‍⚕️ 3. Doctor Station</span></h2>
            <span class="count-badge"><?php echo count($cols['Doctor']); ?></span>
        </div>
        <div class="cards-container">
            <?php if (empty($cols['Doctor'])): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">👨‍⚕️</div>
                    <p style="font-size: 0.85rem;">No patients waiting in Doctor Station.</p>
                </div>
            <?php else: ?>
                <?php foreach ($cols['Doctor'] as $p): ?>
                    <?php 
                        $age = date_diff(date_create($p['dob']), date_create('today'))->y;
                        $wait_mins = round((strtotime('now') - strtotime($p['checkin_time'])) / 60);
                    ?>
                    <div class="patient-card" style="border-top: 3px solid #0284c7;">
                        <div class="card-top">
                            <span class="token-badge"><?php echo $p['token_no']; ?></span>
                            <span class="badge badge-<?php echo strtolower($p['priority']); ?>">
                                <?php echo $p['priority']; ?>
                            </span>
                        </div>
                        <div class="patient-name"><?php echo htmlspecialchars($p['full_name']); ?></div>
                        <div class="patient-meta">
                            <?php echo $p['gender']; ?>, <?php echo $age; ?> yrs &bull; Blood: <strong><?php echo $p['blood_group']; ?></strong>
                        </div>

                        <?php if ($p['systolic']): ?>
                            <div class="vitals-mini">
                                <span class="vitals-pill">BP: <?php echo $p['systolic']; ?>/<?php echo $p['diastolic']; ?></span>
                                <span class="vitals-pill">Temp: <?php echo $p['temperature']; ?>°C</span>
                                <span class="vitals-pill">BMI: <?php echo $p['bmi']; ?></span>
                            </div>
                        <?php endif; ?>

                        <div class="chief-complaint">
                            <strong>Complaint:</strong> <?php echo htmlspecialchars($p['chief_complaint']); ?>
                        </div>

                        <div class="card-actions">
                            <a href="consultation.php?visit_id=<?php echo $p['id']; ?>" class="btn btn-primary btn-sm btn-full">
                                📝 Start Consultation
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Column 4: Pharmacy & Billing -->
    <div class="queue-column">
        <div class="column-header">
            <h2><span>💊 4. Pharmacy &amp; Bill</span></h2>
            <span class="count-badge"><?php echo count($cols['Pharmacy']); ?></span>
        </div>
        <div class="cards-container">
            <?php if (empty($cols['Pharmacy'])): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">💊</div>
                    <p style="font-size: 0.85rem;">No patients in Pharmacy / Billing.</p>
                </div>
            <?php else: ?>
                <?php foreach ($cols['Pharmacy'] as $p): ?>
                    <?php 
                        $age = date_diff(date_create($p['dob']), date_create('today'))->y;
                        // Check prescription count for this visit
                        $rx_cnt = db_fetch_one("SELECT COUNT(*) as rx FROM prescriptions WHERE visit_id = ?", "i", [$p['id']])['rx'];
                    ?>
                    <div class="patient-card" style="border-top: 3px solid #7e22ce;">
                        <div class="card-top">
                            <span class="token-badge"><?php echo $p['token_no']; ?></span>
                            <span class="badge badge-pharmacy">Ready Checkout</span>
                        </div>
                        <div class="patient-name"><?php echo htmlspecialchars($p['full_name']); ?></div>
                        <div class="patient-meta">
                            Prescriptions: <strong><?php echo $rx_cnt; ?> items</strong>
                        </div>
                        <div class="chief-complaint">
                            <strong>Complaint:</strong> <?php echo htmlspecialchars($p['chief_complaint']); ?>
                        </div>
                        <div class="card-actions">
                            <a href="pharmacy_billing.php?visit_id=<?php echo $p['id']; ?>" class="btn btn-success btn-sm btn-full">
                                💳 Dispense &amp; Bill
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/footer.php'; ?>
