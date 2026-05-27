<?php
session_start();
include("config/db.php");

if(!isset($_SESSION['user_id'])){
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$warehouse_id = $_POST['warehouse_id'];
$start_date = $_POST['start_date'];
$end_date = $_POST['end_date'];

// สร้าง booking_code อัตโนมัติ
$code = "BK".time();

$sql = "INSERT INTO bookings
(booking_code,user_id,warehouse_id,start_date,end_date,booking_status)
VALUES
('$code','$user_id','$warehouse_id','$start_date','$end_date','รออนุมัติ')";

mysqli_query($conn,$sql);

header("Location: warehouse_detail.php?id=".$warehouse_id);
exit();