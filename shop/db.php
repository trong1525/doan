<?php
$servername = "127.0.0.1"; // Dùng IP này nhanh hơn localhost trên Windows
$username = "root";
$password = ""; // Mặc định XAMPP không có mật khẩu
$dbname = "birace_clone";

// Tạo kết nối
$conn = new mysqli($servername, $username, $password, $dbname);

// Kiểm tra kết nối
if ($conn->connect_error) {
    die("Kết nối thất bại: " . $conn->connect_error);
}
// Thiết lập font chữ tiếng Việt
$conn->set_charset("utf8");