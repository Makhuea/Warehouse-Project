<?php
include("../config/db.php");

$id = $_GET['id'];

mysqli_query($conn,"DELETE FROM warehouses WHERE warehouse_id='$id'");

header("Location: dashboard.php");
?>
