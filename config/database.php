<?php
// Database configuration for XAMPP
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');  // Default XAMPP password is empty
define('DB_NAME', 'farmers_direct');
define('DB_PORT', 3306);  // MySQL port in XAMPP (change if different)

// Create connection
function getDatabaseConnection()
{
    // Enable error reporting
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    try {
        // Note: passing the port as the 5th argument to mysqli
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);

        // Set charset to UTF-8
        $conn->set_charset("utf8mb4");

        return $conn;
    } catch (Exception $e) {
        // More detailed error message
        die("Database connection failed: " . $e->getMessage() .
            "<br>Please ensure:<br>" .
            "1. XAMPP MySQL is running (check XAMPP Control Panel)<br>" .
            "2. Database 'farmers_direct' exists<br>" .
            "3. Username: root, Password: (empty)<br>" .
            "4. Port: " . DB_PORT . " (check XAMPP MySQL port)");
    }
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>