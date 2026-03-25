<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) header("Location: login.php");
include '../db.php';

// Lấy ID sản phẩm cần sửa
if (!isset($_GET['id'])) {
    header("Location: products.php");
    exit();
}
$id = intval($_GET['id']);

// Lấy dữ liệu cũ của sản phẩm
$sql = "SELECT * FROM products WHERE id = $id";
$result = $conn->query($sql);
if ($result->num_rows == 0) {
    die("Sản phẩm không tồn tại.");
}
$row = $result->fetch_assoc();

// Xử lý khi bấm nút Lưu
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST['name'];
    $category = $_POST['category'];
    $price = str_replace('.', '', $_POST['price']); // Xóa dấu chấm
    $desc = $_POST['description'];
    $image = $_POST['current_image']; // Mặc định giữ ảnh cũ

    // Nếu có chọn ảnh mới thì upload và thay thế
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $target_dir = "../uploads/";
        if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);
        
        $file_name = time() . "_" . basename($_FILES["image"]["name"]);
        $target_file = $target_dir . $file_name;
        
        if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
            $image = "uploads/" . $file_name;
        }
    }

    // Cập nhật vào database
    $stmt = $conn->prepare("UPDATE products SET name=?, category=?, price=?, image=?, description=? WHERE id=?");
    $stmt->bind_param("ssdssi", $name, $category, $price, $image, $desc, $id);
    
    if ($stmt->execute()) {
        header("Location: products.php");
        exit();
    } else {
        echo "Lỗi: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Sửa sản phẩm</title>
    <style>
        body { font-family: sans-serif; padding: 20px; max-width: 600px; margin: auto; }
        input, textarea, select { width: 100%; padding: 10px; margin: 10px 0; box-sizing: border-box; }
        button { padding: 10px 20px; background: #007bff; color: white; border: none; cursor: pointer; }
        img { margin-top: 10px; border: 1px solid #ddd; padding: 5px; }
    </style>
</head>
<body>
    <h2>Sửa sản phẩm</h2>
    <form method="POST" enctype="multipart/form-data">
        <label>Tên sản phẩm:</label>
        <input type="text" name="name" value="<?= htmlspecialchars($row['name']) ?>" required>
        
        <label>Danh mục:</label>
        <select name="category" required>
            <option value="Đĩa" <?= $row['category'] == 'Đĩa' ? 'selected' : '' ?>>Đĩa</option>
            <option value="Mâm" <?= $row['category'] == 'Mâm' ? 'selected' : '' ?>>Mâm</option>
            <option value="Pô" <?= $row['category'] == 'Pô' ? 'selected' : '' ?>>Pô</option>
            <option value="Phuộc" <?= $row['category'] == 'Phuộc' ? 'selected' : '' ?>>Phuộc</option>
            <option value="Khác" <?= $row['category'] == 'Khác' ? 'selected' : '' ?>>Khác</option>
        </select>

        <label>Giá (VNĐ):</label>
        <input type="text" name="price" id="priceInput" value="<?= number_format($row['price'], 0, '.', '.') ?>" required>
        
        <label>Hình ảnh hiện tại:</label><br>
        <img src="<?= strpos($row['image'], 'http') === false ? '../' . $row['image'] : $row['image'] ?>" width="100"><br>
        <input type="hidden" name="current_image" value="<?= $row['image'] ?>">
        <label>Chọn ảnh mới (nếu muốn thay đổi):</label>
        <input type="file" name="image">
        
        <label>Mô tả:</label>
        <textarea name="description" rows="5"><?= htmlspecialchars($row['description']) ?></textarea>
        
        <button type="submit">Cập nhật</button>
        <a href="products.php" style="margin-left: 10px; text-decoration: none; color: #333;">Hủy</a>
    </form>

    <script>
        document.getElementById('priceInput').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, "").replace(/\B(?=(\d{3})+(?!\d))/g, ".");
            e.target.value = value;
        });
    </script>
</body>
</html>