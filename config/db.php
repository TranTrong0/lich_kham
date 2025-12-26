<?php
$serverName = "LOCALHOST";
$database = "ClinicManagementDB";
$uid = "TranTrong";
$pwd = "Trong@2003";
$CharacterSet = "UTF-8";

try {
    // Kết nối bằng PDO
    $conn = new PDO("sqlsrv:Server=$serverName;Database=$database", $uid, $pwd);
    // Thiết lập chế độ báo lỗi: Ném ra Exception khi có lỗi SQL
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Lỗi kết nối Database: " . $e->getMessage());
}
?>