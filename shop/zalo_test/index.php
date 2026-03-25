<?php
// 1. Cấu hình thông số Sandbox
$config = [
    "app_id" => 2554,
    "key1" => "sdngKKJmqEMzvh5QQcdD2A9XBSKUNaYn",
    "key2" => "trMrHtvjo6myautxDUiAcYsVtaeQ8nhf",
    "endpoint" => "https://sb-openapi.zalopay.vn/v2/create"
];

// Kiểm tra xem có phải người dùng đang gửi yêu cầu thanh toán không
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['amount'])) {
// 2. Chuẩn bị dữ liệu đơn hàng
$embeddata = '{}'; // Dữ liệu riêng của bạn (JSON)
$items = '[]';     // Danh sách sản phẩm (JSON)
$transID = rand(0, 1000000); // Mã ngẫu nhiên

$order = [
    "app_id" => $config["app_id"],
    "app_time" => round(microtime(true) * 1000), // Thời gian hiện tại (milisecond)
    "app_trans_id" => date("ymd") . "_" . $transID, // Định dạng: YYMMDD_ID
    "app_user" => "demo_user",
    "item" => $items,
    "embed_data" => $embeddata,
    "amount" => (int)$_POST['amount'], // Lấy số tiền từ giao diện web gửi lên
    "description" => "Thanh toan don hang #" . $transID,
    "bank_code" => "zalopayapp",
    "callback_url" => "https://inductionless-maison-unrousing.ngrok-free.dev/zalo_test/callback.php"
];

// 3. Tạo chữ ký (Signature) - Công thức: app_id|app_trans_id|app_user|amount|app_time|embed_data|item
$data = $order["app_id"] . "|" . $order["app_trans_id"] . "|" . $order["app_user"] . "|" . $order["amount"]
    . "|" . $order["app_time"] . "|" . $order["embed_data"] . "|" . $order["item"];

$order["mac"] = hash_hmac("sha256", $data, $config["key1"]);

// 4. Gửi yêu cầu qua cURL
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $config["endpoint"]);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($order));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$result = curl_exec($ch);
curl_close($ch);

$response = json_decode($result, true);

// 5. Xử lý kết quả trả về
if (isset($response["return_code"]) && $response["return_code"] == 1) {
    // Chuyển hướng người dùng đến trang thanh toán của ZaloPay
    header("Location: " . $response["order_url"]);
    exit;
} else {
    echo "Lỗi: " . ($response["return_message"] ?? "Unknown Error");
}
}
?>

<!-- Phần giao diện Website của bạn -->
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Thanh toán đơn hàng</title>
    <style>body { font-family: sans-serif; padding: 50px; }</style>
</head>
<body>
    <h1>Giỏ hàng của bạn</h1>
    <p>Sản phẩm: Tài khoản Premium</p>
    
    <!-- Form gửi dữ liệu thanh toán lên chính file này -->
    <form method="post" action="">
        <label>Số tiền cần thanh toán:</label>
        <input type="number" name="amount" value="50000">
        <button type="submit" style="background: #008fe5; color: #fff; border: none; padding: 10px 20px; cursor: pointer;">Thanh toán qua ZaloPay</button>
    </form>
</body>
</html>