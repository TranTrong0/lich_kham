<?php
// BƯỚC 1: KHAI BÁO THÔNG TIN MÁY CÁ NHÂN (PHẢI ĐẶT Ở TRÊN CÙNG)
// ----------------------------------------------------------------
$local_server = "LOCALHOST";
$local_user   = "TranTrong";
$local_pass   = "Trong@2003";
$database     = "ClinicManagementDB"; 

// BƯỚC 2: LOGIC TỰ ĐỘNG NHẬN DIỆN MÔI TRƯỜNG
// ----------------------------------------------------------------
// Máy sẽ kiểm tra: Nếu biến môi trường DB_SERVER có tồn tại (tức là đang chạy Docker)
// thì dùng biến môi trường. Nếu không (đang chạy máy thật) thì dùng biến $local_... ở trên.

$serverName = getenv('DB_SERVER') !== false ? getenv('DB_SERVER') : $local_server;
$uid        = getenv('DB_USER')   !== false ? getenv('DB_USER')   : $local_user;
$pwd        = getenv('DB_PASS')   !== false ? getenv('DB_PASS')   : $local_pass;

try {
    // BƯỚC 3: CẤU HÌNH KẾT NỐI
    // ----------------------------------------------------------------
    $options = "";
    
    // Nếu phát hiện đang chạy Docker (có biến IS_DOCKER), thêm cấu hình bỏ qua SSL
    if (getenv('IS_DOCKER') === 'true') {
        $options = ";TrustServerCertificate=true";
    }

    // Chuỗi kết nối (Connection String)
    $dsn = "sqlsrv:Server=$serverName;Database=$database" . $options;
    
    // Tạo kết nối PDO
    $conn = new PDO($dsn, $uid, $pwd);
    
    // Thiết lập chế độ báo lỗi
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // (Tùy chọn) Bỏ comment dòng dưới để test xem đang kết nối vào đâu
    // echo "Đang kết nối tới: " . $serverName;
    
} catch(PDOException $e) {
    // Hiển thị lỗi rõ ràng nếu không kết nối được
    die("Lỗi kết nối Database (" . $serverName . "): " . $e->getMessage());
}
?>