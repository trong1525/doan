<?php
session_start();
include 'db.php';

// Nhúng thư viện PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require __DIR__ . '/PHPMailer/src/Exception.php';
require __DIR__ . '/PHPMailer/src/PHPMailer.php';
require __DIR__ . '/PHPMailer/src/SMTP.php';

$order_success = false;
$order_id = null;

// --- PHẦN 1: XỬ LÝ KHI THANH TOÁN ZALO THÀNH CÔNG TRẢ VỀ ---
if (isset($_GET['zalo_success']) && isset($_SESSION['temp_order'])) {
    // Lấy lại thông tin từ session đã lưu trước khi chuyển hướng
    $info = $_SESSION['temp_order'];
    $name = $info['name'];
    $phone = $info['phone'];
    $email = $info['email'];
    $address = $info['address'];
    $note = $info['note'];
    $payment_method = 'zalopay';
    $shipping_method = isset($info['shipping_method']) ? $info['shipping_method'] : 'normal';
    $ship_fee = ($shipping_method == 'express') ? 50000 : 30000;

    $total_bill = 0;
    if (!empty($_SESSION['cart'])) {
        $ids = implode(',', array_keys($_SESSION['cart']));
        $sql = "SELECT * FROM products WHERE id IN ($ids)";
        $result = $conn->query($sql);
        while ($row = $result->fetch_assoc()) {
            $qty = $_SESSION['cart'][$row['id']];
            $subtotal = $row['price'] * $qty;
            $total_bill += $subtotal;
        }
    }
    $final_total = $total_bill + $ship_fee;

    // --- LƯU VÀO DATABASE TRƯỚC ĐỂ LẤY MÃ ĐƠN HÀNG (ZaloPay Success) ---
    $stmt = $conn->prepare("INSERT INTO orders (customer_name, phone, email, address, note, total_money, payment_method) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssis", $name, $phone, $email, $address, $note, $final_total, $payment_method);
    $stmt->execute();
    $order_id = $conn->insert_id; // Lấy ID đơn hàng vừa tạo

    // Lưu chi tiết sản phẩm
    if (!empty($_SESSION['cart'])) {
        $ids = implode(',', array_keys($_SESSION['cart']));
        $sql = "SELECT * FROM products WHERE id IN ($ids)";
        $result = $conn->query($sql);
        while ($row = $result->fetch_assoc()) {
            $qty = $_SESSION['cart'][$row['id']];
            $conn->query("INSERT INTO order_details (order_id, product_name, price, quantity) VALUES ($order_id, '{$row['name']}', {$row['price']}, $qty)");
        }
    }
    // ------------------------------------------

    // Logic gửi mail có kèm link tra cứu
    $base_url = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']);
    $base_url = rtrim($base_url, '/\\');
    $tracking_link = $base_url . "/check_order.php";

    $subject = "Đơn hàng #$order_id từ TNM RACING SHOP (Đã thanh toán ZaloPay)";
    
    $message = "
    <div style='font-family: Arial, sans-serif; background-color: #f4f7f6; padding: 20px; color: #333;'>
        <div style='max-width: 600px; margin: 0 auto; background: #fff; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 10px rgba(0,0,0,0.1);'>
            <div style='background: #e74c3c; color: white; padding: 20px; text-align: center;'>
                <h1 style='margin: 0; font-size: 24px;'>CẢM ƠN BẠN ĐÃ ĐẶT HÀNG!</h1>
                <p style='margin: 5px 0 0;'>TNM RACING SHOP</p>
            </div>
            <div style='padding: 30px;'>
                <p>Xin chào <b>$name</b>,</p>
                <p>Cảm ơn bạn đã tin tưởng và mua sắm tại cửa hàng chúng tôi. Đơn hàng của bạn đã được thanh toán qua ZaloPay và đang được xử lý.</p>
                
                <div style='background: #fdf2f2; border: 1px dashed #e74c3c; padding: 15px; text-align: center; border-radius: 8px; margin: 20px 0;'>
                    <p style='margin: 0 0 5px;'>Mã tra cứu đơn hàng của bạn:</p>
                    <h2 style='margin: 0; color: #e74c3c; font-size: 28px;'>#$order_id</h2>
                    <a href='$tracking_link' style='display: inline-block; margin-top: 10px; background: #e74c3c; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; font-weight: bold;'>Theo dõi đơn hàng</a>
                </div>

                <h3 style='border-bottom: 2px solid #eee; padding-bottom: 5px;'>Thông tin nhận hàng</h3>
                <p style='margin: 5px 0;'><b>Khách hàng:</b> $name</p>
                <p style='margin: 5px 0;'><b>Điện thoại:</b> $phone</p>
                <p style='margin: 5px 0;'><b>Địa chỉ:</b> $address</p>
                <p style='margin: 5px 0;'><b>Ghi chú:</b> " . ($note ?: 'Không có') . "</p>

                <h3 style='border-bottom: 2px solid #eee; padding-bottom: 5px; margin-top: 30px;'>Chi tiết đơn hàng</h3>
                <table style='width: 100%; border-collapse: collapse;'>
    ";

    if (!empty($_SESSION['cart'])) {
        $ids = implode(',', array_keys($_SESSION['cart']));
        $sql = "SELECT * FROM products WHERE id IN ($ids)";
        $result = $conn->query($sql);
        while ($row = $result->fetch_assoc()) {
            $qty = $_SESSION['cart'][$row['id']];
            $subtotal = $row['price'] * $qty;
            $img_url = (strpos($row['image'], 'http') === 0) ? $row['image'] : $base_url . '/' . ltrim($row['image'], '/');
            $message .= "
                    <tr>
                        <td style='padding: 10px 0; border-bottom: 1px solid #eee;' width='60'>
                            <img src='$img_url' alt='{$row['name']}' style='width: 50px; height: 50px; object-fit: cover; border-radius: 5px;'>
                        </td>
                        <td style='padding: 10px; border-bottom: 1px solid #eee;'>
                            <b style='color: #444; font-size: 14px;'>{$row['name']}</b><br>
                            <span style='color: #888; font-size: 12px;'>Số lượng: $qty</span>
                        </td>
                        <td style='padding: 10px 0; border-bottom: 1px solid #eee; text-align: right; font-weight: bold; color: #e74c3c;'>
                            " . number_format($subtotal) . " đ
                        </td>
                    </tr>
            ";
        }
    }
    
    $message .= "
                </table>
                <div style='margin-top: 20px; text-align: right; font-size: 15px;'>
                    <p style='margin: 5px 0;'>Tổng tiền hàng: " . number_format($total_bill) . " đ</p>
                    <p style='margin: 5px 0;'>Phí vận chuyển (" . ($shipping_method == 'express' ? 'Hỏa tốc' : 'Nhanh') . "): " . number_format($ship_fee) . " đ</p>
                    <p style='font-size: 18px; font-weight: bold; color: #e74c3c; margin: 10px 0 0;'>TỔNG ĐÃ THANH TOÁN: " . number_format($final_total) . " đ</p>
                </div>
            </div>
            <div style='background: #eee; padding: 15px; text-align: center; font-size: 12px; color: #666;'>
                <p style='margin: 0;'>Đây là email tự động, vui lòng không trả lời.</p>
                <p style='margin: 5px 0 0;'>&copy; " . date('Y') . " TNM RACING SHOP</p>
            </div>
        </div>
    </div>
    ";

    $mail = new PHPMailer(true);
    try {
        $mail->SMTPDebug = 0;
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'tantrong15252005@gmail.com';
        $mail->Password   = 'hrfp mqrx vgqe axwt';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        $mail->CharSet    = 'UTF-8';
        $mail->setFrom('tantrong15252005@gmail.com', 'TNM RACING SHOP');
        $mail->addAddress($email, $name);
        $mail->Subject = $subject;
        $mail->isHTML(true); // Bật chế độ gửi Mail HTML
        $mail->Body    = $message;
        $mail->send();

        $order_success = true;
        unset($_SESSION['cart']);
        unset($_SESSION['temp_order']); // Xóa đơn hàng tạm
    } catch (Exception $e) {}
}

// Xử lý khi người dùng bấm nút Đặt hàng
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['checkout'])) {
    $name = $_POST['name'];
    $phone = $_POST['phone'];
    $email = $_POST['email'];
    $address = $_POST['address'];
    $note = $_POST['note'];
    $payment_method = isset($_POST['payment_method']) ? $_POST['payment_method'] : 'cod';
    $shipping_method = isset($_POST['shipping_method']) ? $_POST['shipping_method'] : 'normal';
    $ship_fee = ($shipping_method == 'express') ? 50000 : 30000;
    
    // --- PHẦN 2: NẾU CHỌN ZALOPAY THÌ CHUYỂN HƯỚNG ---
    if ($payment_method == 'zalopay') {
        $_SESSION['temp_order'] = $_POST; // Lưu thông tin form vào session
        header("Location: zalo_test.php"); // Chuyển sang trang test Zalo
        exit();
    }

    $total_bill = 0;
    if (!empty($_SESSION['cart'])) {
        $ids = implode(',', array_keys($_SESSION['cart']));
        $sql = "SELECT * FROM products WHERE id IN ($ids)";
        $result = $conn->query($sql);
        while ($row = $result->fetch_assoc()) {
            $qty = $_SESSION['cart'][$row['id']];
            $subtotal = $row['price'] * $qty;
            $total_bill += $subtotal;
        }
    }
    
    $final_total = $total_bill + $ship_fee;

    // --- LƯU VÀO DATABASE TRƯỚC ĐỂ LẤY MÃ ĐƠN HÀNG (COD/MoMo) ---
    $stmt = $conn->prepare("INSERT INTO orders (customer_name, phone, email, address, note, total_money, payment_method) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssis", $name, $phone, $email, $address, $note, $final_total, $payment_method);
    $stmt->execute();
    $order_id = $conn->insert_id; // Lấy ID đơn hàng vừa tạo

    // Lưu chi tiết sản phẩm
    if (!empty($_SESSION['cart'])) {
        $ids = implode(',', array_keys($_SESSION['cart']));
        $sql = "SELECT * FROM products WHERE id IN ($ids)";
        $result = $conn->query($sql);
        while ($row = $result->fetch_assoc()) {
            $qty = $_SESSION['cart'][$row['id']];
            $conn->query("INSERT INTO order_details (order_id, product_name, price, quantity) VALUES ($order_id, '{$row['name']}', {$row['price']}, $qty)");
        }
    }
    // -----------------------------------

    // Nội dung email có link tra cứu
    $base_url = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']);
    $base_url = rtrim($base_url, '/\\');
    $tracking_link = $base_url . "/check_order.php";

    $subject = "Đơn hàng #$order_id từ TNM RACING SHOP";
    $payment_str = ($payment_method == 'momo' ? 'Chuyển khoản MoMo/Ngân hàng' : 'Thanh toán khi nhận hàng (COD)');

    $message = "
    <div style='font-family: Arial, sans-serif; background-color: #f4f7f6; padding: 20px; color: #333;'>
        <div style='max-width: 600px; margin: 0 auto; background: #fff; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 10px rgba(0,0,0,0.1);'>
            <div style='background: #e74c3c; color: white; padding: 20px; text-align: center;'>
                <h1 style='margin: 0; font-size: 24px;'>CẢM ƠN BẠN ĐÃ ĐẶT HÀNG!</h1>
                <p style='margin: 5px 0 0;'>TNM RACING SHOP</p>
            </div>
            <div style='padding: 30px;'>
                <p>Xin chào <b>$name</b>,</p>
                <p>Cảm ơn bạn đã tin tưởng và mua sắm tại cửa hàng chúng tôi. Đơn hàng của bạn đã được ghi nhận và đang chờ xử lý.</p>
                
                <div style='background: #fdf2f2; border: 1px dashed #e74c3c; padding: 15px; text-align: center; border-radius: 8px; margin: 20px 0;'>
                    <p style='margin: 0 0 5px;'>Mã tra cứu đơn hàng của bạn:</p>
                    <h2 style='margin: 0; color: #e74c3c; font-size: 28px;'>#$order_id</h2>
                    <a href='$tracking_link' style='display: inline-block; margin-top: 10px; background: #e74c3c; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; font-weight: bold;'>Theo dõi đơn hàng</a>
                </div>

                <h3 style='border-bottom: 2px solid #eee; padding-bottom: 5px;'>Thông tin nhận hàng</h3>
                <p style='margin: 5px 0;'><b>Khách hàng:</b> $name</p>
                <p style='margin: 5px 0;'><b>Điện thoại:</b> $phone</p>
                <p style='margin: 5px 0;'><b>Địa chỉ:</b> $address</p>
                <p style='margin: 5px 0;'><b>Phương thức thanh toán:</b> $payment_str</p>
                <p style='margin: 5px 0;'><b>Ghi chú:</b> " . ($note ?: 'Không có') . "</p>

                <h3 style='border-bottom: 2px solid #eee; padding-bottom: 5px; margin-top: 30px;'>Chi tiết đơn hàng</h3>
                <table style='width: 100%; border-collapse: collapse;'>
    ";

    if (!empty($_SESSION['cart'])) {
        $ids = implode(',', array_keys($_SESSION['cart']));
        $sql = "SELECT * FROM products WHERE id IN ($ids)";
        $result = $conn->query($sql);
        while ($row = $result->fetch_assoc()) {
            $qty = $_SESSION['cart'][$row['id']];
            $subtotal = $row['price'] * $qty;
            $img_url = (strpos($row['image'], 'http') === 0) ? $row['image'] : $base_url . '/' . ltrim($row['image'], '/');
            $message .= "
                    <tr>
                        <td style='padding: 10px 0; border-bottom: 1px solid #eee;' width='60'>
                            <img src='$img_url' alt='{$row['name']}' style='width: 50px; height: 50px; object-fit: cover; border-radius: 5px;'>
                        </td>
                        <td style='padding: 10px; border-bottom: 1px solid #eee;'>
                            <b style='color: #444; font-size: 14px;'>{$row['name']}</b><br>
                            <span style='color: #888; font-size: 12px;'>Số lượng: $qty</span>
                        </td>
                        <td style='padding: 10px 0; border-bottom: 1px solid #eee; text-align: right; font-weight: bold; color: #e74c3c;'>
                            " . number_format($subtotal) . " đ
                        </td>
                    </tr>
            ";
        }
    }
    
    $message .= "
                </table>
                <div style='margin-top: 20px; text-align: right; font-size: 15px;'>
                    <p style='margin: 5px 0;'>Tổng tiền hàng: " . number_format($total_bill) . " đ</p>
                    <p style='margin: 5px 0;'>Phí vận chuyển (" . ($shipping_method == 'express' ? 'Hỏa tốc' : 'Nhanh') . "): " . number_format($ship_fee) . " đ</p>
                    <p style='font-size: 18px; font-weight: bold; color: #e74c3c; margin: 10px 0 0;'>TỔNG CỘNG: " . number_format($final_total) . " đ</p>
                </div>
            </div>
            <div style='background: #eee; padding: 15px; text-align: center; font-size: 12px; color: #666;'>
                <p style='margin: 0;'>Đây là email tự động, vui lòng không trả lời.</p>
                <p style='margin: 5px 0 0;'>&copy; " . date('Y') . " TNM RACING SHOP</p>
            </div>
        </div>
    </div>
    ";

    // Cấu hình gửi mail bằng PHPMailer
    $mail = new PHPMailer(true);

    try {
        // Cấu hình Server
        $mail->SMTPDebug = 0; // Tắt chế độ xem lỗi (để giao diện sạch đẹp)
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'tantrong15252005@gmail.com'; // SỬA LỖI: Xóa dấu \ ở đầu
        $mail->Password   = 'hrfp mqrx vgqe axwt'; // <--- Dán mã 16 ký tự vào đây (xóa khoảng trắng nếu có)
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        $mail->CharSet    = 'UTF-8';

        // Người gửi và người nhận
        $mail->setFrom('tantrong15252005@gmail.com', 'TNM RACING SHOP'); // SỬA LỖI: Phải giống hệt dòng Username
        $mail->addAddress($email, $name);     // Gửi cho khách hàng
        // $mail->addAddress('email_cua_ban@gmail.com'); // Bỏ comment dòng này nếu muốn gửi thêm 1 bản cho chính mình (Admin)

        // Nội dung
        $mail->Subject = $subject;
        $mail->isHTML(true); // Bật chế độ gửi Mail HTML
        $mail->Body    = $message;

        $mail->send();

        $order_success = true;
        unset($_SESSION['cart']); // Xóa giỏ hàng sau khi đặt
    } catch (Exception $e) {
        echo "Không thể gửi email. Lỗi: {$mail->ErrorInfo}";
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Giỏ hàng - TNM RACING SHOP</title>
    <link rel="stylesheet" href="style.css">
    <!-- Thêm thư viện icon để hiện dấu cộng (+), trừ (-) và thùng rác -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .cart-table { width: 100%; border-collapse: separate; border-spacing: 0 10px; margin-bottom: 30px; }
        .cart-table th { background: transparent; color: #888; font-weight: 600; text-transform: uppercase; font-size: 12px; padding: 10px; text-align: center; }
        .cart-table td { background: white; padding: 15px; vertical-align: middle; text-align: center; border-top: 1px solid #eee; border-bottom: 1px solid #eee; }
        .cart-table td:first-child { border-left: 1px solid #eee; border-top-left-radius: 10px; border-bottom-left-radius: 10px; }
        .cart-table td:last-child { border-right: 1px solid #eee; border-top-right-radius: 10px; border-bottom-right-radius: 10px; }
        
        .cart-img { width: 70px; height: 70px; object-fit: cover; border-radius: 8px; border: 1px solid #f0f0f0; }
        
        .checkout-form { background: #fff; padding: 30px; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.05); max-width: 800px; margin: 0 auto; }
        .form-group { margin-bottom: 20px; text-align: left; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: #444; font-size: 14px; }
        .form-group input, .form-group textarea { width: 100%; padding: 12px 15px; border: 1px solid #ddd; border-radius: 8px; font-family: inherit; transition: 0.3s; box-sizing: border-box; }
        .form-group input:focus, .form-group textarea:focus { border-color: var(--primary-color); box-shadow: 0 0 0 3px rgba(231, 76, 60, 0.1); outline: none; }
        
        .form-group input[type="radio"] { width: auto; margin-right: 10px; } /* Chỉnh lại radio button không bị full width */
        
        .total-box { text-align: right; font-size: 18px; margin-bottom: 30px; padding: 20px; background: #f9f9f9; border-radius: 10px; }
        .btn-action { width: 30px; height: 30px; display: inline-flex; align-items: center; justify-content: center; text-decoration: none; border-radius: 50%; font-weight: bold; transition: 0.2s; }
        .btn-inc { background: #eef2f7; color: #333; }
        .btn-inc:hover { background: #28a745; color: white; }
        .btn-dec { background: #eef2f7; color: #333; }
        .btn-dec:hover { background: #f39c12; color: white; }
        .btn-del { color: #e74c3c; background: transparent; font-size: 18px; }
        .btn-del:hover { color: #c0392b; transform: scale(1.1); }
        
        .payment-option { display: flex; align-items: center; padding: 15px; border: 1px solid #eee; border-radius: 8px; margin-bottom: 10px; cursor: pointer; transition: 0.2s; }
        .payment-option:hover { background: #f9f9f9; border-color: #ccc; }
        .payment-option input { margin-right: 15px !important; }
        .payment-option label { margin: 0; cursor: pointer; font-weight: 500; width: 100%; }
    </style>
</head>
<body>
    <header>
        <div class="top-nav">
            <a href="index.php" style="color: white; font-weight: 600; text-decoration: none; display: flex; align-items: center; gap: 5px;">
                <i class="fas fa-arrow-left"></i> Tiếp tục mua sắm
            </a>
        </div>
        <div class="container">
            <h1>GIỎ HÀNG</h1>
        </div>
    </header>

    <div class="container" style="margin-top: 30px;">
        <?php if ($order_success): ?>
            <div style="text-align: center; padding: 50px;">
                <h2 style="color: green;">Đặt hàng thành công!</h2>
                
                <div style="background: #f8f9fa; border: 1px dashed #ccc; padding: 20px; border-radius: 10px; display: inline-block; margin: 20px 0;">
                    <p style="font-size: 16px; margin: 0 0 10px 0;">Mã tra cứu đơn hàng của bạn là:</p>
                    <h1 style="color: var(--primary-color); margin: 0; font-size: 36px;">#<?= $order_id ?></h1>
                </div>
                
                <p style="margin-bottom: 30px;">Vui lòng ghi nhớ mã này và số điện thoại mua hàng để có thể <a href="check_order.php" style="color: var(--primary-color); font-weight: bold;">Tra cứu tình trạng đơn hàng</a> bất kỳ lúc nào.</p>
                <a href="index.php" class="btn-buy" style="max-width: 200px;">Tiếp tục mua sắm</a>
            </div>
        <?php elseif (empty($_SESSION['cart'])): ?>
            <div style="text-align: center; padding: 50px;">
                <p>Giỏ hàng của bạn đang trống.</p>
                <a href="index.php" class="btn-buy">Mua ngay</a>
            </div>
        <?php else: ?>
            <table class="cart-table">
                <thead>
                    <tr>
                        <th>Sản phẩm</th>
                        <th>Giá</th>
                        <th>Số lượng</th>
                        <th>Thành tiền</th>
                        <th>Xóa</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $ids = implode(',', array_keys($_SESSION['cart']));
                    $sql = "SELECT * FROM products WHERE id IN ($ids)";
                    $result = $conn->query($sql);
                    $total_price = 0;
                    $ship_fee = 30000; // Phí ship mặc định

                    while ($row = $result->fetch_assoc()):
                        $qty = $_SESSION['cart'][$row['id']];
                        $subtotal = $row['price'] * $qty;
                        $total_price += $subtotal;
                    ?>
                    <tr>
                        <td style="text-align: left; display: flex; align-items: center; gap: 10px;">
                            <img src="<?= $row['image'] ?>" class="cart-img" style="border: none;">
                            <span style="font-weight: 500;"><?= $row['name'] ?></span>
                        </td>
                        <td style="color: #666;"><?= number_format($row['price']) ?> đ</td>
                        <td>
                            <a href="cart_action.php?action=update&type=decr&id=<?= $row['id'] ?>" class="btn-action btn-dec"><i class="fas fa-minus"></i></a>
                            <span style="margin: 0 10px; font-weight: bold;"><?= $qty ?></span>
                            <a href="cart_action.php?action=update&type=incr&id=<?= $row['id'] ?>" class="btn-action btn-inc"><i class="fas fa-plus"></i></a>
                        </td>
                        <td style="font-weight: bold; color: var(--primary-color);"><?= number_format($subtotal) ?> đ</td>
                        <td>
                            <a href="cart_action.php?action=delete&id=<?= $row['id'] ?>" class="btn-action btn-del" onclick="return confirm('Xóa sản phẩm này?')" title="Xóa"><i class="fas fa-trash-alt"></i></a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>

            <!-- Form đặt hàng -->
            <div class="checkout-form">
                <h3 style="text-align: center; margin-bottom: 30px; font-size: 24px;">Thông tin giao hàng</h3>
                <form method="POST">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                        <div class="form-group">
                            <label>Họ và tên</label>
                            <input type="text" name="name" required placeholder="Nguyễn Văn A">
                        </div>
                        <div class="form-group">
                            <label>Số điện thoại</label>
                            <input type="text" name="phone" required placeholder="09xxxxxxxxx">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Email (Nhận thông báo đơn hàng)</label>
                        <input type="email" name="email" required placeholder="email@example.com">
                    </div>
                    <div class="form-group">
                        <label>Địa chỉ nhận hàng</label>
                        <input type="text" name="address" required placeholder="Số nhà, tên đường, phường/xã, quận/huyện...">
                    </div>
                    <div class="form-group">
                        <label>Ghi chú đơn hàng (Tùy chọn)</label>
                        <textarea name="note" rows="3" placeholder="Ví dụ: Giao hàng giờ hành chính..."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label style="margin-bottom: 15px;">Phương thức thanh toán</label>
                        
                        <div class="payment-option">
                            <input type="radio" id="cod" name="payment_method" value="cod" checked onchange="toggleQR()" style="margin-top: 0;">
                            <label for="cod">Thanh toán khi nhận hàng (COD)</label>
                        </div>
                        <div class="payment-option">
                            <input type="radio" id="momo" name="payment_method" value="momo" onchange="toggleQR()" style="margin-top: 0;">
                            <label for="momo">Chuyển khoản Ngân hàng (Quét mã QR)</label>
                        </div>
                        <div class="payment-option">
                            <input type="radio" id="zalopay" name="payment_method" value="zalopay" onchange="toggleQR()" style="margin-top: 0;">
                            <label for="zalopay" style="color: #0068ff; font-weight: bold;">Thanh toán qua ZaloPay</label>
                        </div>
                    </div>

                    <div class="form-group">
                        <label style="margin-bottom: 15px;">Hình thức vận chuyển</label>
                        <div class="payment-option">
                            <input type="radio" id="ship_express" name="shipping_method" value="express" onchange="updateTotal()">
                            <label for="ship_express"><i class="fas fa-shipping-fast" style="color: #e74c3c; font-size: 18px; margin-right: 5px;"></i> Hỏa tốc (Nhận trong 4 giờ)</label>
                        </div>
                        <div class="payment-option">
                            <input type="radio" id="ship_normal" name="shipping_method" value="normal" checked onchange="updateTotal()">
                            <label for="ship_normal"><i class="fas fa-truck" style="color: #333; font-size: 18px; margin-right: 5px;"></i> Ship Nhanh (2 - 4 ngày)</label>
                        </div>
                    </div>

                    <div id="qr-info" style="display: none; text-align: center; margin-top: 15px; border: 1px solid #ddd; padding: 15px; border-radius: 8px; background: #f9f9f9;">
                        <p style="font-weight: bold; margin-bottom: 10px;">Quét mã để thanh toán (Tự động nhập số tiền):</p>
                        <img id="qr-image" src="" alt="QR Code" style="max-width: 250px; border: 1px solid #ccc;">
                        <p style="margin-top: 10px; font-size: 14px; color: #555;">Ngân hàng: <b>MB Bank</b> - STK: <b>0564476437</b><br>Chủ TK: <b>TNM RACING SHOP</b></p>
                    </div>

                    <div class="total-box" style="text-align: center; margin-top: 20px; border-top: 1px solid #eee; padding-top: 15px;">
                        <p style="margin: 5px 0; color: #666;">Tạm tính: <b id="temp-total"><?= number_format($total_price) ?> đ</b></p>
                        <p style="margin: 5px 0; color: #666;">Phí vận chuyển: <b id="ship-fee-display"><?= number_format($ship_fee) ?> đ</b></p>
                        <p style="color: var(--primary-color); font-size: 28px; margin-top: 15px; font-weight: 700;">TỔNG CỘNG: <span id="final-total"><?= number_format($total_price + $ship_fee) ?> đ</span></p>
                    </div>

                    <button type="submit" name="checkout" class="btn-buy" style="width: 100%; font-size: 16px; padding: 18px; text-transform: uppercase; letter-spacing: 1px;">XÁC NHẬN ĐẶT HÀNG</button>
                </form>

                <script>
                    const productTotal = <?= $total_price ?>;

                    function updateTotal() {
                        const isExpress = document.getElementById('ship_express').checked;
                        const shipFee = isExpress ? 50000 : 30000;
                        const total = productTotal + shipFee;

                        // Cập nhật giao diện
                        document.getElementById('ship-fee-display').innerText = new Intl.NumberFormat('vi-VN').format(shipFee) + ' đ';
                        document.getElementById('final-total').innerText = new Intl.NumberFormat('vi-VN').format(total) + ' đ';
                        
                        // Cập nhật lại QR nếu đang chọn MoMo/Banking
                        if (document.getElementById('momo').checked) {
                            toggleQR();
                        }
                    }

                    function toggleQR() {
                        const isMomo = document.getElementById('momo').checked;
                        const qrBox = document.getElementById('qr-info');
                        
                        if (isMomo) {
                            qrBox.style.display = 'block';
                            // Lấy tổng tiền hiện tại (đã bao gồm ship mới)
                            const totalText = document.getElementById('final-total').innerText;
                            const amount = parseInt(totalText.replace(/\./g, '').replace(' đ', ''));
                            
                            const nameInput = document.querySelector('input[name="name"]');
                            let content = "Thanh toan don hang";
                            if (nameInput && nameInput.value) {
                                content += " " + nameInput.value; // Thêm tên vào nội dung chuyển khoản
                            }
                            
                            // Cấu hình tài khoản nhận tiền (Sử dụng VietQR để tạo mã có sẵn tiền)
                            // Bạn có thể đổi MB thành ngân hàng khác (VCB, ACB, TPB...) và số tài khoản của bạn
                            const bankId = 'MB'; 
                            const accountNo = '0564476437'; 
                            const accountName = 'TNM RACING SHOP';
                            
                            // Tạo link QR động
                            const qrSrc = `https://img.vietqr.io/image/${bankId}-${accountNo}-compact.png?amount=${amount}&addInfo=${encodeURIComponent(content)}&accountName=${encodeURIComponent(accountName)}`;
                            document.getElementById('qr-image').src = qrSrc;
                        } else {
                            qrBox.style.display = 'none';
                        }
                    }

                    // Cập nhật QR khi người dùng nhập tên để nội dung chuyển khoản chính xác hơn
                    document.querySelector('input[name="name"]').addEventListener('input', function() {
                        if (document.getElementById('momo').checked) {
                            toggleQR();
                        }
                    });
                </script>
            </div>
        <?php endif; ?>
    </div>

    <footer>
        <p>&copy; 2026 TNM RACING SHOP.</p>
        <p style="margin-top: 5px; font-size: 13px; color: rgba(255,255,255,0.5);">
            Hỗ trợ khách hàng: 0564476437 (Zalo/Hotline)
        </p>
    </footer>
</body>
</html>