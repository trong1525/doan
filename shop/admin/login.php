<?php
session_start();
include '../db.php'; // Kết nối CSDL từ thư mục cha

// Xử lý đăng xuất
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: login.php");
    exit();
}

// Nếu đã đăng nhập rồi thì chuyển thẳng vào dashboard
if (isset($_SESSION['admin_logged_in'])) {
    header("Location: dashboard.php");
    exit();
}

$error = "";

if (isset($_SERVER["REQUEST_METHOD"]) && $_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = md5($_POST['password']); // Mã hóa mật khẩu nhập vào để so sánh

    // Sử dụng Prepared Statement để chống SQL Injection
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? AND password = ?");
    $stmt->bind_param("ss", $username, $password);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $_SESSION['admin_logged_in'] = true;
        header("Location: dashboard.php");
        exit();
    } else {
        $error = "Sai tên đăng nhập hoặc mật khẩu!";
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Đăng nhập - Shop Đồ Chơi Xe</title>
    <style>
        body { font-family: sans-serif; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; overflow: hidden; }
        
        /* CSS cho Video nền */
        #bg-video {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1; /* Đẩy video xuống dưới cùng */
            object-fit: cover;
        }

        .login-box { 
            background: rgba(255, 255, 255, 0.85); /* Nền trắng trong suốt 85% */
            padding: 30px; border-radius: 8px; 
            box-shadow: 0 5px 25px rgba(0,0,0,0.5); 
            width: 300px; 
            backdrop-filter: blur(5px); /* Hiệu ứng làm mờ video phía sau khung */
        }
        input { width: 100%; padding: 10px; margin: 10px 0; box-sizing: border-box; }
        button { width: 100%; padding: 10px; background: #333; color: white; border: none; cursor: pointer; }
        .error { color: red; font-size: 14px; text-align: center; }
    </style>
</head>
<body>
    <!-- Video nền (Thay link src bằng video của bạn) -->
    <video autoplay muted loop id="bg-video">
        <source src="login.mp4" type="video/mp4">
    </video>

    <div class="login-box">
        <h2 style="text-align:center">Shop Đồ Chơi Xe</h2>
        <?php if($error) echo "<p class='error'>$error</p>"; ?>
        <form method="POST">
            <input type="text" name="username" placeholder="Username" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit">Đăng nhập</button>
        </form>
    </div>
</body>
</html>
