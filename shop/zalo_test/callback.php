<?php
$key2 = "trMrHtvjo6myautxDUiAcYsVtaeQ8nhf"; // Key 2 của Sandbox
$result = [];

try {
    $postdata = file_get_contents('php://input');
    $dataArr = json_decode($postdata, true);
    
    // Ghi log để kiểm tra dữ liệu ZaloPay gửi về
    file_put_contents('log_callback.txt', date("Y-m-d H:i:s") . " - " . $postdata . PHP_EOL, FILE_APPEND);

    $mac = hash_hmac("sha256", $dataArr["data"], $key2);

    $requestMac = $dataArr["mac"];

    // Kiểm tra xem dữ liệu ZaloPay gửi sang có đúng là từ ZaloPay không
    if (strcmp($mac, $requestMac) !== 0) {
        // Chữ ký không khớp (Dữ liệu giả mạo)
        $result["return_code"] = -1;
        $result["return_message"] = "mac not equal";
    } else {
        // Thanh toán thành công! 
        // Tại đây bạn sẽ viết Code để cộng tiền cho User hoặc cập nhật đơn hàng
        $dataJson = json_decode($dataArr["data"], true);
        
        $result["return_code"] = 1;
        $result["return_message"] = "success";
    }
} catch (Exception $e) {
    $result["return_code"] = 0; // Hệ thống lỗi
    $result["return_message"] = $e->getMessage();
}

// Trả về thông báo cho ZaloPay biết là mình đã nhận được tin
echo json_encode($result);