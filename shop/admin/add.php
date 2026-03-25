<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) header("Location: login.php");
include '../db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST['name'];
    $category = $_POST['category']; // Nhận dữ liệu danh mục
    $price = str_replace('.', '', $_POST['price']); // Xóa dấu chấm để lưu vào database (VD: 10.000.000 -> 10000000)
    $desc = $_POST['description'];

    // Xử lý Upload ảnh
    $image = "";
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $target_dir = "../uploads/"; // Thư mục lưu ảnh (nằm ngoài thư mục admin)
        // Tạo thư mục nếu chưa có
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        $file_name = time() . "_" . basename($_FILES["image"]["name"]); // Thêm thời gian để tránh trùng tên
        $target_file = $target_dir . $file_name;
        
        if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
            $image = "uploads/" . $file_name; // Lưu đường dẫn tương đối vào DB
        }
    }

    $stmt = $conn->prepare("INSERT INTO products (name, category, price, image, description) VALUES (?, ?, ?, ?, ?)");
    if ($stmt === false) {
        die("Lỗi SQL (Prepare failed): " . $conn->error);
    }
    $stmt->bind_param("ssdss", $name, $category, $price, $image, $desc);
    
    if ($stmt->execute()) {
        header("Location: products.php");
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
    <form method="POST" enctype="multipart/form-data">
        <label>Tên sản phẩm:</label>
        <input type="text" name="name" required>
        
        <label>Danh mục:</label>
        <select name="category" style="width: 100%; padding: 10px; margin: 10px 0;" required>
            <option value="Đĩa">Đĩa</option>
            <option value="Mâm">Mâm</option>
            <option value="Pô">Pô</option>
            <option value="Phuộc">Phuộc</option>
            <option value="Khác">Khác</option>
        </select>

        <label>Giá (VNĐ):</label>
        <input type="text" name="price" id="priceInput" placeholder="Ví dụ: 10.000.000" required>
        
        <label>Hình ảnh sản phẩm:</label>
        <input type="file" name="image" required>
        
        <label>Mô tả:</label>
        <textarea name="description" rows="5"></textarea>
        
        <button type="submit">Lưu sản phẩm</button>
        <a href="products.php">Hủy</a>
    </form>

    <script>
        // Script tự động thêm dấu chấm phân cách hàng nghìn khi nhập
        document.getElementById('priceInput').addEventListener('input', function(e) {
            let value = e.target.value;
            value = value.replace(/\D/g, ""); // Xóa các ký tự không phải là số
            value = value.replace(/\B(?=(\d{3})+(?!\d))/g, "."); // Thêm dấu chấm
            e.target.value = value;
        });
    </script>
</body>
</html>
