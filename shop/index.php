<?php
session_start(); // Bắt đầu session để đếm số lượng giỏ hàng
include 'db.php';

// Lấy danh mục từ URL (nếu có)
$category = isset($_GET['category']) ? $_GET['category'] : '';

// Lấy từ khóa tìm kiếm từ URL (nếu có)
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Lấy tham số sắp xếp từ URL
$sort = isset($_GET['sort']) ? $_GET['sort'] : '';
$sql_sort = "";
if ($sort == 'asc') {
    $sql_sort = " ORDER BY price ASC";
} elseif ($sort == 'desc') {
    $sql_sort = " ORDER BY price DESC";
}

if ($search) {
    // Logic tìm kiếm theo tên nhập vào
    $searchTerm = "%" . $search . "%";
    $stmt = $conn->prepare("SELECT * FROM products WHERE name LIKE ?" . $sql_sort);
    if ($stmt === false) die("Lỗi truy vấn SQL: " . $conn->error);
    $stmt->bind_param("s", $searchTerm);
    $stmt->execute();
    $result = $stmt->get_result();
} elseif ($category) {
    // Tìm sản phẩm thuộc danh mục HOẶC tên sản phẩm có chứa từ khóa (VD: bấm Mâm thì tìm cả tên có chữ "Mâm")
    $searchTerm = "%" . $category . "%";
    $stmt = $conn->prepare("SELECT * FROM products WHERE category = ? OR name LIKE ?" . $sql_sort);
    if ($stmt === false) {
        die("Lỗi truy vấn SQL: " . $conn->error);
    }
    $stmt->bind_param("ss", $category, $searchTerm);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    // Nếu không, lấy tất cả
    $sql = "SELECT * FROM products" . $sql_sort;
    $result = $conn->query($sql);
}

// Đếm số lượng trong giỏ hàng
$cart_count = 0;
if (isset($_SESSION['cart'])) {
    $cart_count = array_sum($_SESSION['cart']);
}

// Lấy danh sách sản phẩm bán chạy (Best Seller)
$sql_best = "SELECT * FROM products WHERE is_best_seller = 1 LIMIT 4";
$result_best = $conn->query($sql_best);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TNM RACING SHOP - Chuyên cung cấp phụ tùng xe máy</title>
    <link rel="stylesheet" href="style.css">
    <!-- Thêm FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>

    <header>
        <!-- Thanh điều hướng trên cùng (Top Nav) -->
        <div class="top-nav">
            <!-- Menu danh mục -->
            <div class="category-menu-wrapper">
                <button class="hamburger-btn" onclick="toggleCategoryMenu()">
                    <i class="fas fa-bars"></i> Danh mục
                </button>
                <div class="category-nav" id="categoryNav">
                    <a href="index.php" class="<?= !$category ? 'active' : '' ?>">Tất cả sản phẩm</a>
                    <a href="index.php?category=Đĩa" class="<?= $category == 'Đĩa' ? 'active' : '' ?>">Đĩa phanh</a>
                    <a href="index.php?category=Mâm" class="<?= $category == 'Mâm' ? 'active' : '' ?>">Mâm xe</a>
                    <a href="index.php?category=Pô" class="<?= $category == 'Pô' ? 'active' : '' ?>">Pô độ</a>
                    <a href="index.php?category=Phuộc" class="<?= $category == 'Phuộc' ? 'active' : '' ?>">Phuộc nhún</a>
                    
                    <!-- Liên hệ -->
                    <div style="border-top: 1px solid #eee; margin-top: 5px; padding-top: 5px;">
                        <div style="padding: 10px 20px; font-weight: 600; color: #333; font-size: 14px;">Liên hệ: Trọng</div>
                        <a href="tel:0564476437" style="display: flex; align-items: center; color: #333;">
                            <i class="fas fa-phone-alt" style="color: #28a745; margin-right: 10px; width: 20px; text-align: center;"></i> 0564476437
                        </a>
                        <div style="display: flex; align-items: center; padding: 10px 20px; gap: 15px;">
                            <a href="https://zalo.me/0564476437" target="_blank" title="Zalo: Trọng" style="padding: 0; border: none;"><img src="https://upload.wikimedia.org/wikipedia/commons/thumb/9/91/Icon_of_Zalo.svg/1024px-Icon_of_Zalo.svg.png" style="width: 28px; height: 28px;"></a>
                            <a href="https://t.me/0564476437" target="_blank" title="Telegram: Trọng" style="padding: 0; border: none;"><i class="fab fa-telegram" style="font-size: 28px; color: #0088cc;"></i></a>
                            <a href="https://www.facebook.com/" target="_blank" title="Facebook: Trọng" style="padding: 0; border: none;"><i class="fab fa-facebook" style="font-size: 28px; color: #1877f2;"></i></a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Thanh tìm kiếm -->
            <div class="search-container">
                <form action="index.php" method="GET" autocomplete="off" style="position: relative;">
                    <input type="text" name="search" id="searchInput" class="search-box" placeholder="Bạn đang tìm gì cho xế yêu?..." value="<?= htmlspecialchars($search) ?>">
                    <div id="suggestionBox" class="suggestion-list"></div>
                </form>
            </div>

            <!-- Nút giỏ hàng -->
            <div style="display: flex; align-items: center; gap: 10px;">
                <?php if(isset($_SESSION['user_id'])): ?>
                    <a href="profile.php" style="color: white; font-weight: 500; margin-right: 10px; font-size: 14px; text-decoration: none;" title="Xem hồ sơ cá nhân">Chào, <?= htmlspecialchars($_SESSION['user_name']) ?></a>
                    <a href="logout.php" class="cart-btn" style="color: white; text-decoration: none; background: transparent !important; border: 1px solid rgba(255,255,255,0.5) !important;">
                        <i class="fas fa-sign-out-alt"></i> Đăng xuất
                    </a>
                <?php else: ?>
                    <a href="login.php" class="cart-btn" style="color: white; text-decoration: none; background: transparent !important; border: 1px solid rgba(255,255,255,0.5) !important;">
                        <i class="fas fa-user"></i> Đăng nhập
                    </a>
                <?php endif; ?>
                <a href="check_order.php" class="cart-btn" style="color: white; text-decoration: none; background: rgba(231, 76, 60, 0.8) !important; border-color: transparent !important;">
                    <i class="fas fa-search"></i> Tra cứu đơn hàng
                </a>
                <a href="cart.php" class="cart-btn" style="color: white; text-decoration: none;">
                    <i class="fas fa-shopping-cart"></i> Giỏ hàng (<?= $cart_count ?>)
                </a>
            </div>
        </div>
        
        <div class="container">
            <h1>TNM RACING SHOP</h1>
            <p>Đẳng cấp đồ chơi xe máy - Uy tín tạo niềm tin</p>
        </div>
    </header>

    <div class="container">
        <!-- Bộ lọc sắp xếp giá -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding: 10px; background: white; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.05);">
            <div style="font-weight: 600; color: #555;">
                <?php if ($search): ?>
                    Kết quả tìm kiếm: "<?= htmlspecialchars($search) ?>"
                <?php elseif ($category): ?>
                    Danh mục: <?= htmlspecialchars($category) ?>
                <?php else: ?>
                    Tất cả sản phẩm
                <?php endif; ?>
            </div>
            <div>
                <span style="color: #888; font-size: 14px; margin-right: 10px;">Sắp xếp:</span>
                <select onchange="location = this.value;" style="padding: 5px 10px; border-radius: 5px; border: 1px solid #ddd; outline: none;">
                    <option value="index.php?<?= $category ? "category=$category&" : "" ?><?= $search ? "search=$search&" : "" ?>">Mặc định</option>
                    <option value="index.php?<?= $category ? "category=$category&" : "" ?><?= $search ? "search=$search&" : "" ?>sort=asc" <?= $sort == 'asc' ? 'selected' : '' ?>>Giá tăng dần</option>
                    <option value="index.php?<?= $category ? "category=$category&" : "" ?><?= $search ? "search=$search&" : "" ?>sort=desc" <?= $sort == 'desc' ? 'selected' : '' ?>>Giá giảm dần</option>
                </select>
            </div>
        </div>

        <!-- Hiển thị phần Sản phẩm bán chạy (Chỉ hiện khi không tìm kiếm/lọc để trang chủ gọn gàng, hoặc luôn hiện tùy ý) -->
        <?php if (!$search && !$category && $result_best && $result_best->num_rows > 0): ?>
        <div class="best-seller-section">
            <h2>
                <i class="fas fa-fire" style="color: #ff9800; margin-right: 10px;"></i> SẢN PHẨM BÁN CHẠY
            </h2>
            <div class="product-grid">
                <?php while($row_best = $result_best->fetch_assoc()): ?>
                    <div class="product-card" style="position: relative;">
                        <div style="position: absolute; top: 10px; left: 10px; background: linear-gradient(45deg, #ff9800, #f39c12); color: white; padding: 4px 12px; font-size: 12px; font-weight: bold; border-radius: 20px; z-index: 2; box-shadow: 0 2px 5px rgba(0,0,0,0.2);">HOT</div>
                        <img src="<?= $row_best["image"] ?>" alt="<?= $row_best["name"] ?>">
                        <div class="product-info">
                            <div class="product-name"><?= $row_best["name"] ?></div>
                            <div class="product-price"><?= number_format($row_best["price"], 0, ',', '.') ?> đ</div>
                            <a href="cart_action.php?action=add&id=<?= $row_best["id"] ?>" class="btn-buy"><i class="fas fa-cart-plus"></i> Thêm vào giỏ</a>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <div class="product-grid">
            <?php
            if ($result && $result->num_rows > 0) {
                // Lặp qua từng dòng dữ liệu
                while($row = $result->fetch_assoc()) {
                    // Định dạng tiền tệ Việt Nam
                    $price_formatted = number_format($row["price"], 0, ',', '.') . ' đ';
                    
                    echo '
                    <div class="product-card">
                        <img src="'.$row["image"].'" alt="'.$row["name"].'">
                        <div class="product-info">
                            <div class="product-name">'.$row["name"].'</div>
                            <div class="product-price">'.$price_formatted.'</div>
                            <a href="cart_action.php?action=add&id='.$row["id"].'" class="btn-buy"><i class="fas fa-cart-plus"></i> Thêm vào giỏ</a>
                        </div>
                    </div>
                    ';
                }
            } else {
                echo "<p>Chưa có sản phẩm nào.</p>";
            }
            ?>
        </div>
    </div>

    <footer>
        <p>&copy; 2024 TNM RACING SHOP.</p>
        <p style="margin-top: 5px; font-size: 13px; color: rgba(255,255,255,0.5);">
            Hỗ trợ khách hàng: 0564476437 (Zalo/Hotline)
        </p>
    </footer>

    <script>
        const searchInput = document.getElementById('searchInput');
        const suggestionBox = document.getElementById('suggestionBox');

        // Lắng nghe sự kiện khi gõ phím
        searchInput.addEventListener('keyup', function() {
            const term = this.value;
            if (term.length > 1) { // Chỉ tìm khi gõ trên 1 ký tự
                fetch('search_ajax.php?term=' + term)
                    .then(response => response.json())
                    .then(data => {
                        if (data.length > 0) {
                            let html = '';
                            data.forEach(item => {
                                html += `<div class="suggestion-item" onclick="selectSuggestion('${item}')">${item}</div>`;
                            });
                            suggestionBox.innerHTML = html;
                            suggestionBox.style.display = 'block';
                        } else {
                            suggestionBox.style.display = 'none';
                        }
                    });
            } else {
                suggestionBox.style.display = 'none';
            }
        });

        function selectSuggestion(value) {
            searchInput.value = value;
            suggestionBox.style.display = 'none';
            searchInput.parentElement.submit(); // Tự động submit form khi chọn gợi ý
        }

        // Ẩn gợi ý khi click ra ngoài
        document.addEventListener('click', function(e) {
            if (e.target !== searchInput && e.target !== suggestionBox) {
                suggestionBox.style.display = 'none';
            }
        });

        // Toggle menu danh mục (Hamburger)
        function toggleCategoryMenu() {
            document.getElementById("categoryNav").classList.toggle("show");
        }

        // Đóng menu khi click ra ngoài nút hamburger
        window.addEventListener('click', function(e) {
            if (!e.target.matches('.hamburger-btn')) {
                var dropdown = document.getElementById("categoryNav");
                if (dropdown && dropdown.classList.contains('show')) {
                    dropdown.classList.remove('show');
                }
            }
        });
    </script>
</body>
</html>

<?php
if(isset($conn)) $conn->close();
?>