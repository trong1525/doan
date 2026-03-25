<?php
session_start();
include 'db.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = md5($_POST['password']);
    $fullname = trim($_POST['fullname']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);

    $stmt = $conn->prepare("SELECT id FROM customers WHERE username = ?");
    if ($stmt) {
        $stmt->bind_param("s", $username);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $error = "Tên đăng nhập đã tồn tại!";
        } else {
            $stmt_insert = $conn->prepare("INSERT INTO customers (username, password, fullname, email, phone) VALUES (?, ?, ?, ?, ?)");
            $stmt_insert->bind_param("sssss", $username, $password, $fullname, $email, $phone);
            if ($stmt_insert->execute()) {
                $success = "Đăng ký thành công! Đang chuyển đến trang đăng nhập...";
                header("refresh:2;url=login.php");
            } else {
                $error = "Đã xảy ra lỗi khi đăng ký.";
            }
        }
    } else {
        $error = "Lỗi CSDL. Vui lòng tạo bảng customers.";
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Đăng ký - TNM RACING SHOP</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .auth-container { max-width: 450px; margin: 50px auto; background: white; padding: 40px 30px; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.08); }
        .auth-form input { width: 100%; padding: 12px 15px; margin-bottom: 15px; border: 1px solid #ddd; border-radius: 8px; box-sizing: border-box; font-family: inherit; }
        .auth-form input:focus { border-color: var(--primary-color); outline: none; box-shadow: 0 0 0 3px rgba(231,76,60,0.1); }
        .btn-auth { width: 100%; padding: 15px; background: var(--primary-color); color: white; border: none; border-radius: 8px; font-size: 16px; font-weight: bold; cursor: pointer; transition: 0.3s; margin-top: 10px; }
        .btn-auth:hover { background: var(--primary-dark); }
        .auth-links { text-align: center; margin-top: 20px; font-size: 14px; }
        .auth-links a { color: var(--primary-color); text-decoration: none; font-weight: 500; }
        .auth-links a:hover { text-decoration: underline; }
    </style>
</head>
<body style="background: var(--light-bg);">
    <div class="container">
        <div class="auth-container">
            <h2 style="text-align: center; margin-top: 0; margin-bottom: 20px; color: #333;">ĐĂNG KÝ TÀI KHOẢN</h2>
            
            <?php if ($error): ?>
                <div style="background: #fee2e2; color: #d32f2f; padding: 10px; border-radius: 8px; margin-bottom: 20px; text-align: center; font-size: 14px;">
                    <i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div style="background: #e8f5e9; color: #28a745; padding: 10px; border-radius: 8px; margin-bottom: 20px; text-align: center; font-size: 14px;">
                    <i class="fas fa-check-circle"></i> <?= $success ?></div>
            <?php endif; ?>

            <form method="POST" class="auth-form">
                <label style="font-weight: 600; margin-bottom: 5px; display: block; color: #555;">Họ và tên</label>
                <input type="text" name="fullname" required>
                <label style="font-weight: 600; margin-bottom: 5px; display: block; color: #555;">Tên đăng nhập</label>
                <input type="text" name="username" required>
                <label style="font-weight: 600; margin-bottom: 5px; display: block; color: #555;">Mật khẩu</label>
                <input type="password" name="password" required>
                <label style="font-weight: 600; margin-bottom: 5px; display: block; color: #555;">Email (Không bắt buộc)</label>
                <input type="email" name="email">
                <label style="font-weight: 600; margin-bottom: 5px; display: block; color: #555;">Số điện thoại</label>
                <input type="text" name="phone" required>
                
                <button type="submit" class="btn-auth">Đăng ký</button>
            </form>
            <div class="auth-links">Đã có tài khoản? <a href="login.php">Đăng nhập ngay</a></div>
        </div>
    </div>
</body>
</html>