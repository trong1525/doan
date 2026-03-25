<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) header("Location: login.php");
include 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST['name'];
    $price = $_POST['price'];
    $image = $_POST['image']; // Nhập link ảnh (URL)
    $desc = $_POST['description'];

    $stmt = $conn->prepare("INSERT INTO products (name, price, image, description) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("sdss", $name, $price, $image, $desc);
    
    if ($stmt->execute()) {
        header("Location: dashboard.php");
    } else {
        echo "Lỗi: " . ($conn ? $conn->error : "Không thể kết nối cơ sở dữ liệu");
    }
}
?>


<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Thêm sản phẩm</title>
    <style>
        body { font-family: sans-serif; padding: 20px; max-width: 600px; margin: auto; }
        input, textarea { width: 100%; padding: 10px; margin: 10px 0; box-sizing: border-box; }
        button { padding: 10px 20px; background: #28a745; color: white; border: none; cursor: pointer; }
    </style>
</head>
<body>
    <h2>Thêm sản phẩm mới</h2>
    <form method="POST">
        <label>Tên sản phẩm:</label>
        <input type="text" name="name" required>
        
        <label>Giá (VNĐ):</label>
        <input type="number" name="price" required>
        
        <label>Link hình ảnh (URL):</label>
        <input type="text" name="image" placeholder="https://..." required>
        
        <label>Mô tả:</label>
        <textarea name="description" rows="5"></textarea>
        
        <button type="submit">Lưu sản phẩm</button>
        <a href="dashboard.php">Hủy</a>
    </form>
</body>
</html>
