<?php
session_start();
require_once 'config/db.php';

$error = '';

// 1. Nếu đã đăng nhập thì chuyển vào trang chủ luôn
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// 2. Xử lý khi bấm nút Đăng nhập
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $input_username = $_POST['username'];
    $input_password = $_POST['password'];

    try {
        $sql = "SELECT u.user_id, u.username, u.password_hash, u.full_name, r.role_name 
                FROM Users u
                JOIN User_Roles ur ON u.user_id = ur.user_id
                JOIN Roles r ON ur.role_id = r.role_id
                WHERE u.username = ?";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute([$input_username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            // Kiểm tra mật khẩu (Hiện tại là so sánh trực tiếp)
            if ($input_password == $user['password_hash']) { 
                // Lưu session
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['role'] = $user['role_name'];
                
                header("Location: index.php");
                exit();
            } else {
                $error = "Mật khẩu không đúng!";
            }
        } else {
            $error = "Tài khoản không tồn tại!";
        }
    } catch (PDOException $e) {
        $error = "Lỗi kết nối: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng Nhập - Phòng Khám</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-body">
    <div class="login-card">
        <div style="font-size: 40px; margin-bottom: 10px; text-align: center;">🏥</div>
        <h2 style="text-align: center;">Đăng Nhập</h2>
        
        <?php if ($error): ?>
            <div class="error-msg show" style="color: red; background: #f8d7da; padding: 10px; margin-bottom: 15px; border-radius: 5px; text-align: center;">
                <?= $error ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <input type="text" name="username" required placeholder="Tên đăng nhập" class="form-control">
            <input type="password" name="password" required placeholder="Mật khẩu" class="form-control">
            <button type="submit" class="btn-login">Truy cập hệ thống</button>
        </form>
    </div>
</body>
</html>