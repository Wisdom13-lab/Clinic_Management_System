<?php
// db.php - MySQLi Database Connection & Safe Query Helpers

define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '1234#');
define('DB_NAME', 'clinic_db');

function get_db_connection() {
    static $conn = null;
    if ($conn === null) {
        // Ensure error reporting for mysqli
        mysqli_report(MYSQLI_REPORT_OFF);
        
        $conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if (!$conn) {
            die("<div style='padding:20px; color:#721c24; background:#f8d7da; border:1px solid #f5c6cb; border-radius:8px; font-family:sans-serif;'>
                <h3>Database Connection Failed</h3>
                <p>Could not connect to MySQL server at " . DB_HOST . ". Error: " . mysqli_connect_error() . "</p>
                </div>");
        }
        
        // Select clinic database
        if (!mysqli_select_db($conn, DB_NAME)) {
            // Auto initialize database if missing
            require_once __DIR__ . '/auto_init.php';
            mysqli_select_db($conn, DB_NAME);
        }
        
        mysqli_set_charset($conn, "utf8mb4");
    }
    return $conn;
}

function db_query($sql, $types = "", $params = []) {
    $conn = get_db_connection();
    
    if (empty($params)) {
        $result = mysqli_query($conn, $sql);
        if (!$result) {
            error_log("MySQLi Query Error: " . mysqli_error($conn) . " SQL: " . $sql);
        }
        return $result;
    }
    
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        error_log("MySQLi Prepare Error: " . mysqli_error($conn) . " SQL: " . $sql);
        return false;
    }
    
    if (!empty($types) && !empty($params)) {
        $bind_params = array($types);
        for ($i = 0; $i < count($params); $i++) {
            $bind_params[] = &$params[$i];
        }
        call_user_func_array(array($stmt, 'bind_param'), $bind_params);
    }
    
    $executed = mysqli_stmt_execute($stmt);
    if (!$executed) {
        error_log("MySQLi Execute Error: " . mysqli_stmt_error($stmt));
        mysqli_stmt_close($stmt);
        return false;
    }
    
    $result = mysqli_stmt_get_result($stmt);
    if ($result === false && mysqli_stmt_errno($stmt) === 0) {
        // Was an INSERT / UPDATE / DELETE query
        $affected = mysqli_stmt_affected_rows($stmt);
        $insert_id = mysqli_stmt_insert_id($stmt);
        mysqli_stmt_close($stmt);
        return array('affected_rows' => $affected, 'insert_id' => $insert_id);
    }
    
    mysqli_stmt_close($stmt);
    return $result;
}

function db_fetch_all($sql, $types = "", $params = []) {
    $result = db_query($sql, $types, $params);
    if (!$result || is_array($result)) return [];
    
    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
    mysqli_free_result($result);
    return $rows;
}

function db_fetch_one($sql, $types = "", $params = []) {
    $rows = db_fetch_all($sql, $types, $params);
    return count($rows) > 0 ? $rows[0] : null;
}

function db_escape($string) {
    $conn = get_db_connection();
    return mysqli_real_escape_string($conn, $string);
}

function sanitize_input($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}
?>
