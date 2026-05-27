<?php
session_start();
include("config/db.php");

if(!isset($_SESSION['user_id'])){
    header("Location: index.php");
    exit();
}

$id = intval($_GET['id']);
$user_id = $_SESSION['user_id'];

mysqli_query($conn,"
UPDATE bookings
SET booking_status='ยกเลิก'
WHERE booking_id='$id' AND user_id='$user_id'
");

header("Location: user_bookings.php");
exit();