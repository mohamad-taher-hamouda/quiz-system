<?php
// الاتصال بقاعدة البيانات

$host     = "localhost";
$username = "root";
$password = "";
$database = "survey_quiz_system";

// أي خطأ في mysqli يتحول لـ exception (نفس السلوك في كل نسخ PHP)
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli($host, $username, $password, $database);
    $conn->set_charset("utf8mb4");
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    // وقت التطوير ممكن تستبدلها بـ: die($e->getMessage());
    die("Database connection failed. Please try again later.");
}
