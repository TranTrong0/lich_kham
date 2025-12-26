<?php
// Kiểm tra session ở đây để đảm bảo mọi trang include header đều được bảo vệ
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hệ Thống Quản Lý Phòng Khám</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>