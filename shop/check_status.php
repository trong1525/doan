<?php
include 'db.php';

$code = isset($_GET['code']) ? $_GET['code'] : '';

$stmt = $conn->prepare("SELECT status FROM transaction_logs WHERE order_code = ?");
$stmt->bind_param("s", $code);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    echo json_encode(['status' => $row['status']]);
} else {
    echo json_encode(['status' => 'not_found']);
}
?>