<?php
$host = "localhost";
$user = "warehouse_rental";      // user ใน phpMyAdmin
$pass = "warehouse_rental26";    // password
$db   = "warehouse_rental";   // ชื่อฐานข้อมูล

$conn = mysqli_connect("localhost", "root", "", "warehouse_rental");

if (!$conn) {
    die("เชื่อมต่อฐานข้อมูลไม่สำเร็จ");
}
?>
