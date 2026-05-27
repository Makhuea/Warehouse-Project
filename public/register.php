<?php
session_start();
include("../config/db.php");

if(isset($_POST['register'])){

    $name     = mysqli_real_escape_string($conn, trim($_POST['name']));
    $email    = mysqli_real_escape_string($conn, trim($_POST['email']));
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    // เช็ค email ซ้ำ
    $check = mysqli_query($conn, "SELECT user_id FROM users WHERE email='$email'");
    if(mysqli_num_rows($check) > 0){
        $_SESSION['register_error'] = "อีเมลนี้ถูกใช้งานแล้ว";
        header("Location: index.php");
        exit();
    }

    // INSERT — role เป็น 'user' ให้ตรงกับ schema และ login.php
    $sql = "INSERT INTO users(name, email, password, role)
            VALUES('$name', '$email', '$password', 'user')";

    if(mysqli_query($conn, $sql)){
        $user_id   = mysqli_insert_id($conn);
        $user_code = "USER" . str_pad($user_id, 3, "0", STR_PAD_LEFT);

        mysqli_query($conn,
            "UPDATE users SET user_code='$user_code' WHERE user_id='$user_id'"
        );

        // ดึงข้อมูล user ที่เพิ่งสมัคร
        $user = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT * FROM users WHERE user_id='$user_id'"
        ));

        // ใช้ session key เดียวกับ login.php
        $_SESSION['user_id']   = $user['user_id'];
        $_SESSION['name']      = $user['name'];
        $_SESSION['role']      = $user['role'];

        $_SESSION['register_success'] = "สมัครสมาชิกสำเร็จ ยินดีต้อนรับคุณ " . htmlspecialchars($name);

        header("Location: index.php");
        exit();
    } else {
        $_SESSION['register_error'] = "เกิดข้อผิดพลาด กรุณาลองใหม่อีกครั้ง";
        header("Location: index.php");
        exit();
    }
}
?>