<?php
session_start();
include '../db.php';

// Kiểm tra đăng nhập admin
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit();
}

// Lấy danh sách sản phẩm
$sql_products = "SELECT * FROM products ORDER BY id DESC";
$result_products = $conn->query($sql_products);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Kho sản phẩm - TNM RACING SHOP</title>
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
        
        /* Action Buttons */
        .action-btn { width: 32px; height: 32px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; text-decoration: none; margin-right: 5px; transition: 0.2s; }
        .btn-edit { background: #e6f0ff; color: #4e73df; }
        .btn-edit:hover { background: #4e73df; color: white; }
        .btn-delete { background: #ffe6e6; color: #e74a3b; }
        .btn-delete:hover { background: #e74a3b; color: white; }

        /* Product Image */
        .product-thumb { width: 50px; height: 50px; object-fit: cover; border-radius: 8px; border: 1px solid #eee; }
        
        /* Best Seller Star */
        .star-icon { font-size: 18px; transition: 0.2s; }
        .star-icon:hover { transform: scale(1.2); }
    </style>
</head>
<body>

    <div class="sidebar">
        <div class="sidebar-brand">
            <i class="fas fa-cogs"></i> TNM RACING SHOP
        </div>
        <a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Doanh thu và đơn hàng</a>
        <a href="products.php" class="active"><i class="fas fa-boxes"></i> Kho sản phẩm</a>
        <a href="customers.php"><i class="fas fa-users"></i> Khách hàng</a>
        <a href="../index.php" target="_blank"><i class="fas fa-home"></i> Xem trang chủ</a>
        <a href="login.php?logout=1"><i class="fas fa-sign-out-alt"></i> Đăng xuất</a>
    </div>

    <div class="content">
        <div style="margin-bottom: 30px;">
            <h1 style="margin: 0; color: #333; font-weight: 600;">Kho sản phẩm</h1>
            <p style="margin: 5px 0 0; color: #888; font-size: 14px;">Quản lý và cập nhật danh mục hàng hóa</p>
        </div>
        
        <div class="section-title">
            <span><i class="fas fa-boxes" style="margin-right: 10px;"></i> Tất cả sản phẩm</span>
            <a href="add.php" class="btn-add-new"><i class="fas fa-plus"></i> Thêm sản phẩm</a>
        </div>
        
        <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Hình ảnh</th>
                    <th>Tên sản phẩm</th>
                    <th>Giá</th>
                    <th>Danh mục</th>
                    <th>Best Seller</th>
                    <th>Hành động</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = $result_products->fetch_assoc()): ?>
                <tr>
                    <td><?= $row['id'] ?></td>
                    <td>
                        <img src="<?= strpos($row['image'], 'http') === false ? '../' . $row['image'] : $row['image'] ?>" class="product-thumb">
                    </td>
                    <td style="font-weight: 500;"><?= $row['name'] ?></td>
                    <td style="color: var(--danger-color); font-weight: bold;"><?= number_format($row['price']) ?> đ</td>
                    <td><?= $row['category'] ?></td>
                    <td style="text-align: center;">
                        <a href="toggle_best_seller.php?id=<?= $row['id'] ?>" class="star-icon" style="text-decoration: none;">
                            <?= $row['is_best_seller'] ? '<i class="fas fa-star" style="color: #f6c23e;"></i>' : '<i class="far fa-star" style="color: #ccc;"></i>' ?>
                        </a>
                    </td>
                    <td>
                        <a href="edit.php?id=<?= $row['id'] ?>" class="action-btn btn-edit" title="Sửa"><i class="fas fa-pen"></i></a>
                        <a href="delete.php?id=<?= $row['id'] ?>" class="action-btn btn-delete" onclick="return confirm('Bạn chắc chắn muốn xóa?')" title="Xóa"><i class="fas fa-trash"></i></a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        </div>
    </div>
</body>
</html>