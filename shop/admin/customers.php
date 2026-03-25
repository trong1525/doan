<?php
session_start();
include '../db.php';

// Kiểm tra đăng nhập admin
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit();
}

// Kiểm tra xem bảng 'orders' đã tồn tại chưa để tránh lỗi SQL
$check_orders = $conn->query("SHOW TABLES LIKE 'orders'");
$has_orders = ($check_orders && $check_orders->num_rows > 0);

if ($has_orders) {
    // Lấy danh sách khách hàng và đếm số lượng đơn hàng họ đã đặt (dựa vào số điện thoại)
    $sql_customers = "
        SELECT c.*, 
               (SELECT COUNT(id) FROM orders o WHERE o.phone = c.phone) as total_orders 
        FROM customers c 
        ORDER BY c.id DESC
    ";
} else {
    // Nếu chưa có bảng orders thì chỉ lấy danh sách khách hàng
    $sql_customers = "SELECT c.*, 0 as total_orders FROM customers c ORDER BY c.id DESC";
}

$result_customers = $conn->query($sql_customers);
$db_error = $conn->error;
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý khách hàng - TNM RACING SHOP</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <style>
        :root {
            --primary-color: #4e73df;
            --secondary-color: #858796;
            --success-color: #1cc88a;
            --danger-color: #e74a3b;
            --dark-bg: #2c3e50;
            --light-bg: #f8f9fc;
        }
        
        body { font-family: 'Poppins', sans-serif; background: var(--light-bg); margin: 0; color: #5a5c69; }
        
        /* Sidebar */
        .sidebar { width: 250px; background: linear-gradient(180deg, #4e73df 10%, #224abe 100%); height: 100vh; position: fixed; color: white; box-shadow: 4px 0 10px rgba(0,0,0,0.1); z-index: 100; }
        .sidebar-brand { text-align: center; padding: 20px 0; font-size: 18px; font-weight: bold; letter-spacing: 1px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-brand i { font-size: 24px; margin-right: 5px; }
        .sidebar a { display: flex; align-items: center; color: rgba(255,255,255,0.8); padding: 15px 25px; text-decoration: none; transition: 0.3s; font-size: 14px; }
        .sidebar a i { width: 25px; text-align: center; margin-right: 10px; }
        .sidebar a:hover, .sidebar a.active { background: rgba(255,255,255,0.1); color: white; border-left: 4px solid white; }
        
        /* Content */
        .content { margin-left: 250px; padding: 30px; transition: 0.3s; }
        
        /* Section Title */
        .section-title { font-size: 20px; font-weight: 600; color: #333; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; }
        .btn-add-new { background: var(--success-color); color: white; padding: 10px 20px; border-radius: 50px; text-decoration: none; font-size: 14px; font-weight: 500; box-shadow: 0 4px 10px rgba(28, 200, 138, 0.3); transition: 0.3s; }
        .btn-add-new:hover { background: #169b6b; transform: scale(1.05); }
        
        /* Tables */
        .table-container { background: white; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); overflow: hidden; margin-bottom: 40px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #f8f9fc; color: #858796; font-weight: 600; text-transform: uppercase; font-size: 12px; padding: 15px 20px; text-align: left; border-bottom: 1px solid #e3e6f0; }
        td { padding: 15px 20px; border-bottom: 1px solid #e3e6f0; font-size: 14px; color: #5a5c69; vertical-align: middle; }
        tr:last-child td { border-bottom: none; }
        tr:hover { background: #fafafa; }

        /* Avatar giả */
        .avatar-circle { width: 40px; height: 40px; border-radius: 50%; background: var(--primary-color); color: white; display: inline-flex; justify-content: center; align-items: center; font-weight: bold; font-size: 16px; margin-right: 15px; }
        
        /* Action Buttons */
        .action-btn { width: 32px; height: 32px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; text-decoration: none; margin-right: 5px; transition: 0.2s; }
        .btn-delete { background: #ffe6e6; color: #e74a3b; }
        .btn-delete:hover { background: #e74a3b; color: white; }
    </style>
</head>
<body>

    <div class="sidebar">
        <div class="sidebar-brand">
            <i class="fas fa-cogs"></i> TNM RACING SHOP
        </div>
        <a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Doanh thu và đơn hàng</a>
        <a href="products.php"><i class="fas fa-boxes"></i> Kho sản phẩm</a>
        <a href="customers.php" class="active"><i class="fas fa-users"></i> Khách hàng</a>
        <a href="../index.php" target="_blank"><i class="fas fa-home"></i> Xem trang chủ</a>
        <a href="login.php?logout=1"><i class="fas fa-sign-out-alt"></i> Đăng xuất</a>
    </div>

    <div class="content">
        <div style="margin-bottom: 30px; display: flex; justify-content: space-between; align-items: flex-end;">
            <div>
                <h1 style="margin: 0; color: #333; font-weight: 600;">Quản lý Khách hàng</h1>
                <p style="margin: 5px 0 0; color: #888; font-size: 14px;">Danh sách người dùng đã đăng ký tài khoản trên hệ thống</p>
            </div>
            <a href="add_customer.php" class="btn-add-new"><i class="fas fa-plus"></i> Thêm khách hàng</a>
        </div>

        <?php if ($db_error): ?>
            <div style="background: #ffe6e6; color: #e74a3b; padding: 15px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #e74a3b;">
                <i class="fas fa-exclamation-triangle"></i> <b>Lỗi cơ sở dữ liệu:</b> <?= htmlspecialchars($db_error) ?>
            </div>
        <?php endif; ?>
        
        <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Khách hàng</th>
                    <th>Tên đăng nhập</th>
                    <th>Số điện thoại</th>
                    <th>Email</th>
                    <th style="text-align: center;">Số đơn đã đặt</th>
                    <th style="text-align: center;">Hành động</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result_customers && $result_customers->num_rows > 0): ?>
                    <?php while($row = $result_customers->fetch_assoc()): ?>
                    <tr>
                        <td>#<?= $row['id'] ?></td>
                        <td style="display: flex; align-items: center; font-weight: 500; color: #333;">
                            <div class="avatar-circle"><?= strtoupper(substr($row['fullname'], 0, 1)) ?></div>
                            <?= htmlspecialchars($row['fullname']) ?>
                        </td>
                        <td>@<?= htmlspecialchars($row['username']) ?></td>
                        <td style="font-weight: 500;"><?= htmlspecialchars($row['phone']) ?></td>
                        <td><?= htmlspecialchars($row['email']) ?: '<span style="color:#ccc;">Trống</span>' ?></td>
                        <td style="text-align: center;">
                            <span style="background: <?= $row['total_orders'] > 0 ? '#e8f5e9' : '#f8f9fc' ?>; color: <?= $row['total_orders'] > 0 ? '#28a745' : '#858796' ?>; padding: 5px 12px; border-radius: 20px; font-weight: bold; font-size: 12px;">
                                <?= $row['total_orders'] ?> đơn
                            </span>
                        </td>
                        <td style="text-align: center;">
                            <a href="delete_customer.php?id=<?= $row['id'] ?>" class="action-btn btn-delete" onclick="return confirm('Bạn chắc chắn muốn xóa khách hàng này?')" title="Xóa"><i class="fas fa-trash"></i></a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="7" style="text-align:center; padding: 30px;">Chưa có khách hàng nào đăng ký.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</body>
</html>