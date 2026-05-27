<?php
session_start();
include("../config/db.php");

$start = isset($_GET['start']) ? $_GET['start'] : date('Y-m-01');
$end   = isset($_GET['end'])   ? $_GET['end']   : date('Y-m-d');

header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=booking_report_" . $start . "_" . $end . ".xls");
header("Pragma: no-cache");
echo "\xEF\xBB\xBF"; // UTF-8 BOM

$result = mysqli_query($conn, "
    SELECT b.booking_code, b.booking_status,
           b.start_date, b.end_date, b.created_at, b.phone,
           w.warehouse_name, w.price AS wh_price,
           u.name AS user_name
    FROM bookings b
    JOIN warehouses w ON b.warehouse_id = w.warehouse_id
    JOIN users u      ON b.user_id      = u.user_id
    WHERE b.start_date BETWEEN '$start' AND '$end'
    ORDER BY b.created_at DESC
");

$rows = mysqli_fetch_all($result, MYSQLI_ASSOC);

// Header row
echo "รายงานการจอง Commercial Estate\t\t\t\t\t\t\t\n";
echo "ช่วงเวลา: $start ถึง $end\t\t\t\t\t\t\t\n";
echo "\n";
echo "#\tรหัสจอง\tผู้จอง\tเบอร์โทร\tโกดัง\tวันเริ่ม\tวันสิ้นสุด\tราคา/เดือน\tสถานะ\n";

$i = 1;
foreach($rows as $r){
    $status_map = [
        'รออนุมัติ'    => 'รออนุมัติ',
        'อนุมัติ'      => 'อนุมัติแล้ว',
        'ทำสัญญาแล้ว' => 'ทำสัญญาแล้ว',
        'ยกเลิก'       => 'ยกเลิก',
    ];
    $st = $status_map[$r['booking_status']] ?? $r['booking_status'];
    echo $i . "\t"
       . ($r['booking_code'] ?? '-') . "\t"
       . $r['user_name'] . "\t"
       . ($r['phone'] ?? '-') . "\t"
       . $r['warehouse_name'] . "\t"
       . ($r['start_date'] ?? '-') . "\t"
       . ($r['end_date'] ?? '-') . "\t"
       . $r['wh_price'] . "\t"
       . $st . "\n";
    $i++;
}

// Summary row
echo "\n";
echo "รวมทั้งหมด\t" . count($rows) . " รายการ\n";