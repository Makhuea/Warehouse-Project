<?php
// เริ่ม session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ลบตัวแปร session ทั้งหมด
$_SESSION = [];

// ทำลาย session
session_destroy();

// ลบ cookie session (ถ้ามี)
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// กลับหน้าแรก
header("Location: ../public/index.php");
exit();
?>