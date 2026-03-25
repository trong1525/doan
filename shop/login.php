<?php
session_start();
include 'db.php';

// Nếu đã đăng nhập thì về trang chủ
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = md5($_POST['password']);

    $stmt = $conn->prepare("SELECT * FROM customers WHERE username = ? AND password = ?");
    if ($stmt) {
        $stmt->bind_param("ss", $username, $password);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['fullname'];
            $_SESSION['user_phone'] = $user['phone']; // Có thể dùng điền tự động giỏ hàng sau này
            header("Location: index.php");
            exit();
        } else {
            $error = "Sai tên đăng nhập hoặc mật khẩu!";
        }
    } else {
        $error = "Lỗi truy vấn. Vui lòng kiểm tra lại CSDL.";
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Đăng nhập - TNM RACING SHOP</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .auth-container { max-width: 400px; margin: 80px auto; background: white; padding: 40px 30px; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.08); }
        .auth-form input { width: 100%; padding: 12px 15px; margin-bottom: 20px; border: 1px solid #ddd; border-radius: 8px; box-sizing: border-box; font-family: inherit; }
        .auth-form input:focus { border-color: var(--primary-color); outline: none; box-shadow: 0 0 0 3px rgba(231,76,60,0.1); }
        .btn-auth { width: 100%; padding: 15px; background: var(--primary-color); color: white; border: none; border-radius: 8px; font-size: 16px; font-weight: bold; cursor: pointer; transition: 0.3s; }
        .btn-auth:hover { background: var(--primary-dark); }
        .auth-links { text-align: center; margin-top: 20px; font-size: 14px; }
        .auth-links a { color: var(--primary-color); text-decoration: none; font-weight: 500; }
        .auth-links a:hover { text-decoration: underline; }
    </style>
</head>
<body style="background: var(--light-bg);">
    <div class="container">
        <div class="auth-container">
            <h2 style="text-align: center; margin-top: 0; margin-bottom: 30px; color: #333;">ĐĂNG NHẬP</h2>
            <?php if ($error): ?>
                <div style="background: #fee2e2; color: #d32f2f; padding: 10px; border-radius: 8px; margin-bottom: 20px; text-align: center; font-size: 14px;">
                    <i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
            <?php endif; ?>
            <form method="POST" class="auth-form">
                <label style="font-weight: 600; margin-bottom: 5px; display: block; color: #555;">Tên đăng nhập</label>
                <input type="text" name="username" required>
                <label style="font-weight: 600; margin-bottom: 5px; display: block; color: #555;">Mật khẩu</label>
                <input type="password" name="password" required>
                <button type="submit" class="btn-auth">Đăng nhập</button>
            </form>
            <div class="auth-links">Chưa có tài khoản? <a href="register.php">Đăng ký ngay</a></div>
        </div>
    </div>
</body>
</html>