<?php
include("../config/db.php");

if(isset($_POST['save'])){

    $name = $_POST['warehouse_name'];
    $price = $_POST['price'];

    // 1️⃣ บันทึกข้อมูลโกดัง
    mysqli_query($conn,
        "INSERT INTO warehouses (warehouse_name, price)
         VALUES ('$name','$price')");

    $warehouse_id = mysqli_insert_id($conn);

    // 2️⃣ อัปโหลดหลายรูป
    $files = $_FILES['images'];

    for($i=0; $i < count($files['name']); $i++){

        if($files['name'][$i] != ""){

            $image_name = time().'_'.$files['name'][$i];
            $tmp = $files['tmp_name'][$i];

            move_uploaded_file(
                $tmp, 
                "../assets/uploads/".$image_name
            );

            mysqli_query($conn,
                "INSERT INTO warehouse_images 
                 (warehouse_id, image_name)
                 VALUES 
                 ('$warehouse_id','$image_name')");
        }
    }

    header("Location: dashboard.php");
}
?>
