<?php
session_start();
include 'db.php';

$order_info = null;
$order_details = [];
$error_msg = "";

// Xử lý khi người dùng bấm tra cứu
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['check_order'])) {
    // Làm sạch dữ liệu đầu vào (loại bỏ dấu # nếu người dùng lỡ nhập)
    $order_id = intval(str_replace('#', '', $_POST['order_id']));
    $phone = $_POST['phone'];

    // Truy vấn cơ sở dữ liệu
    $stmt = $conn->prepare("SELECT * FROM orders WHERE id = ? AND phone = ?");
    $stmt->bind_param("is", $order_id, $phone);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $order_info = $result->fetch_assoc();
        
        // Lấy danh sách sản phẩm của đơn hàng đó
        $stmt_details = $conn->prepare("SELECT * FROM order_details WHERE order_id = ?");
        $stmt_details->bind_param("i", $order_id);
        $stmt_details->execute();
        $res_details = $stmt_details->get_result();
        while($row = $res_details->fetch_assoc()) {
            $order_details[] = $row;
        }
    } else {
        $error_msg = "Không tìm thấy thông tin. Vui lòng kiểm tra lại Mã ĐH và Số điện thoại!";
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tra cứu đơn hàng - TNM RACING SHOP</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .track-container { max-width: 600px; margin: 50px auto; background: white; padding: 30px; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.08); }
        .track-form input { width: 100%; padding: 12px 15px; margin-bottom: 15px; border: 1px solid #ddd; border-radius: 8px; box-sizing: border-box; font-family: inherit; }
        .track-form input:focus { border-color: var(--primary-color); outline: none; }
        .btn-track { width: 100%; padding: 15px; background: var(--primary-color); color: white; border: none; border-radius: 8px; font-size: 16px; font-weight: bold; cursor: pointer; transition: 0.3s; }
        .btn-track:hover { background: var(--primary-dark); }
        
        .result-box { margin-top: 30px; padding-top: 20px; border-top: 2px dashed #eee; }
        .status-badge { display: inline-block; padding: 5px 15px; border-radius: 50px; font-size: 14px; font-weight: bold; background: #e8f5e9; color: #28a745; margin-bottom: 15px; }
        .info-row { display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 15px; color: #555; }
        .info-row strong { color: #333; }
        
        .item-list { margin-top: 20px; border: 1px solid #eee; border-radius: 8px; overflow: hidden; }
        .item-row { display: flex; justify-content: space-between; padding: 10px 15px; border-bottom: 1px solid #eee; background: #fafafa; }
        .item-row:last-child { border-bottom: none; }
    </style>
</head>
<body>
    <header style="padding: 40px 0;">
        <div class="top-nav">
            <a href="index.php" style="color: white; text-decoration: none; font-weight: bold;"><i class="fas fa-arrow-left"></i> Về trang chủ</a>
        </div>
        <div class="container">
            <h1 style="font-size: 36px;">TRA CỨU ĐƠN HÀNG</h1>
        </div>
    </header>

    <div class="container">
        <div class="track-container">
            <p style="text-align: center; color: #666; margin-bottom: 25px;">Nhập mã đơn hàng và số điện thoại mua hàng để kiểm tra tình trạng đơn hàng của bạn.</p>
            
            <?php if ($error_msg): ?>
                <div style="background: #fee2e2; color: #d32f2f; padding: 10px; border-radius: 8px; margin-bottom: 20px; text-align: center; font-size: 14px;">
                    <i class="fas fa-exclamation-circle"></i> <?= $error_msg ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="track-form">
                <label style="font-weight: 600; margin-bottom: 5px; display: block;">Mã đơn hàng (ID):</label>
                <input type="text" name="order_id" placeholder="VD: 15 hoặc #15" required value="<?= isset($_POST['order_id']) ? $_POST['order_id'] : '' ?>">
                
                <label style="font-weight: 600; margin-bottom: 5px; display: block;">Số điện thoại đặt hàng:</label>
                <input type="text" name="phone" placeholder="VD: 0912345678" required value="<?= isset($_POST['phone']) ? $_POST['phone'] : '' ?>">
                
                <button type="submit" name="check_order" class="btn-track"><i class="fas fa-search"></i> Tra cứu ngay</button>
            </form>

            <?php if ($order_info): ?>
                <div class="result-box">
                    <h3 style="text-align: center; margin-top: 0;">Thông tin đơn hàng #<?= $order_info['id'] ?></h3>
                    
                    <div style="text-align: center;">
                        <span class="status-badge"><i class="fas fa-check-circle"></i> Đang xử lý / Sẵn sàng giao</span>
                    </div>
                    
                    <div class="info-row">
                        <span>Ngày đặt:</span>
                        <strong><?= date('d/m/Y H:i', strtotime($order_info['created_at'])) ?></strong>
                    </div>
                    <div class="info-row">
                        <span>Khách hàng:</span>
                        <strong><?= $order_info['customer_name'] ?></strong>
                    </div>
                    <div class="info-row">
                        <span>Địa chỉ nhận:</span>
                        <strong style="text-align: right; max-width: 60%;"><?= $order_info['address'] ?></strong>
                    </div>
                    <div class="info-row">
                        <span>Thanh toán:</span>
                        <strong>
                            <?php 
                                if($order_info['payment_method'] == 'zalopay') echo '<span style="color:#0068ff;">ZaloPay</span>';
                                elseif($order_info['payment_method'] == 'momo') echo '<span style="color:#a50064;">MoMo</span>';
                                else echo 'Tiền mặt (COD)';
                            ?>
                        </strong>
                    </div>
                    <div class="info-row">
                        <span>Tổng tiền:</span>
                        <strong style="color: var(--primary-color); font-size: 18px;"><?= number_format($order_info['total_money']) ?> đ</strong>
                    </div>

                    <?php if (!empty($order_details)): ?>
                        <h4 style="margin-top: 20px; margin-bottom: 10px; font-size: 15px;"><i class="fas fa-box-open"></i> Sản phẩm đã đặt:</h4>
                        <div class="item-list">
                            <?php foreach ($order_details as $item): ?>
                                <div class="item-row">
                                    <span style="font-weight: 500; font-size: 14px;"><?= $item['product_name'] ?> <span style="color: #888;">x<?= $item['quantity'] ?></span></span>
                                    <span style="font-weight: bold; font-size: 14px;"><?= number_format($item['price'] * $item['quantity']) ?> đ</span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p style="text-align:center; font-size: 14px; color:#888;">(Chưa ghi nhận chi tiết sản phẩm do thiếu bảng order_details)</p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <footer style="margin-top: auto;">
        <p>&copy; 2026 TNM RACING SHOP.</p>
    </footer>
</body>
</html>