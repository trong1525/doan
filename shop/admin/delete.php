<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) header("Location: login.php");
include '../db.php';

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    
    // Xóa an toàn với Prepared Statement
    $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
}

header("Location: products.php");
exit();
?>
