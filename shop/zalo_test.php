<?php
ob_start();
session_start();
include 'db.php';

// Nếu không có đơn hàng tạm, quay về giỏ hàng
if (!isset($_SESSION['temp_order']) || empty($_SESSION['cart'])) {
    header("Location: cart.php");
    exit();
}

// Tính lại tổng tiền
$ids = implode(',', array_keys($_SESSION['cart']));
$sql = "SELECT * FROM products WHERE id IN ($ids)";
$result = $conn->query($sql);
$total_bill = 0;
while ($row = $result->fetch_assoc()) {
    $total_bill += $row['price'] * $_SESSION['cart'][$row['id']];
}

// Lấy phí ship từ session (do người dùng chọn ở trang trước)
$shipping_method = isset($_SESSION['temp_order']['shipping_method']) ? $_SESSION['temp_order']['shipping_method'] : 'normal';
$ship_fee = ($shipping_method == 'express') ? 50000 : 30000;
$final_total = $total_bill + $ship_fee;

// --- LOGIC MỚI: TẠO GIAO DỊCH ẢO ---
// 1. Tạo mã giao dịch ngẫu nhiên
$order_code = "ZALO_" . rand(10000, 99999);

// 2. Lưu vào database để theo dõi
$stmt = $conn->prepare("INSERT INTO transaction_logs (order_code, amount, status) VALUES (?, ?, 'pending')");
if ($stmt === false) {
    die("Lỗi Database: " . $conn->error . ". <br>Vui lòng chạy câu lệnh SQL tạo bảng 'transaction_logs' trong phpMyAdmin.");
}
$stmt->bind_param("si", $order_code, $final_total);
$stmt->execute();

// 3. Cấu hình IP Wifi (QUAN TRỌNG: Thay đổi số này theo máy của bạn)
// Mở CMD gõ "ipconfig" để xem dòng IPv4 Address. Ví dụ: 192.168.1.12
// Thử tự động lấy IP của máy trong mạng LAN
$server_ip = gethostbyname(gethostname());
 
// Nếu IP tự động lấy về là 127.0.0.1 (localhost), bạn cần sửa lại IP thủ công ở dòng dưới.
if ($server_ip == '127.0.0.1') {
    $server_ip = '172.16.70.77'; // <-- SỬA LẠI IP WIFI CỦA BẠN Ở ĐÂY (Tìm trong `ipconfig`)
}
// Nếu đang chạy localhost, link sẽ là: http://<IP_MAY_TINH>:8000/shop/pay_mobile.php...
$payment_url = "http://" . $server_ip . ":8000/pay_mobile.php?code=" . $order_code;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Thanh toán ZaloPay (Giả lập)</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f0f2f5; margin: 0; padding: 0; display: flex; flex-direction: column; align-items: center; min-height: 100vh; }
        
        /* Header giả lập */
        .header { width: 100%; background: #fff; padding: 15px 0; box-shadow: 0 1px 5px rgba(0,0,0,0.1); text-align: center; margin-bottom: 30px; }
        .header img { height: 40px; }

        /* Khung thanh toán */
        .payment-container { background: #fff; width: 100%; max-width: 450px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); overflow: hidden; }
        
        .top-banner { background: #0068ff; color: white; padding: 15px; text-align: center; font-size: 16px; font-weight: 500; }
        
        .content { padding: 30px 20px; text-align: center; }
        
        .merchant-name { color: #666; font-size: 14px; margin-bottom: 5px; }
        .order-id { color: #333; font-weight: bold; margin-bottom: 20px; font-size: 16px; }
        
        .amount-box { margin-bottom: 25px; }
        .amount-label { font-size: 14px; color: #666; }
        .amount-value { font-size: 32px; color: #0068ff; font-weight: bold; }
        
        .qr-frame { 
            border: 2px solid #0068ff; 
            display: inline-block; 
            padding: 10px; 
            border-radius: 12px; 
            position: relative;
            background: white;
        }
        .qr-code { width: 220px; height: 220px; display: block; }
        
        .scan-instruction { margin-top: 20px; font-size: 14px; color: #333; line-height: 1.5; }
        .scan-instruction b { color: #0068ff; }
        
        .timer-box { margin-top: 20px; background: #fff3cd; color: #856404; padding: 10px; border-radius: 5px; font-size: 14px; display: inline-block; }
        
        .actions { margin-top: 30px; border-top: 1px solid #eee; padding-top: 20px; display: flex; gap: 10px; justify-content: center; }
        .btn { padding: 10px 20px; border-radius: 5px; text-decoration: none; font-weight: bold; font-size: 14px; transition: 0.2s; }
        .btn-success { background: #0068ff; color: white; border: 1px solid #0068ff; }
        .btn-success:hover { background: #0054cc; }
        .btn-cancel { background: white; color: #666; border: 1px solid #ddd; }
        .btn-cancel:hover { background: #f9f9f9; color: #333; }

        .footer-note { margin-top: 20px; font-size: 12px; color: #999; text-align: center; padding-bottom: 20px; }

        /* Hiệu ứng Overlay thành công */
        .payment-overlay {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(255, 255, 255, 0.98);
            z-index: 9999;
            display: none; /* Ẩn mặc định */
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
        }
        
        /* Animation dấu tích */
        .checkmark-circle {
            width: 80px; height: 80px; position: relative; display: inline-block; vertical-align: top;
        }
        .checkmark-circle .background {
            width: 80px; height: 80px; border-radius: 50%; background: #2ecc71; position: absolute;
        }
        .checkmark-circle .checkmark {
            border-radius: 5px;
        }
        .checkmark-circle .checkmark.draw:after {
            animation-delay: 100ms;
            animation-duration: 1s;
            animation-timing-function: ease;
            animation-name: checkmark;
            transform: scaleX(-1) rotate(135deg);
            animation-fill-mode: forwards;
        }
        .checkmark-circle .checkmark:after {
            opacity: 1; height: 40px; width: 20px; transform-origin: left top;
            border-right: 10px solid white; border-top: 10px solid white;
            content: ''; left: 15px; top: 40px; position: absolute;
        }
        @keyframes checkmark {
            0% { height: 0; width: 0; opacity: 1; }
            20% { height: 0; width: 20px; opacity: 1; }
            40% { height: 40px; width: 20px; opacity: 1; }
            100% { height: 40px; width: 20px; opacity: 1; }
        }

        .processing-spinner {
            border: 5px solid #f3f3f3; border-top: 5px solid #0068ff; border-radius: 50%;
            width: 50px; height: 50px; animation: spin 1s linear infinite; margin: 0 auto 20px auto;
        }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }

        .status-text { font-size: 20px; font-weight: bold; color: #333; margin-top: 20px; }
    </style>
</head>
<body>
    <!-- Hiển thị IP để debug -->
    <div style="background: #333; color: #fff; width: 100%; text-align: center; padding: 5px; font-size: 12px;">
        Server IP: <b><?= $server_ip ?></b> (Nếu điện thoại không load được, hãy kiểm tra lại IP này)
    </div>

    <!-- Header giống ZaloPay thật -->
    <div class="header">
        <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/9/91/Icon_of_Zalo.svg/1024px-Icon_of_Zalo.svg.png" alt="Zalo Logo">
    </div>

    <div class="payment-container">
        <div class="top-banner">
            Cổng thanh toán ZaloPay
        </div>
        
        <div class="content">
            <div class="merchant-name">Đơn vị chấp nhận thanh toán</div>
            <div class="order-id">TNM RACING SHOP</div>
            
            <div class="amount-box">
                <div class="amount-label">Số tiền thanh toán</div>
                <div class="amount-value"><?= number_format($final_total, 0, ',', '.') ?> đ</div>
            </div>

            <div class="qr-frame">
                <!-- Tạo QR Code trỏ về link thanh toán nội bộ -->
                <img src="https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=<?= urlencode($payment_url) ?>" class="qr-code" alt="QR Code">
            </div>

            <p class="scan-instruction">Mở ứng dụng <b>ZaloPay</b> hoặc <b>Zalo</b><br>để quét mã QR thanh toán</p>

            <div class="timer-box">Đơn hàng hết hạn sau: <span id="countdown">15:00</span></div>

            <div class="actions">
                <a href="cart.php" class="btn btn-cancel">Hủy bỏ</a>
                <a href="#" onclick="manualCheck(event)" class="btn btn-success">Tôi đã thanh toán trên điện thoại</a>
            </div>
        </div>
    </div>
    
    <div class="footer-note">
        Powered by <b>ZaloPay</b>. Bảo mật thanh toán chuẩn quốc tế PCI DSS.
    </div>

    <!-- Màn hình xử lý & thành công -->
    <div id="paymentOverlay" class="payment-overlay">
        <!-- Trạng thái 1: Đang xử lý -->
        <div id="processingState">
            <div class="processing-spinner"></div>
            <div class="status-text">Đang xử lý giao dịch...</div>
            <p style="color: #666;">Vui lòng không tắt trình duyệt</p>
        </div>

        <!-- Trạng thái 2: Thành công -->
        <div id="successState" style="display: none;">
            <div class="checkmark-circle">
                <div class="background"></div>
                <div class="checkmark draw"></div>
            </div>
            <div class="status-text" style="color: #2ecc71;">Thanh toán thành công!</div>
            <p style="color: #666;">Đang chuyển hướng về cửa hàng...</p>
        </div>
    </div>

    <script>
        let time = 900;
        setInterval(() => {
            if(time > 0) {
                time--;
                let m = Math.floor(time / 60);
                let s = time % 60;
                document.getElementById('countdown').innerText = `${m}:${s < 10 ? '0'+s : s}`;
            }
        }, 1000);

        // --- KHÔNG TỰ ĐỘNG KIỂM TRA NỮA ĐỂ TRÁNH LAG ---
        // Thay vào đó dùng nút bấm thủ công
        function manualCheck(e) {
            e.preventDefault();
            const btn = e.target;
            btn.innerText = "Đang kiểm tra...";
            
            fetch('check_status.php?code=<?= $order_code ?>')
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'success') {
                        autoSuccess(); // Chạy hiệu ứng thành công
                    } else {
                        btn.innerText = "Chưa thấy thanh toán. Thử lại?";
                        setTimeout(() => { btn.innerText = "Tôi đã thanh toán trên điện thoại"; }, 2000);
                    }
                });
        }

        function autoSuccess() {
            const overlay = document.getElementById('paymentOverlay');
            const success = document.getElementById('successState');
            overlay.style.display = 'flex';
            document.getElementById('processingState').style.display = 'none';
            success.style.display = 'block';
            setTimeout(() => { window.location.href = 'cart.php?zalo_success=1'; }, 2000);
        }
    </script>
</body>
</html>