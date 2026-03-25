<?php
include 'db.php';

$code = isset($_GET['code']) ? $_GET['code'] : '';
$success = false;

// Lấy thông tin đơn hàng
$stmt = $conn->prepare("SELECT * FROM transaction_logs WHERE order_code = ?");
$stmt->bind_param("s", $code);
$stmt->execute();
$result = $stmt->get_result();
$order = $result->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && $order) {
    // Cập nhật trạng thái thành công
    $stmt = $conn->prepare("UPDATE transaction_logs SET status = 'success' WHERE order_code = ?");
    $stmt->bind_param("s", $code);
    $stmt->execute();
    $success = true;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thanh toán</title>
</head>
<body style="font-family: sans-serif; padding: 20px; text-align: center;">
        <?php if ($success): ?>
            <h1 style="color: green; font-size: 40px;">ĐÃ THANH TOÁN!</h1>
            <p>Bạn có thể tắt màn hình này.</p>
        <?php elseif ($order): ?>
            <!-- Giao diện siêu đơn giản để load cực nhanh -->
            <h3>TNM RACING SHOP</h3>
            
            <div style="font-size: 40px; font-weight: bold; color: blue; margin: 20px 0;">
                <?= number_format($order['amount'], 0, ',', '.') ?> đ
            </div>

            <p>Mã đơn: <b><?= $order['order_code'] ?></b></p>

            <form method="POST" onsubmit="this.querySelector('button').innerText='ĐANG XỬ LÝ...'; this.querySelector('button').style.opacity='0.7';">
                <button type="submit" style="
                    background: blue; 
                    color: white; 
                    font-size: 24px; 
                    padding: 20px; 
                    width: 100%; 
                    border: none; 
                    border-radius: 10px; 
                    cursor: pointer;
                    margin-top: 20px;">
                    XÁC NHẬN NGAY
                </button>
            </form>
        <?php else: ?>
            <h1>Lỗi đơn hàng</h1>
        <?php endif; ?>
</body>
</html>