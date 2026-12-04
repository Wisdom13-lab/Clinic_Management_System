<?php
// patients.php - Patient Directory & Master Electronic Health Records
require_once __DIR__ . '/db.php';

$search = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';
$gender_filter = isset($_GET['gender']) ? sanitize_input($_GET['gender']) : '';
$blood_filter = isset($_GET['blood_group']) ? sanitize_input($_GET['blood_group']) : '';

$where = "WHERE 1=1";
if (!empty($search)) {
    $s = db_escape($search);
    $where .= " AND (p.full_name LIKE '%$s%' OR p.patient_code LIKE '%$s%' OR p.phone LIKE '%$s%')";
}
if (!empty($gender_filter)) {
    $where .= " AND p.gender = '" . db_escape($gender_filter) . "'";
}
if (!empty($blood_filter)) {
    $where .= " AND p.blood_group = '" . db_escape($blood_filter) . "'";
}

// Query patients with total visits count & latest visit date
$sql = "SELECT p.*, 
    COUNT(v.id) as total_visits, 
    MAX(v.visit_date) as latest_visit
    FROM patients p
    LEFT JOIN visits v ON v.patient_id = p.id
    $where
    GROUP BY p.id
    ORDER BY p.id DESC";

$patients = db_fetch_all($sql);

require_once __DIR__ . '/header.php';
?>

<div class="page-header">
    <div class="page-title">
        <h1>👥 Patient Directory &amp; Health Records</h1>
        <p>Master registry of all clinic patients with complete medical visit histories and profile management.</p>
    </div>
    <div>
        <a href="checkin.php" class="btn btn-primary">➕ Register New Patient</a>
    </div>
</div>

<!-- Search & Filter Card -->
<div class="card" style="padding: 1rem; margin-bottom: 1.5rem;">
    <form method="GET" action="patients.php" style="display: flex; gap: 1rem; align-items: center; flex-wrap: wrap;">
        <div style="flex: 1; min-width: 250px;">
            <input type="text" name="search" placeholder="Search by patient name, code (e.g. P-1001), or phone..." value="<?php echo htmlspecialchars($search); ?>">
        </div>
        <div>
            <select name="gender" onchange="this.form.submit()">
                <option value="">All Genders</option>
                <option value="Male" <?php echo $gender_filter == 'Male' ? 'selected' : ''; ?>>Male</option>
                <option value="Female" <?php echo $gender_filter == 'Female' ? 'selected' : ''; ?>>Female</option>
                <option value="Other" <?php echo $gender_filter == 'Other' ? 'selected' : ''; ?>>Other</option>
            </select>
        </div>
        <div>
            <select name="blood_group" onchange="this.form.submit()">
                <option value="">All Blood Groups</option>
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
        <button type="submit" class="btn btn-secondary">Search</button>
        <?php if (!empty($search) || !empty($gender_filter) || !empty($blood_filter)): ?>
            <a href="patients.php" class="btn btn-outline" style="color:#64748b;">Clear</a>
        <?php endif; ?>
    </form>
</div>

<!-- Patient Directory Table -->
<div class="card">
    <div class="card-title">
        <span>Registered Patients (<?php echo count($patients); ?>)</span>
    </div>

    <?php if (empty($patients)): ?>
        <div class="empty-state">
            <div class="empty-state-icon">👤</div>
            <h3>No Patients Found</h3>
            <p>No matching patient records found in the clinic database.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Patient Code</th>
                        <th>Full Name</th>
                        <th>Age / Gender</th>
                        <th>Phone</th>
                        <th>Blood Group</th>
                        <th>Known Allergies</th>
                        <th>Total Visits</th>
                        <th>Latest Visit</th>
                        <th style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($patients as $p): ?>
                        <?php $age = date_diff(date_create($p['dob']), date_create('today'))->y; ?>
                        <tr>
                            <td>
                                <span class="token-badge" style="font-size:0.85rem; background:#0f172a; color:#fff;"><?php echo $p['patient_code']; ?></span>
                            </td>
                            <td>
                                <a href="patient_detail.php?id=<?php echo $p['id']; ?>" style="font-weight:700; color:#0284c7; text-decoration:none;">
                                    <?php echo htmlspecialchars($p['full_name']); ?>
                                </a>
                            </td>
                            <td><?php echo $age; ?> yrs (<?php echo $p['gender']; ?>)</td>
                            <td><?php echo htmlspecialchars($p['phone']); ?></td>
                            <td>
                                <span class="badge badge-doctor"><?php echo $p['blood_group']; ?></span>
                            </td>
                            <td>
                                <?php if (!empty($p['allergies']) && strtolower($p['allergies']) !== 'none'): ?>
                                    <span style="color:#991b1b; font-weight:700; font-size:0.8rem;">
                                        ⚠️ <?php echo htmlspecialchars($p['allergies']); ?>
                                    </span>
                                <?php else: ?>
                                    <span style="color:#94a3b8; font-size:0.8rem;">None</span>
                                <?php endif; ?>
                            </td>
                            <td><strong><?php echo $p['total_visits']; ?></strong></td>
                            <td>
                                <?php echo $p['latest_visit'] ? date('M d, Y', strtotime($p['latest_visit'])) : '<span style="color:#94a3b8;">Never</span>'; ?>
                            </td>
                            <td style="text-align:right;">
                                <a href="patient_detail.php?id=<?php echo $p['id']; ?>" class="btn btn-secondary btn-sm">
                                    📂 View Profile
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
