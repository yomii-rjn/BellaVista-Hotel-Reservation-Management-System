<?php
/**
 * Bella Vista | Shared database connection
 *
 * No closing "?>" on purpose: a newline after "?>" is real output and
 * would make every later header()/session_start() fail with
 * "headers already sent".
 */

date_default_timezone_set('Asia/Manila');

mysqli_report(MYSQLI_REPORT_OFF);

$conn = new mysqli("localhost", "root", "", "bella_vista_db");

if ($conn->connect_error) {
    error_log('Bella Vista database connection failed: ' . $conn->connect_error);
    http_response_code(500);
    exit('Database connection failed. Check the local MySQL service and db.php settings.');
}

$conn->set_charset('utf8mb4');

/* PHP runs on Asia/Manila. Put MySQL on the same clock so CURDATE() and
   YEARWEEK() agree with the payments this system records. */
$conn->query("SET time_zone = '+08:00'");
