<?php
session_start();
include 'db.php';

$action = isset($_GET['action']) ? $_GET['action'] : '';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Khởi tạo giỏ hàng nếu chưa có
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if ($action == 'add' && $id > 0) {
    // Thêm sản phẩm: Nếu có rồi thì tăng số lượng, chưa có thì set = 1
    if (isset($_SESSION['cart'][$id])) {
        $_SESSION['cart'][$id]++;
    } else {
        $_SESSION['cart'][$id] = 1;
    }
    
    // Quay lại trang trước đó thay vì chuyển hướng vào giỏ hàng
    if (isset($_SERVER['HTTP_REFERER'])) {
        header("Location: " . $_SERVER['HTTP_REFERER']);
    } else {
        header("Location: index.php");
    }
    exit();
}

if ($action == 'update' && $id > 0) {
    $type = isset($_GET['type']) ? $_GET['type'] : '';
    if ($type == 'incr') {
        $_SESSION['cart'][$id]++;
    } elseif ($type == 'decr') {
        $_SESSION['cart'][$id]--;
        if ($_SESSION['cart'][$id] <= 0) {
            unset($_SESSION['cart'][$id]);
        }
    }
    header("Location: cart.php");
    exit();
}

if ($action == 'delete' && $id > 0) {
    if (isset($_SESSION['cart'][$id])) {
        unset($_SESSION['cart'][$id]);
    }
    header("Location: cart.php");
    exit();
}

if ($action == 'clear') {
    unset($_SESSION['cart']);
    header("Location: index.php");
    exit();
}

header("Location: index.php");
?>