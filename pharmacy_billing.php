<?php
// pharmacy_billing.php - Pharmacy Dispensing & Billing Checkout Station
require_once __DIR__ . '/db.php';

$message = '';
$error = '';
$invoice = null;

// Handle Billing Checkout POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'complete_billing') {
    $visit_id = intval($_POST['visit_id']);
    $consultation_fee = floatval($_POST['consultation_fee']);
    $medication_fee = floatval($_POST['medication_fee']);
    $procedure_fee = floatval($_POST['procedure_fee']);
    $payment_method = sanitize_input($_POST['payment_method'] ?? 'Cash');
    $payment_status = sanitize_input($_POST['payment_status'] ?? 'Paid');

    $total_amount = $consultation_fee + $medication_fee + $procedure_fee;

    if ($visit_id <= 0) {
        $error = "Invalid visit record.";
    } else {
        $now = date('Y-m-d H:i:s');

        // Update prescription dispensing statuses
        $dispensed_ids = $_POST['dispensed_ids'] ?? [];
        db_query("UPDATE prescriptions SET dispensed = 0 WHERE visit_id = ?", "i", [$visit_id]);
        if (!empty($dispensed_ids)) {
            foreach ($dispensed_ids as $rx_id) {
                db_query("UPDATE prescriptions SET dispensed = 1 WHERE id = ? AND visit_id = ?", "ii", [intval($rx_id), $visit_id]);
            }
        }

        // Upsert Billing
        $existing = db_fetch_one("SELECT id FROM billing WHERE visit_id = ?", "i", [$visit_id]);
        if ($existing) {
            db_query("UPDATE billing SET consultation_fee=?, medication_fee=?, procedure_fee=?, total_amount=?, payment_method=?, payment_status=?, billed_at=? WHERE visit_id=?",
                "ddddsssi", [$consultation_fee, $medication_fee, $procedure_fee, $total_amount, $payment_method, $payment_status, $now, $visit_id]);
        } else {
            db_query("INSERT INTO billing (visit_id, consultation_fee, medication_fee, procedure_fee, total_amount, payment_method, payment_status, billed_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                "iddddsss", [$visit_id, $consultation_fee, $medication_fee, $procedure_fee, $total_amount, $payment_method, $payment_status, $now]);
        }

        // Mark Visit Completed
        db_query("UPDATE visits SET status = 'Completed', pharmacy_time = ?, completed_time = ? WHERE id = ?", "ssi", [$now, $now, $visit_id]);

        $message = "Billing completed! Invoice generated and patient visit finalized.";
        
        // Load invoice data for receipt modal view
        $invoice = [
            'visit_id' => $visit_id,
            'consultation_fee' => $consultation_fee,
            'medication_fee' => $medication_fee,
            'procedure_fee' => $procedure_fee,
            'total_amount' => $total_amount,
            'payment_method' => $payment_method,
            'payment_status' => $payment_status,
            'billed_at' => $now
        ];
    }
}

// Select visit_id
$selected_visit_id = isset($_GET['visit_id']) ? intval($_GET['visit_id']) : 0;

// Fetch Pharmacy queue (status = Pharmacy)
$today = date('Y-m-d');
$pharmacy_queue = db_fetch_all("SELECT v.id as visit_id, v.token_no, v.chief_complaint, v.priority, v.status, p.full_name, p.patient_code, p.gender, p.dob 
    FROM visits v 
    JOIN patients p ON v.patient_id = p.id 
    WHERE v.visit_date = ? AND v.status = 'Pharmacy'
    ORDER BY v.doctor_time ASC", "s", [$today]);

if ($selected_visit_id === 0 && !empty($pharmacy_queue)) {
    $selected_visit_id = $pharmacy_queue[0]['visit_id'];
}

// Fetch active visit details
$active_visit = null;
$consultation = null;
$prescriptions = [];
$billing = null;

if ($selected_visit_id > 0) {
    $active_visit = db_fetch_one("SELECT v.*, p.patient_code, p.full_name, p.dob, p.gender, p.phone, p.blood_group, p.allergies 
        FROM visits v 
        JOIN patients p ON v.patient_id = p.id 
        WHERE v.id = ?", "i", [$selected_visit_id]);

    if ($active_visit) {
        $consultation = db_fetch_one("SELECT * FROM consultations WHERE visit_id = ?", "i", [$selected_visit_id]);
        $prescriptions = db_fetch_all("SELECT * FROM prescriptions WHERE visit_id = ?", "i", [$selected_visit_id]);
        $billing = db_fetch_one("SELECT * FROM billing WHERE visit_id = ?", "i", [$selected_visit_id]);
    }
}

require_once __DIR__ . '/header.php';
?>

<div class="page-header">
    <div class="page-title">
        <h1>💊 Pharmacy Dispensing &amp; Billing Station</h1>
        <p>Review prescriptions, dispense medications, calculate clinic fees, process payment, and issue receipts.</p>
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

    <!-- Left Column: Pharmacy Queue -->
    <div>
        <div class="card" style="padding: 1rem;">
            <div class="card-title" style="font-size: 1rem;">
                <span>💊 Pharmacy Queue (<?php echo count($pharmacy_queue); ?>)</span>
            </div>

            <?php if (empty($pharmacy_queue)): ?>
                <div class="empty-state" style="padding: 2rem 1rem;">
                    <div class="empty-state-icon">✅</div>
                    <p style="font-size: 0.85rem;">No patients waiting in Pharmacy queue.</p>
                </div>
            <?php else: ?>
                <div style="display: flex; flex-direction: column; gap: 0.65rem;">
                    <?php foreach ($pharmacy_queue as $pq): ?>
                        <a href="pharmacy_billing.php?visit_id=<?php echo $pq['visit_id']; ?>" 
                           style="text-decoration: none; color: inherit;"
                           class="patient-card <?php echo $pq['visit_id'] == $selected_visit_id ? 'active-card' : ''; ?>">
                            <div style="display: flex; align-items: center; justify-content: space-between;">
                                <span class="token-badge"><?php echo $pq['token_no']; ?></span>
                                <span class="badge badge-pharmacy">Dispense</span>
                            </div>
                            <div style="font-weight:700; font-size:0.95rem; margin-top:0.3rem;">
                                <?php echo htmlspecialchars($pq['full_name']); ?>
                            </div>
                            <div style="font-size:0.8rem; color:#64748b;">
                                Code: <?php echo $pq['patient_code']; ?>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Right Column: Dispensing & Billing Form -->
    <div>
        <?php if ($active_visit): ?>
            <?php $age = date_diff(date_create($active_visit['dob']), date_create('today'))->y; ?>

            <div class="card">
                <div class="card-title">
                    <div>
                        <span class="token-badge" style="font-size:1.1rem; vertical-align:middle;"><?php echo $active_visit['token_no']; ?></span>
                        <span style="font-size:1.3rem; font-weight:800; margin-left:0.5rem; vertical-align:middle;"><?php echo htmlspecialchars($active_visit['full_name']); ?></span>
                    </div>
                    <div style="font-size:0.9rem; color:#64748b;">
                        Code: <strong><?php echo $active_visit['patient_code']; ?></strong> &bull; Phone: <?php echo $active_visit['phone']; ?>
                    </div>
                </div>

                <?php if ($consultation): ?>
                    <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:0.85rem; margin-bottom:1.25rem;">
                        <div style="font-size:0.8rem; font-weight:700; color:#475569; text-transform:uppercase;">Attending Doctor's Diagnosis:</div>
                        <div style="font-size:1rem; font-weight:700; color:#0284c7; margin-top:0.2rem;">
                            <?php echo htmlspecialchars($consultation['diagnosis']); ?>
                        </div>
                        <div style="font-size:0.85rem; color:#64748b; margin-top:0.25rem;">
                            Doctor: <?php echo htmlspecialchars($consultation['doctor_name']); ?>
                        </div>
                    </div>
                <?php endif; ?>

                <form method="POST" action="pharmacy_billing.php?visit_id=<?php echo $active_visit['id']; ?>">
                    <input type="hidden" name="action" value="complete_billing">
                    <input type="hidden" name="visit_id" value="<?php echo $active_visit['id']; ?>">

                    <!-- Prescribed Medications List -->
                    <div style="font-size:0.95rem; font-weight:700; color:#0f172a; margin-bottom:0.75rem;">
                        💊 Prescribed Medications &amp; Dispensing Checklist
                    </div>

                    <?php if (empty($prescriptions)): ?>
                        <div class="alert alert-warning">No medications prescribed during consultation.</div>
                    <?php else: ?>
                        <div class="table-responsive" style="margin-bottom:1.5rem;">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th style="width:50px;">Dispense</th>
                                        <th>Medication</th>
                                        <th>Dosage</th>
                                        <th>Frequency</th>
                                        <th>Duration</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($prescriptions as $rx): ?>
                                        <tr>
                                            <td style="text-align:center;">
                                                <input type="checkbox" name="dispensed_ids[]" value="<?php echo $rx['id']; ?>" checked style="width:18px; height:18px;">
                                            </td>
                                            <td><strong><?php echo htmlspecialchars($rx['medication_name']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($rx['dosage']); ?></td>
                                            <td><?php echo htmlspecialchars($rx['frequency']); ?></td>
                                            <td><span class="badge badge-triage"><?php echo htmlspecialchars($rx['duration']); ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>

                    <!-- Billing & Fee Breakdown -->
                    <div style="font-size:0.95rem; font-weight:700; color:#0f172a; margin-bottom:0.75rem;">
                        💳 Financial Billing &amp; Payment Calculation
                    </div>

                    <?php 
                        $default_consult = $billing['consultation_fee'] ?? 40.00;
                        $default_med = $billing['medication_fee'] ?? (count($prescriptions) * 12.50);
                        $default_proc = $billing['procedure_fee'] ?? 0.00;
                        $default_total = $default_consult + $default_med + $default_proc;
                    ?>

                    <div class="form-grid">
                        <div class="form-group">
                            <label>Consultation Fee ($):</label>
                            <input type="number" step="0.01" name="consultation_fee" id="c_fee" value="<?php echo number_format($default_consult, 2, '.', ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Medication Fee ($):</label>
                            <input type="number" step="0.01" name="medication_fee" id="m_fee" value="<?php echo number_format($default_med, 2, '.', ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Procedure / Lab Fee ($):</label>
                            <input type="number" step="0.01" name="procedure_fee" id="p_fee" value="<?php echo number_format($default_proc, 2, '.', ''); ?>" required>
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label>Payment Method:</label>
                            <select name="payment_method">
                                <option value="Cash" <?php echo ($billing['payment_method'] ?? '') === 'Cash' ? 'selected' : ''; ?>>Cash</option>
                                <option value="Credit Card" <?php echo ($billing['payment_method'] ?? '') === 'Credit Card' ? 'selected' : ''; ?>>Credit / Debit Card</option>
                                <option value="Health Insurance" <?php echo ($billing['payment_method'] ?? '') === 'Health Insurance' ? 'selected' : ''; ?>>Health Insurance</option>
                                <option value="Mobile Payment" <?php echo ($billing['payment_method'] ?? '') === 'Mobile Payment' ? 'selected' : ''; ?>>Mobile Money / App</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Payment Status:</label>
                            <select name="payment_status">
                                <option value="Paid" selected>Paid (Completed)</option>
                                <option value="Pending">Pending Invoice</option>
                                <option value="Waived">Waived / Charity</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Grand Total Amount ($):</label>
                            <div style="font-size:1.4rem; font-weight:900; color:#16a34a; background:#f0fdf4; padding:0.4rem 0.75rem; border:1px solid #bbf7d0; border-radius:6px;" id="total_display">
                                $<?php echo number_format($default_total, 2); ?>
                            </div>
                        </div>
                    </div>

                    <div style="display:flex; justify-content:flex-end; gap:1rem; margin-top:1.5rem;">
                        <button type="submit" class="btn btn-success" style="padding:0.75rem 2rem; font-size:1rem;">
                            ✅ Complete Checkout &amp; Generate Invoice
                        </button>
                    </div>
                </form>
            </div>

            <!-- Receipt Modal / Printable Section if invoice generated -->
            <?php if ($invoice): ?>
                <div class="card ticket-card" style="max-width:600px; text-align:left; border-style:solid;">
                    <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:2px solid #e2e8f0; padding-bottom:0.75rem; margin-bottom:1rem;">
                        <div>
                            <h2 style="font-size:1.3rem; color:#0f172a;">St. Jude Clinic Invoice</h2>
                            <p style="font-size:0.8rem; color:#64748b;">Receipt #INV-<?php echo sprintf('%05d', $invoice['visit_id']); ?></p>
                        </div>
                        <div style="text-align:right;">
                            <span class="badge badge-completed">PAID &amp; COMPLETED</span>
                            <div style="font-size:0.75rem; color:#94a3b8; margin-top:0.2rem;"><?php echo date('d M Y H:i'); ?></div>
                        </div>
                    </div>

                    <p><strong>Patient Name:</strong> <?php echo htmlspecialchars($active_visit['full_name']); ?> (<?php echo $active_visit['patient_code']; ?>)</p>
                    <p style="font-size:0.9rem; color:#64748b; margin-bottom:1rem;">Payment Method: <strong><?php echo $invoice['payment_method']; ?></strong></p>

                    <table class="table" style="margin-bottom:1rem;">
                        <thead>
                            <tr>
                                <th>Item Description</th>
                                <th style="text-align:right;">Amount ($)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>General Medical Consultation</td>
                                <td style="text-align:right;">$<?php echo number_format($invoice['consultation_fee'], 2); ?></td>
                            </tr>
                            <tr>
                                <td>Prescribed Medications</td>
                                <td style="text-align:right;">$<?php echo number_format($invoice['medication_fee'], 2); ?></td>
                            </tr>
                            <?php if ($invoice['procedure_fee'] > 0): ?>
                                <tr>
                                    <td>Procedure / Diagnostics</td>
                                    <td style="text-align:right;">$<?php echo number_format($invoice['procedure_fee'], 2); ?></td>
                                </tr>
                            <?php endif; ?>
                            <tr style="font-weight:bold; font-size:1.05rem; background:#f8fafc;">
                                <td>TOTAL PAID</td>
                                <td style="text-align:right; color:#16a34a;">$<?php echo number_format($invoice['total_amount'], 2); ?></td>
                            </tr>
                        </tbody>
                    </table>

                    <div style="display:flex; justify-content:space-between; align-items:center;" class="no-print">
                        <a href="index.php" class="btn btn-secondary btn-sm">Return to Queue Board</a>
                    </div>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <div class="card">
                <div class="empty-state">
                    <div class="empty-state-icon">💊</div>
                    <h3>No Patient Selected</h3>
                    <p>Select a patient from the pharmacy queue to process billing.</p>
                </div>
            </div>
        <?php endif; ?>
    </div>

</div>

<?php require_once __DIR__ . '/footer.php'; ?>
