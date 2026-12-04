<?php
// logout.php - Logout handler
require_once __DIR__ . '/auth.php';

logout_user();

header("Location: login.php?msg=logged_out");
exit;
?>
