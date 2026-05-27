<?php
include("../config/db.php");

$type = isset($_GET['type']) ? $_GET['type'] : 'daily';

if($type === 'daily'){
    $sql = "
        SELECT DATE(created_at) as date, COUNT(*) as total
        FROM bookings
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY DATE(created_at)
        ORDER BY date ASC
    ";
} else {
    $sql = "
        SELECT DATE_FORMAT(created_at,'%Y-%m') as date, COUNT(*) as total
        FROM bookings
        GROUP BY DATE_FORMAT(created_at,'%Y-%m')
        ORDER BY date ASC
    ";
}

$result = mysqli_query($conn, $sql);
$data = mysqli_fetch_all($result, MYSQLI_ASSOC);

header('Content-Type: application/json');
echo json_encode($data);