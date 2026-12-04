<?php
// analytics.php - Clinic Flow Analytics & Operational Metrics Report
require_once __DIR__ . '/db.php';

$today = date('Y-m-d');

// Total visits & revenue stats today
$today_stats = db_fetch_one("SELECT 
    COUNT(v.id) as total_visits,
    SUM(CASE WHEN v.status = 'Completed' THEN 1 ELSE 0 END) as total_completed,
    SUM(CASE WHEN v.priority = 'Emergency' THEN 1 ELSE 0 END) as emergency_cnt,
    SUM(CASE WHEN v.priority = 'Urgent' THEN 1 ELSE 0 END) as urgent_cnt,
    SUM(CASE WHEN v.priority = 'Routine' THEN 1 ELSE 0 END) as routine_cnt,
    COALESCE(SUM(b.total_amount), 0) as total_revenue
    FROM visits v
    LEFT JOIN billing b ON b.visit_id = v.id
    WHERE v.visit_date = ?", "s", [$today]);

// Stage breakdown count
$stage_counts = db_fetch_all("SELECT status, COUNT(*) as cnt FROM visits WHERE visit_date = ? GROUP BY status", "s", [$today]);
$stages = ['Reception' => 0, 'Triage' => 0, 'Doctor' => 0, 'Pharmacy' => 0, 'Completed' => 0];
foreach ($stage_counts as $sc) {
    if (isset($stages[$sc['status']])) {
        $stages[$sc['status']] = $sc['cnt'];
    }
}

// Top Diagnoses
$top_diagnoses = db_fetch_all("SELECT diagnosis, COUNT(*) as cnt FROM consultations GROUP BY diagnosis ORDER BY cnt DESC LIMIT 5");

// Recent Completed Visits
$recent_completed = db_fetch_all("SELECT v.*, p.full_name, p.patient_code, c.diagnosis, b.total_amount
    FROM visits v
    JOIN patients p ON v.patient_id = p.id
    LEFT JOIN consultations c ON c.visit_id = v.id
    LEFT JOIN billing b ON b.visit_id = v.id
    WHERE v.status = 'Completed'
    ORDER BY v.completed_time DESC LIMIT 10");

require_once __DIR__ . '/header.php';
?>

<div class="page-header">
    <div class="page-title">
        <h1>📊 Clinic Analytics &amp; Daily Operational Report</h1>
        <p>Real-time queue throughput, stage bottlenecks, revenue insights, and patient flow analytics.</p>
    </div>
    <div>
        <a href="index.php" class="btn btn-secondary">📋 Queue Board</a>
    </div>
</div>

<!-- Key Stat Cards -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-info">
            <div class="stat-label">Total Visits Today</div>
            <div class="stat-value"><?php echo $today_stats['total_visits']; ?></div>
        </div>
        <div class="stat-icon reception">📋</div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <div class="stat-label">Completed Visits</div>
            <div class="stat-value" style="color:#047857;"><?php echo $today_stats['total_completed']; ?></div>
        </div>
        <div class="stat-icon completed">✅</div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <div class="stat-label">Emergency Cases</div>
            <div class="stat-value" style="color:#991b1b;"><?php echo $today_stats['emergency_cnt']; ?></div>
        </div>
        <div class="stat-icon triage" style="background:#fee2e2; color:#991b1b;">🚨</div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <div class="stat-label">Revenue Collected Today</div>
            <div class="stat-value" style="color:#15803d;">$<?php echo number_format($today_stats['total_revenue'], 2); ?></div>
        </div>
        <div class="stat-icon pharmacy" style="background:#dcfce7; color:#15803d;">💵</div>
    </div>
</div>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem;">

    <!-- Left Card: Patient Flow Stage Distribution -->
    <div class="card">
        <div class="card-title">
            <span>📈 Current Patient Flow Distribution</span>
        </div>

        <?php 
            $total_active = array_sum($stages);
            if ($total_active == 0) $total_active = 1; // prevent div by 0
        ?>

        <div style="display: flex; flex-direction: column; gap: 1rem;">
            <div>
                <div style="display:flex; justify-content:space-between; font-size:0.85rem; font-weight:600; margin-bottom:0.25rem;">
                    <span>📋 Reception / Waiting Triage</span>
                    <span><?php echo $stages['Reception']; ?> patients</span>
                </div>
                <div style="background:#e2e8f0; border-radius:10px; height:12px; overflow:hidden;">
                    <div style="background:#64748b; height:100%; width:<?php echo round(($stages['Reception']/$total_active)*100); ?>%;"></div>
                </div>
            </div>

            <div>
                <div style="display:flex; justify-content:space-between; font-size:0.85rem; font-weight:600; margin-bottom:0.25rem;">
                    <span>🩺 Nurse Triage Station</span>
                    <span><?php echo $stages['Triage']; ?> patients</span>
                </div>
                <div style="background:#e2e8f0; border-radius:10px; height:12px; overflow:hidden;">
                    <div style="background:#4338ca; height:100%; width:<?php echo round(($stages['Triage']/$total_active)*100); ?>%;"></div>
                </div>
            </div>

            <div>
                <div style="display:flex; justify-content:space-between; font-size:0.85rem; font-weight:600; margin-bottom:0.25rem;">
                    <span>👨‍⚕️ Doctor Station</span>
                    <span><?php echo $stages['Doctor']; ?> patients</span>
                </div>
                <div style="background:#e2e8f0; border-radius:10px; height:12px; overflow:hidden;">
                    <div style="background:#0284c7; height:100%; width:<?php echo round(($stages['Doctor']/$total_active)*100); ?>%;"></div>
                </div>
            </div>

            <div>
                <div style="display:flex; justify-content:space-between; font-size:0.85rem; font-weight:600; margin-bottom:0.25rem;">
                    <span>💊 Pharmacy &amp; Billing</span>
                    <span><?php echo $stages['Pharmacy']; ?> patients</span>
                </div>
                <div style="background:#e2e8f0; border-radius:10px; height:12px; overflow:hidden;">
                    <div style="background:#7e22ce; height:100%; width:<?php echo round(($stages['Pharmacy']/$total_active)*100); ?>%;"></div>
                </div>
            </div>

            <div>
                <div style="display:flex; justify-content:space-between; font-size:0.85rem; font-weight:600; margin-bottom:0.25rem;">
                    <span>✅ Completed Visits</span>
                    <span><?php echo $stages['Completed']; ?> patients</span>
                </div>
                <div style="background:#e2e8f0; border-radius:10px; height:12px; overflow:hidden;">
                    <div style="background:#16a34a; height:100%; width:<?php echo round(($stages['Completed']/$total_active)*100); ?>%;"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Card: Priority Breakdown & Top Diagnoses -->
    <div class="card">
        <div class="card-title">
            <span>🩺 Common Diagnoses &amp; Triage Priorities</span>
        </div>

        <div style="margin-bottom: 1.5rem;">
            <div style="font-size:0.85rem; font-weight:700; color:#475569; text-transform:uppercase; margin-bottom:0.5rem;">
                Triage Priority Ratio Today:
            </div>
            <div style="display:flex; gap:0.5rem; flex-wrap:wrap;">
                <span class="badge badge-emergency" style="font-size:0.85rem; padding:0.4rem 0.8rem;">🚨 Emergency: <?php echo $today_stats['emergency_cnt']; ?></span>
                <span class="badge badge-urgent" style="font-size:0.85rem; padding:0.4rem 0.8rem;">⚡ Urgent: <?php echo $today_stats['urgent_cnt']; ?></span>
                <span class="badge badge-routine" style="font-size:0.85rem; padding:0.4rem 0.8rem;">🟢 Routine: <?php echo $today_stats['routine_cnt']; ?></span>
            </div>
        </div>

        <div style="font-size:0.85rem; font-weight:700; color:#475569; text-transform:uppercase; margin-bottom:0.5rem;">
            Top Frequent Diagnoses:
        </div>

        <?php if (empty($top_diagnoses)): ?>
            <p style="font-size:0.85rem; color:#94a3b8;">No diagnoses recorded yet.</p>
        <?php else: ?>
            <ul style="list-style:none; padding:0; display:flex; flex-direction:column; gap:0.5rem;">
                <?php foreach ($top_diagnoses as $td): ?>
                    <li style="display:flex; justify-content:space-between; align-items:center; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:0.5rem 0.75rem; font-size:0.85rem;">
                        <span style="font-weight:600; color:#0f172a;"><?php echo htmlspecialchars($td['diagnosis']); ?></span>
                        <span class="badge badge-doctor"><?php echo $td['cnt']; ?> cases</span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>

</div>

<!-- Recent Completed Visits Log -->
<div class="card">
    <div class="card-title">
        <span>✅ Recently Completed Visits</span>
    </div>

    <?php if (empty($recent_completed)): ?>
        <div class="empty-state">
            <div class="empty-state-icon">📋</div>
            <p>No completed visits logged today yet.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Token</th>
                        <th>Patient Name</th>
                        <th>Visit Type</th>
                        <th>Diagnosis</th>
                        <th>Amount Paid</th>
                        <th>Completed Time</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_completed as $rc): ?>
                        <tr>
                            <td><span class="token-badge"><?php echo $rc['token_no']; ?></span></td>
                            <td><strong><?php echo htmlspecialchars($rc['full_name']); ?></strong> (<?php echo $rc['patient_code']; ?>)</td>
                            <td><?php echo htmlspecialchars($rc['visit_type']); ?></td>
                            <td><span class="badge badge-triage"><?php echo htmlspecialchars($rc['diagnosis'] ?? 'N/A'); ?></span></td>
                            <td><strong style="color:#16a34a;">$<?php echo number_format($rc['total_amount'] ?? 0, 2); ?></strong></td>
                            <td><?php echo date('H:i, M d', strtotime($rc['completed_time'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
