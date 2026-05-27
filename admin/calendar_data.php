<?php
include("../config/db.php");

$sql = "
    SELECT b.booking_status, b.start_date, b.end_date,
           w.warehouse_name,
           u.name AS user_name
    FROM bookings b
    JOIN warehouses w ON b.warehouse_id = w.warehouse_id
    JOIN users u      ON b.user_id      = u.user_id
    WHERE b.booking_status IN ('อนุมัติ','ทำสัญญาแล้ว','รออนุมัติ')
";

$result = mysqli_query($conn, $sql);
$events = [];

while($row = mysqli_fetch_assoc($result)){
    $color = '#f4b860';
    $textColor = '#0f172a';
    if($row['booking_status'] === 'อนุมัติ'){
        $color = '#16a34a'; $textColor = '#fff';
    } elseif($row['booking_status'] === 'ทำสัญญาแล้ว'){
        $color = '#0f172a'; $textColor = '#f4b860';
    } elseif($row['booking_status'] === 'รออนุมัติ'){
        $color = '#d97706'; $textColor = '#fff';
    }

    $events[] = [
        'title'           => $row['warehouse_name'] . ' (' . $row['user_name'] . ')',
        'start'           => $row['start_date'],
        'end'             => $row['end_date'],
        'backgroundColor' => $color,
        'borderColor'     => $color,
        'textColor'       => $textColor,
    ];
}

header('Content-Type: application/json');
echo json_encode($events);