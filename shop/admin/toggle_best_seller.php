<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit();
}

include '../db.php';

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    // Đảo ngược trạng thái: Nếu đang là 0 thì thành 1, đang 1 thì thành 0
    $sql = "UPDATE products SET is_best_seller = !is_best_seller WHERE id = $id";
    $conn->query($sql);
}

header("Location: products.php");
exit();
?>