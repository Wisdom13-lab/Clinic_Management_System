<?php
// header.php - Common layout header & navigation
require_once __DIR__ . '/db.php';

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clinic Flow Management System</title>
    <!-- Bold Typography Theme Google Font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,400;0,500;0,600;0,700;0,800;0,900;1,700;1,900&family=JetBrains+Mono:wght@600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header class="navbar">
        <a href="index.php" class="nav-brand">
            <div class="brand-icon">
                <span style="font-weight: 900;">+</span>
            </div>
            <div>
                <div class="brand-title">CLINIC<span class="brand-accent">FLOW</span></div>
                <div class="brand-sub">Management System v1.0</div>
            </div>
        </a>

        <ul class="nav-menu">
            <li><a href="index.php" class="nav-link <?php echo $current_page == 'index.php' ? 'active' : ''; ?>">📋 Queue Board</a></li>
            <li><a href="checkin.php" class="nav-link <?php echo $current_page == 'checkin.php' ? 'active' : ''; ?>">➕ Check-In</a></li>
            <li><a href="triage.php" class="nav-link <?php echo $current_page == 'triage.php' ? 'active' : ''; ?>">🩺 Triage Station</a></li>
            <li><a href="consultation.php" class="nav-link <?php echo $current_page == 'consultation.php' ? 'active' : ''; ?>">👨‍⚕️ Doctor Station</a></li>
            <li><a href="pharmacy_billing.php" class="nav-link <?php echo $current_page == 'pharmacy_billing.php' ? 'active' : ''; ?>">💊 Pharmacy & Billing</a></li>
            <li><a href="patients.php" class="nav-link <?php echo in_array($current_page, ['patients.php', 'patient_detail.php']) ? 'active' : ''; ?>">👥 Patients</a></li>
            <li><a href="analytics.php" class="nav-link <?php echo $current_page == 'analytics.php' ? 'active' : ''; ?>">📊 Analytics</a></li>
        </ul>

        <div class="nav-actions">
            <span class="live-time" id="liveClock"><?php echo date('H:i:s - M d, Y'); ?></span>
        </div>
    </header>

    <main class="app-container">
