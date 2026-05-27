<?php
include("../config/db.php");

$id = $_GET['id'];

$data = mysqli_fetch_assoc(
    mysqli_query($conn,
    "SELECT warehouse_id FROM bookings WHERE booking_id='$id'")
);

$warehouse_id = $data['warehouse_id'];

mysqli_query($conn,"
UPDATE bookings SET status='อนุมัติ'
WHERE booking_id='$id'
");

mysqli_query($conn,"
UPDATE warehouses SET status='ไม่ว่าง'
WHERE warehouse_id='$warehouse_id'
");

header("Location: bookings.php");
?>