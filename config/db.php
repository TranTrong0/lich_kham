<?php
$serverName = "LOCALHOST";
$database = "ClinicManagementDB";
$uid = "TranTrong";
$pwd = "Trong@2003";
$CharacterSet = "UTF-8";

$serverName = getenv('DB_SERVER') !== false ? getenv('DB_SERVER') : $local_server;
$uid        = getenv('DB_USER')   !== false ? getenv('DB_USER')   : $local_user;
$pwd        = getenv('DB_PASS')   !== false ? getenv('DB_PASS')   : $local_pass;

// try {
//     // Kết nối bằng PDO
//     $conn = new PDO("sqlsrv:Server=$serverName;Database=$database", $uid, $pwd);
//     // Thiết lập chế độ báo lỗi: Ném ra Exception khi có lỗi SQL
//     $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
// } catch(PDOException $e) {
//     die("Lỗi kết nối Database: " . $e->getMessage());
// }
// 
try {
    // Kiểm tra xem có đang chạy Docker không để thêm TrustServerCertificate
    // Máy thật thường không cần cái này, nhưng Docker SQL Server bắt buộc cần
    $extraParams = "";
    if (getenv('IS_DOCKER') === 'true') {
        $extraParams = ";TrustServerCertificate=true";
    }

    $dsn = "sqlsrv:Server=$serverName;Database=$database" . $extraParams;
    
    $conn = new PDO($dsn, $uid, $pwd);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
} catch(PDOException $e) {
    die("Lỗi kết nối Database (" . ($serverName) . "): " . $e->getMessage());
}
?>