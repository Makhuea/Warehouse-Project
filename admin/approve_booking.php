<?php
session_start();
include("../config/db.php");

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../public/index.php");
    exit();
}

$id = intval($_GET['id']);
if ($id <= 0) {
    header("Location: bookings.php?error=1");
    exit();
}

// ✅ ใช้ 'อนุมัติ' ให้ตรงกับ enum ในฐานข้อมูล
$stmt = $conn->prepare("UPDATE bookings SET booking_status='อนุมัติ' WHERE booking_id=?");
$stmt->bind_param("i", $id);
$stmt->execute();

// อัปเดตสถานะโกดังด้วย
$whStmt = $conn->prepare("
    UPDATE warehouses w
    JOIN bookings b ON b.warehouse_id = w.warehouse_id
    SET w.status = 'ไม่ว่าง'
    WHERE b.booking_id = ?
");
$whStmt->bind_param("i", $id);
$whStmt->execute();

header("Location: bookings.php?success=approved");
exit();