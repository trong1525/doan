<?php
session_start();
include '../db.php';

// Kiểm tra đăng nhập admin
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit();
}

// Tính tổng doanh thu
$sql_revenue = "SELECT SUM(total_money) as revenue FROM orders";
$result_revenue = $conn->query($sql_revenue);
$revenue = 0;
if ($result_revenue) {
    $revenue = $result_revenue->fetch_assoc()['revenue'] ?? 0;
}

// --- THỐNG KÊ DOANH THU THEO THỜI GIAN ---
// Doanh thu Hôm nay
$sql_today = "SELECT SUM(total_money) as revenue FROM orders WHERE DATE(created_at) = CURDATE()";
$rev_today = ($conn->query($sql_today)->fetch_assoc()['revenue']) ?? 0;

// Doanh thu Tháng này
$sql_month = "SELECT SUM(total_money) as revenue FROM orders WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())";
$rev_month = ($conn->query($sql_month)->fetch_assoc()['revenue']) ?? 0;

// Doanh thu Năm nay
$sql_year = "SELECT SUM(total_money) as revenue FROM orders WHERE YEAR(created_at) = YEAR(CURDATE())";
$rev_year = ($conn->query($sql_year)->fetch_assoc()['revenue']) ?? 0;

// Dữ liệu biểu đồ (Thống kê theo từng ngày trong tháng hiện tại)
$days_in_month = date('t');
$daily_revenue = array_fill(1, $days_in_month, 0); 
$sql_chart = "SELECT DAY(created_at) as day, SUM(total_money) as total FROM orders WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE()) GROUP BY DAY(created_at)";
$result_chart = $conn->query($sql_chart);
if ($result_chart) {
    while ($row = $result_chart->fetch_assoc()) {
        $daily_revenue[$row['day']] = $row['total'];
    }
}
$chart_data_json = json_encode(array_values($daily_revenue));
$chart_labels = [];
for ($i = 1; $i <= $days_in_month; $i++) {
    $chart_labels[] = "Ngày " . $i;
}
$chart_labels_json = json_encode($chart_labels);

// Lấy danh sách đơn hàng (Mới nhất lên đầu)
$sql_orders = "SELECT * FROM orders ORDER BY created_at DESC";
$result_orders = $conn->query($sql_orders);

// Lấy danh sách sản phẩm (Chức năng cũ)
$sql_products = "SELECT * FROM products ORDER BY id DESC";
$result_products = $conn->query($sql_products);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản trị - TNM RACING SHOP</title>
    <!-- Nhúng Font Google & FontAwesome -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        :root {
            --primary-color: #4e73df;
            --secondary-color: #858796;
            --success-color: #1cc88a;
            --info-color: #36b9cc;
            --warning-color: #f6c23e;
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
        
        /* Cards */
        .card-box { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 25px; margin-bottom: 40px; }
        .card { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); display: flex; justify-content: space-between; align-items: center; transition: transform 0.3s; border-left: 5px solid transparent; }
        .card:hover { transform: translateY(-5px); }
        .card-info h3 { margin: 0 0 5px 0; color: var(--secondary-color); font-size: 12px; text-transform: uppercase; font-weight: 700; letter-spacing: 0.5px; }
        .card-info .number { font-size: 24px; font-weight: 700; color: #333; }
        .card-icon { font-size: 30px; opacity: 0.3; }
        
        .card.primary { border-left-color: var(--primary-color); }
        .card.primary .number { color: var(--primary-color); }
        .card.success { border-left-color: var(--success-color); }
        .card.success .number { color: var(--success-color); }
        .card.info { border-left-color: var(--info-color); }
        .card.info .number { color: var(--info-color); }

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
        
        /* Badges */
        .badge { padding: 6px 12px; border-radius: 30px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; }
        .bg-cod { background: #eaecf4; color: #5a5c69; }
        .bg-momo { background: #ffeef3; color: #e91e63; }
        .bg-zalo { background: #e6f0ff; color: #0068ff; }
        
        /* Action Buttons */
        .action-btn { width: 32px; height: 32px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; text-decoration: none; margin-right: 5px; transition: 0.2s; }
        .btn-edit { background: #e6f0ff; color: #4e73df; }
        .btn-edit:hover { background: #4e73df; color: white; }
        .btn-delete { background: #ffe6e6; color: #e74a3b; }
        .btn-delete:hover { background: #e74a3b; color: white; }
        .btn-view { color: #4e73df; font-weight: 500; text-decoration: none; font-size: 13px; }
        .btn-view:hover { text-decoration: underline; }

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
        <a href="dashboard.php" class="active"><i class="fas fa-tachometer-alt"></i> Doanh thu và đơn hàng</a>
        <a href="products.php"><i class="fas fa-boxes"></i> Kho sản phẩm</a>
        <a href="customers.php"><i class="fas fa-users"></i> Khách hàng</a>
        <a href="../index.php" target="_blank"><i class="fas fa-home"></i> Xem trang chủ</a>
        <a href="login.php?logout=1"><i class="fas fa-sign-out-alt"></i> Đăng xuất</a>
    </div>

    <div class="content">
        <div style="margin-bottom: 30px;">
            <h1 style="margin: 0; color: #333; font-weight: 600;">Dashboard</h1>
            <p style="margin: 5px 0 0; color: #888; font-size: 14px;">Chào mừng quay trở lại trang quản trị.</p>
        </div>
        
        <!-- Thống kê doanh thu -->
        <div class="section-title">
            <span><i class="fas fa-chart-pie" style="margin-right: 10px;"></i> Thống kê doanh thu</span>
        </div>
        <div class="card-box">
            <div class="card success">
                <div class="card-info">
                    <h3>Hôm nay</h3>
                    <div class="number"><?= number_format($rev_today) ?> đ</div>
                </div>
                <div class="card-icon"><i class="fas fa-calendar-day"></i></div>
            </div>
            <div class="card info">
                <div class="card-info">
                    <h3>Tháng này</h3>
                    <div class="number"><?= number_format($rev_month) ?> đ</div>
                </div>
                <div class="card-icon"><i class="fas fa-calendar-alt"></i></div>
            </div>
            <div class="card" style="border-left-color: var(--warning-color);">
                <div class="card-info">
                    <h3 style="color: var(--warning-color);">Năm nay</h3>
                    <div class="number" style="color: var(--warning-color);"><?= number_format($rev_year) ?> đ</div>
                </div>
                <div class="card-icon" style="color: var(--warning-color);"><i class="fas fa-calendar-check"></i></div>
            </div>
            <div class="card primary">
                <div class="card-info">
                    <h3>Tổng doanh thu</h3>
                    <div class="number"><?= number_format($revenue) ?> đ</div>
                </div>
                <div class="card-icon"><i class="fas fa-dollar-sign"></i></div>
            </div>
        </div>

        <!-- Biểu đồ doanh thu -->
        <div class="section-title">
            <span><i class="fas fa-chart-bar" style="margin-right: 10px;"></i> Biểu đồ doanh thu tháng <?= date('m/Y') ?></span>
        </div>
        <div style="background: white; padding: 20px; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); margin-bottom: 40px;">
            <canvas id="revenueChart" height="80"></canvas>
        </div>

        <!-- Tổng quan dữ liệu -->
        <div class="section-title">
            <span><i class="fas fa-box" style="margin-right: 10px;"></i> Tổng quan cửa hàng</span>
        </div>
        <div class="card-box">
            <div class="card primary">
                <div class="card-info">
                    <h3>Tổng đơn hàng</h3>
                    <div class="number"><?= $result_orders ? $result_orders->num_rows : 0 ?></div>
                </div>
                <div class="card-icon"><i class="fas fa-shopping-cart"></i></div>
            </div>
            <div class="card info">
                <div class="card-info">
                    <h3>Sản phẩm</h3>
                    <div class="number"><?= $result_products ? $result_products->num_rows : 0 ?></div>
                </div>
                <div class="card-icon"><i class="fas fa-box-open"></i></div>
            </div>
        </div>

        <div class="section-title">
            <span><i class="fas fa-list-alt" style="margin-right: 10px;"></i> Đơn hàng gần đây</span>
        </div>
        
        <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Mã ĐH</th>
                    <th>Ngày đặt</th>
                    <th>Khách hàng</th>
                    <th>Số điện thoại</th>
                    <th>Tổng tiền</th>
                    <th>Thanh toán</th>
                    <th>Hành động</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                if ($result_orders && $result_orders->num_rows > 0):
                    while($order = $result_orders->fetch_assoc()): 
                ?>
                <tr>
                    <td style="font-weight: bold;">#<?= $order['id'] ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></td>
                    <td>
                        <b><?= $order['customer_name'] ?></b><br>
                        <small><?= $order['address'] ?></small>
                    </td>
                    <td><?= $order['phone'] ?></td>
                    <td style="color: #d32f2f; font-weight: bold;"><?= number_format($order['total_money']) ?> đ</td>
                    <td>
                        <?php 
                            $method = $order['payment_method'];
                            $class = ($method == 'zalopay') ? 'bg-zalo' : (($method == 'momo') ? 'bg-momo' : 'bg-cod');
                            $label = ($method == 'zalopay') ? 'Đã thanh toán' : (($method == 'momo') ? 'Chuyển khoản' : 'COD');
                            $label = ($method == 'zalopay') ? 'Đã thanh toán bằng ZaloPay' : (($method == 'momo') ? 'Đã thanh toán bằng MoMo' : 'Thanh toán khi nhận hàng');
                        ?>
                        <span class="badge <?= $class ?>"><?= $label ?></span>
                    </td>
                    <td>
                        <span class="badge" style="background-color: #28a745; color: white;">Giao hàng thành công</span>
                    </td>
                </tr>
                <?php endwhile; 
                else: ?>
                    <tr><td colspan="7" style="text-align:center; color: red;">Chưa có đơn hàng nào hoặc chưa tạo bảng 'orders' trong CSDL</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>

<!-- Script khởi tạo biểu đồ Chart.js -->
<script>
    const ctx = document.getElementById('revenueChart').getContext('2d');
    const revenueChart = new Chart(ctx, {
        type: 'line', // Biểu đồ dạng đường
        data: {
            labels: <?= $chart_labels_json ?>,
            datasets: [{
                label: 'Doanh thu (VNĐ)',
                data: <?= $chart_data_json ?>,
                backgroundColor: 'rgba(78, 115, 223, 0.1)',
                borderColor: 'rgba(78, 115, 223, 1)',
                pointBackgroundColor: 'rgba(78, 115, 223, 1)',
                pointBorderColor: '#fff',
                pointHoverBackgroundColor: '#fff',
                pointHoverBorderColor: 'rgba(78, 115, 223, 1)',
                borderWidth: 2,
                tension: 0.3, // Làm cong các nét đứt gãy cho biểu đồ mềm mại hơn
                fill: true
            }]
        },
        options: {
            responsive: true,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) { return value.toLocaleString('vi-VN') + ' đ'; }
                    }
                }
            },
            plugins: {
                tooltip: {
                    callbacks: {
                        label: function(context) { return context.raw.toLocaleString('vi-VN') + ' đ'; }
                    }
                }
            }
        }
    });
</script>
</body>
</html>