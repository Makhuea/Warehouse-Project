<?php
session_start();
include("../config/db.php");

$debug = isset($_GET['debug']);

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    if ($debug) die("Session error: role=" . ($_SESSION['role'] ?? 'none'));
    header("Location: ../login.php");
    exit();
}

$booking_id = intval($_GET['id'] ?? 0);
$reason     = trim($_GET['reason'] ?? '');

if ($booking_id <= 0) {
    header("Location: bookings.php?error=1");
    exit();
}

$stmt = $conn->prepare("SELECT * FROM bookings WHERE booking_id = ? LIMIT 1");
$stmt->bind_param("i", $booking_id);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($debug) {
    echo "<pre style='padding:20px;font-size:1rem'>";
    echo "booking_id = $booking_id\n";
    echo "booking_status = [" . ($booking['booking_status'] ?? 'not found') . "]\n";
    echo "hex = " . bin2hex($booking['booking_status'] ?? '') . "\n";
    echo "has termination_reason col: " . (array_key_exists('termination_reason', $booking ?? []) ? 'YES' : 'NO') . "\n";
    echo "</pre>";
    exit();
}

if (!$booking) { header("Location: bookings.php?error=1"); exit(); }

$current_status = trim($booking['booking_status']);
if (!in_array($current_status, ['ทำสัญญาแล้ว', 'อนุมัติ'])) {
    header("Location: bookings.php?error=1");
    exit();
}

$admin_name    = $_SESSION['name'] ?? 'Admin';
$terminated_at = date('Y-m-d H:i:s');

// ตรวจว่า column termination_reason มีอยู่แล้วหรือยัง (migration รันแล้วหรือเปล่า)
$col_check = $conn->query("SHOW COLUMNS FROM bookings LIKE 'termination_reason'");
$has_new_cols = ($col_check && $col_check->num_rows > 0);

if ($has_new_cols) {
    // migration รันแล้ว — ใช้ column ใหม่เต็มรูปแบบ
    $stmt2 = $conn->prepare("
        UPDATE bookings 
        SET booking_status     = 'ยกเลิกระหว่างสัญญา',
            termination_reason = ?,
            terminated_at      = ?,
            terminated_by      = ?
        WHERE booking_id = ?
    ");
    $stmt2->bind_param("sssi", $reason, $terminated_at, $admin_name, $booking_id);
} else {
    // migration ยังไม่รัน — fallback บันทึกเหตุผลลง note แทน
    $old_note = $booking['note'] ?? '';
    $new_note = $old_note . "\n[ยกเลิกสัญญาระหว่างสัญญา " . $terminated_at . "]\nสาเหตุ: " . $reason . "\nโดย: " . $admin_name;
    $stmt2 = $conn->prepare("
        UPDATE bookings 
        SET booking_status = 'ยกเลิก',
            note = ?
        WHERE booking_id = ?
    ");
    $stmt2->bind_param("si", $new_note, $booking_id);
}

$stmt2->execute();
$stmt2->close();

header("Location: bookings.php?success=terminated");
exit();