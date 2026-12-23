<?php
// Database connection (XAMPP defaults; change if your setup differs)
function db() {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $c = new mysqli('127.0.0.1', 'root', '', 'student_hub');
    $c->set_charset('utf8mb4');
    return $c;
}
