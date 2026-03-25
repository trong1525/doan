<?php
ob_start(); // Bắt đầu buffer để tránh lỗi header
session_start();
include 'db.php';

// Nếu không có đơn hàng tạm, quay về giỏ hàng
if (!isset($_SESSION['temp_order']) || empty($_SESSION['cart'])) {
    header("Location: cart.php");
    exit();
}

// Tính lại tổng tiền để hiển thị
$ids = implode(',', array_keys($_SESSION['cart']));
$sql = "SELECT * FROM products WHERE id IN ($ids)";
$result = $conn->query($sql);
$total_bill = 0;
while ($row = $result->fetch_assoc()) {
    $total_bill += $row['price'] * $_SESSION['cart'][$row['id']];
}
$ship_fee = 30000;
$final_total = $total_bill + $ship_fee;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Cổng thanh toán MoMo (Giả lập)</title>
    <style>
        body { font-family: sans-serif; background-color: #a50064; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .momo-box { background: white; padding: 30px; border-radius: 20px; width: 350px; text-align: center; box-shadow: 0 10px 25px rgba(0,0,0,0.2); }
        .logo { width: 80px; margin-bottom: 20px; }
        .amount { font-size: 28px; font-weight: bold; color: #a50064; margin: 10px 0; }
        .qr-code { width: 200px; margin: 10px 0; border: 1px solid #ddd; padding: 10px; border-radius: 10px; }
        .btn { display: block; width: 100%; padding: 15px; margin: 10px 0; border: none; border-radius: 8px; font-size: 16px; cursor: pointer; font-weight: bold; text-decoration: none; transition: 0.3s; }
        .btn-confirm { background-color: #a50064; color: white; box-shadow: 0 4px 10px rgba(165, 0, 100, 0.3); }
        .btn-confirm:hover { background-color: #80004d; }
        .btn-cancel { background-color: #f0f0f0; color: #333; }
        .timer { color: #666; font-size: 14px; margin-bottom: 20px; }
        .sandbox-badge { background: #ffeb3b; color: #333; padding: 5px 10px; border-radius: 15px; font-size: 12px; font-weight: bold; display: inline-block; margin-bottom: 15px; }
    </style>
</head>
<body>
    <div class="momo-box">
        <img src="https://upload.wikimedia.org/wikipedia/vi/f/fe/MoMo_Logo.png" class="logo" alt="MoMo">
        <br>
        <span class="sandbox-badge">MÔI TRƯỜNG GIẢ LẬP (SANDBOX)</span>
        
        <p style="margin: 5px 0;">Số tiền thanh toán:</p>
        <div class="amount"><?= number_format($final_total) ?> đ</div>
        
        <!-- Mã QR giả (Chỉ để hiển thị cho giống thật) -->
        <img src="https://img.vietqr.io/image/MB-0000000000-compact.png?amount=<?= $final_total ?>&addInfo=MOMO_SANDBOX" class="qr-code">
        
        <div class="timer">Giao dịch hết hạn sau: <span id="countdown">10:00</span></div>

        <a href="cart.php?momo_status=success" class="btn btn-confirm">XÁC NHẬN THANH TOÁN THÀNH CÔNG</a>
        <a href="cart.php" class="btn btn-cancel">Hủy giao dịch</a>
    </div>

    <script>
        let time = 600;
        setInterval(() => {
            if(time > 0) {
                time--;
                let m = Math.floor(time / 60);
                let s = time % 60;
                document.getElementById('countdown').innerText = `${m}:${s < 10 ? '0'+s : s}`;
            }
        }, 1000);
    </script>
</body>
</html>