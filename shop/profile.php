<?php
session_start();
include 'db.php';

// Nếu chưa đăng nhập thì chuyển hướng về trang đăng nhập
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_phone = $_SESSION['user_phone'];

// Lấy thông tin cá nhân của người dùng
$stmt = $conn->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_info = $stmt->get_result()->fetch_assoc();

// Lấy danh sách các đơn hàng của người dùng (dựa trên số điện thoại đã đăng ký)
$stmt_orders = $conn->prepare("SELECT * FROM orders WHERE phone = ? ORDER BY created_at DESC");
$stmt_orders->bind_param("s", $user_phone);
$stmt_orders->execute();
$result_orders = $stmt_orders->get_result();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hồ sơ của tôi - TNM RACING SHOP</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .profile-container { max-width: 1000px; margin: 50px auto; display: flex; gap: 30px; }
        @media(max-width: 768px) { .profile-container { flex-direction: column; } }
        .profile-sidebar { flex: 1; background: white; padding: 30px; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.05); height: fit-content; }
        .profile-content { flex: 3; }
        .order-card { background: white; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.05); padding: 25px; margin-bottom: 20px; }
        .order-header { display: flex; justify-content: space-between; border-bottom: 1px solid #eee; padding-bottom: 15px; margin-bottom: 15px; }
        .order-status { color: #28a745; font-weight: bold; font-size: 14px; background: #e8f5e9; padding: 5px 15px; border-radius: 50px; }
        .item-list { margin-top: 15px; }
        .item-row { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px dashed #eee; }
        .item-row:last-child { border-bottom: none; }
        .user-info-row { margin-bottom: 15px; color: #555; }
        .user-info-row strong { color: #333; display: block; margin-bottom: 5px; font-size: 15px; }
    </style>
</head>
<body style="background: var(--light-bg); display: flex; flex-direction: column; min-height: 100vh;">
    <header style="padding: 40px 0;">
        <div class="top-nav">
            <a href="index.php" style="color: white; text-decoration: none; font-weight: bold;"><i class="fas fa-arrow-left"></i> Về trang chủ</a>
            <a href="logout.php" style="color: white; text-decoration: none; font-weight: bold; background: rgba(255,255,255,0.2); padding: 5px 15px; border-radius: 20px;"><i class="fas fa-sign-out-alt"></i> Đăng xuất</a>
        </div>
        <div class="container">
            <h1 style="font-size: 36px;">HỒ SƠ CỦA TÔI</h1>
        </div>
    </header>

    <div class="container" style="flex: 1;">
        <div class="profile-container">
            <!-- Cột bên trái: Thông tin cá nhân -->
            <div class="profile-sidebar">
                <div style="text-align: center; margin-bottom: 20px;">
                    <div style="width: 80px; height: 80px; background: var(--primary-color); color: white; font-size: 36px; line-height: 80px; border-radius: 50%; margin: 0 auto 15px; font-weight: bold;">
                        <?= strtoupper(substr($user_info['fullname'], 0, 1)) ?>
                    </div>
                    <h3 style="margin: 0;"><?= htmlspecialchars($user_info['fullname']) ?></h3>
                    <p style="color: #888; margin: 5px 0 0; font-size: 14px;">@<?= htmlspecialchars($user_info['username']) ?></p>
                </div>
                <hr style="border: none; border-top: 1px solid #eee; margin: 20px 0;">
                <div class="user-info-row">
                    <strong><i class="fas fa-phone-alt"></i> Số điện thoại</strong>
                    <?= htmlspecialchars($user_info['phone']) ?>
                </div>
                <div class="user-info-row">
                    <strong><i class="fas fa-envelope"></i> Email</strong>
                    <?= htmlspecialchars($user_info['email'] ? $user_info['email'] : 'Chưa cập nhật') ?>
                </div>
            </div>

            <!-- Cột bên phải: Lịch sử đơn hàng -->
            <div class="profile-content">
                <h2 style="margin-top: 0; margin-bottom: 25px; color: #333;"><i class="fas fa-history"></i> Lịch sử mua hàng</h2>
                
                <?php if ($result_orders->num_rows > 0): ?>
                    <?php while($order = $result_orders->fetch_assoc()): ?>
                        <div class="order-card">
                            <div class="order-header">
                                <div>
                                    <strong style="font-size: 16px;">Đơn hàng #<?= $order['id'] ?></strong>
                                    <div style="font-size: 13px; color: #888; margin-top: 5px;">Ngày đặt: <?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></div>
                                </div>
                                <div class="order-status">Đang xử lý / Tiếp nhận</div>
                            </div>
                            <div style="font-size: 14px; margin-bottom: 15px;">
                                <span style="color: #666;">Thanh toán:</span> <strong><?= $order['payment_method'] == 'zalopay' ? 'ZaloPay' : ($order['payment_method'] == 'momo' ? 'MoMo' : 'Tiền mặt (COD)') ?></strong>
                                <span style="margin: 0 10px; color: #ccc;">|</span>
                                <span style="color: #666;">Giao đến:</span> <strong><?= htmlspecialchars($order['address']) ?></strong>
                            </div>
                            <div class="item-list">
                                <?php
                                $stmt_details = $conn->prepare("SELECT * FROM order_details WHERE order_id = ?");
                                $stmt_details->bind_param("i", $order['id']);
                                $stmt_details->execute();
                                $details = $stmt_details->get_result();
                                while($item = $details->fetch_assoc()):
                                ?>
                                    <div class="item-row">
                                        <span style="font-size: 14px;"><?= htmlspecialchars($item['product_name']) ?> <strong style="color: #e74c3c;">x<?= $item['quantity'] ?></strong></span>
                                        <span style="font-weight: 600; color: #555;"><?= number_format($item['price'] * $item['quantity']) ?> đ</span>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                            <div style="text-align: right; margin-top: 15px; padding-top: 15px; border-top: 1px solid #eee;">
                                <span style="font-size: 14px; color: #666;">Tổng cộng:</span>
                                <span style="font-size: 20px; font-weight: bold; color: var(--primary-color); margin-left: 10px;"><?= number_format($order['total_money']) ?> đ</span>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div style="background: white; padding: 40px; border-radius: 15px; text-align: center; color: #888; box-shadow: 0 5px 20px rgba(0,0,0,0.05);">
                        <i class="fas fa-box-open" style="font-size: 48px; color: #ddd; margin-bottom: 15px;"></i>
                        <p>Bạn chưa có đơn hàng nào.</p>
                        <a href="index.php" class="btn-buy" style="max-width: 200px; display: inline-block; margin-top: 10px;">Mua sắm ngay</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <footer style="margin-top: auto;">
        <p>&copy; <?= date('Y') ?> TNM RACING SHOP.</p>
    </footer>
</body>
</html>