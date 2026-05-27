<?php
session_start();
include("../config/db.php");

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin'){
    header("Location: ../login.php");
    exit();
}

$id = intval($_GET['id']);

if(!$id){
    header("Location: bookings.php");
    exit();
}

// ดึง warehouse_id ก่อนยกเลิก
$row = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT warehouse_id FROM bookings WHERE booking_id='$id'")
);
$warehouse_id = $row['warehouse_id'] ?? 0;

// 1. ยกเลิก booking
mysqli_query($conn,"
    UPDATE bookings
    SET booking_status='ยกเลิก'
    WHERE booking_id='$id'
");

// 2. ตรวจว่ายังมี booking อนุมัติแล้วของโกดังนี้อีกไหม
if($warehouse_id){
    $check = mysqli_fetch_assoc(
        mysqli_query($conn,"
            SELECT COUNT(*) AS cnt FROM bookings
            WHERE warehouse_id='$warehouse_id'
              AND booking_status='อนุมัติแล้ว'
        ")
    );

    // ถ้าไม่มีเหลือแล้ว -> คืนสถานะโกดังเป็นว่าง
    if($check['cnt'] == 0){
        mysqli_query($conn,"
            UPDATE warehouses
            SET status='ว่าง'
            WHERE warehouse_id='$warehouse_id'
        ");
    }
}

header("Location: bookings.php?success=cancelled");
exit();