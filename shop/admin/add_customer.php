<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) header("Location: login.php");
include '../db.php';

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $fullname = $_POST['fullname'];
    $username = $_POST['username'];
    $password = md5($_POST['password']);
    $email = $_POST['email'];
    $phone = $_POST['phone'];

    // Kiểm tra tên đăng nhập đã tồn tại chưa
    $stmt_check = $conn->prepare("SELECT id FROM customers WHERE username = ?");
    $stmt_check->bind_param("s", $username);
    $stmt_check->execute();
    if ($stmt_check->get_result()->num_rows > 0) {
        $error = "Tên đăng nhập đã tồn tại!";
    } else {
        $stmt = $conn->prepare("INSERT INTO customers (username, password, fullname, email, phone) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $username, $password, $fullname, $email, $phone);
        
        if ($stmt->execute()) {
            header("Location: customers.php");
            exit();
        } else {
            $error = "Lỗi CSDL: " . $conn->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Thêm khách hàng</title>
    <style>
        body { font-family: sans-serif; padding: 20px; max-width: 600px; margin: auto; }
        input { width: 100%; padding: 10px; margin: 10px 0; box-sizing: border-box; }
        button { padding: 10px 20px; background: #28a745; color: white; border: none; cursor: pointer; }
        .error { color: red; margin-bottom: 10px; font-weight: bold; }
    </style>
</head>
<body>
    <h2>Thêm khách hàng mới</h2>
    <?php if ($error) echo "<div class='error'>$error</div>"; ?>
    <form method="POST">
        <label>Họ và tên:</label>
        <input type="text" name="fullname" required>
        
        <label>Tên đăng nhập:</label>
        <input type="text" name="username" required>
        
        <label>Mật khẩu:</label>
        <input type="password" name="password" required>
        
        <label>Email:</label>
        <input type="email" name="email">

        <label>Số điện thoại:</label>
        <input type="text" name="phone" required>
        
        <button type="submit">Lưu khách hàng</button>
        <a href="customers.php" style="margin-left: 10px; text-decoration: none; color: #333;">Hủy</a>
    </form>
</body>
</html>