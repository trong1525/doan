<?php
include 'db.php';

if (isset($_GET['term'])) {
    $term = "%" . $_GET['term'] . "%";
    // Tìm kiếm tên sản phẩm gần đúng, giới hạn 5 kết quả để gợi ý
    $stmt = $conn->prepare("SELECT name FROM products WHERE name LIKE ? LIMIT 5");
    $stmt->bind_param("s", $term);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $suggestions = [];
    while($row = $result->fetch_assoc()) {
        $suggestions[] = $row['name'];
    }
    
    echo json_encode($suggestions);
}
?>