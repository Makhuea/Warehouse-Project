<?php
session_start();
include("../config/db.php");

if($_SESSION['role']!='admin'){
    header("Location: ../index.php");
    exit();
}

$id = intval($_GET['id']);

mysqli_query($conn,"
UPDATE bookings
SET booking_status='อนุมัติ'
WHERE booking_id='$id'
");

header("Location: bookings.php");
exit();