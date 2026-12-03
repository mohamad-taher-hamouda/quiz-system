<?php
// ملف الحماية: اعمله require_once في أول أي صفحة محمية

session_start();

// لازم يكون مسجل دخول
function require_login() {
    if (!isset($_SESSION["user_id"])) {
        header("Location: index.php");
        exit;
    }
}

// صفحات الأدمن بس
function require_admin() {
    require_login();
    if (($_SESSION["role"] ?? "") !== "admin") {
        header("Location: dashboard.php");
        exit;
    }
}

// صفحات الطالب: أي حد مش أدمن (ده بيمنع الـ redirect loop)
function require_student() {
    require_login();
    if (($_SESSION["role"] ?? "") === "admin") {
        header("Location: admin.php");
        exit;
    }
}
