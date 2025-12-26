<?php
require_once 'config/db.php';
include 'includes/header.php';

$month = $_GET['month'] ?? date('m');
$year = $_GET['year'] ?? date('Y');
$data = [];

// Gọi SP báo cáo khi tải trang
try {
    $stmt = $conn->prepare("EXEC sp_BaoCaoSuDungThuoc @Month = ?, @Year = ?");
    $stmt->execute([$month, $year]);
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // Xử lý lỗi
}

include 'includes/sidebar.php';
?>

<div class="content">
    <h2>Báo Cáo Sử Dụng Thuốc</h2>

    <div class="table-box" style="margin-bottom: 20px;">
        <form method="GET" style="display:flex; gap:10px; align-items:center;">
            <label>Tháng:</label>
            <input type="number" name="month" min="1" max="12" value="<?= $month ?>" style="padding:5px; width:60px;">
            <label>Năm:</label>
            <input type="number" name="year" min="2000" max="2100" value="<?= $year ?>" style="padding:5px; width:80px;">
            <button type="submit" style="padding:6px 15px; background:#17a2b8; color:white; border:none; cursor:pointer;">Xem Báo Cáo</button>
        </form>
    </div>

    <div class="table-box">
        <table>
            <thead>
                <tr style="background:#e9ecef;">
                    <th>Mã Thuốc</th>
                    <th>Tên Thuốc</th>
                    <th>Đơn Vị</th>
                    <th>Số Lần Kê</th>
                    <th>Tổng Số Lượng Dùng</th>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($data)): ?>
                    <tr><td colspan="5" style="text-align:center; padding:20px;">Không có dữ liệu trong tháng này.</td></tr>
                <?php else: ?>
                    <?php foreach($data as $row): ?>
                    <tr>
                        <td>#<?= $row['Mã Thuốc'] ?></td>
                        <td style="font-weight:bold; color:#007bff;"><?= $row['Tên Thuốc'] ?></td>
                        <td><?= $row['Đơn Vị'] ?></td>
                        <td><?= $row['Số Lần Kê'] ?> đơn</td>
                        <td style="font-weight:bold; color:#dc3545;"><?= $row['Tổng Số Lượng Kê'] ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>