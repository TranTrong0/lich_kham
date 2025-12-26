<?php
/**
 * TRANG LỊCH SỬ KÊ ĐƠN CHI TIẾT
 */
require_once 'config/db.php';
include 'includes/header.php';
include 'includes/sidebar.php';

// Check quyền: Admin và Bác sĩ được xem
if (!isset($_SESSION['role']) || ($_SESSION['role'] != 'Admin' && $_SESSION['role'] != 'Doctor')) {
    echo "<div class='content'>🚫 Bạn không có quyền truy cập.</div>"; include 'includes/footer.php'; exit();
}

// Xử lý tìm kiếm
$keyword = $_GET['keyword'] ?? '';

// Lấy dữ liệu
try {
    $sql = "EXEC sp_XemLichSuKeDon @Keyword = ?";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$keyword]);
    $raw_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // --- XỬ LÝ GỘP DÒNG CHO ĐẸP ---
    // Vì SQL trả về nhiều dòng cho 1 lần khám (do có nhiều thuốc),
    // ta cần gom nhóm theo 'encounter_id' để hiển thị giao diện không bị rối.
    $grouped_data = [];
    foreach ($raw_data as $row) {
        $id = $row['encounter_id'];
        if (!isset($grouped_data[$id])) {
            $grouped_data[$id] = [
                'info' => [
                    'ThoiGian' => $row['ThoiGianKham'],
                    'BenhNhan' => $row['TenBenhNhan'],
                    'SDT' => $row['SDT_BenhNhan'],
                    'BacSi' => $row['TenBacSi'],
                    'ChanDoan' => $row['ChanDoan']
                ],
                'drugs' => []
            ];
        }
        $grouped_data[$id]['drugs'][] = [
            'TenThuoc' => $row['TenThuoc'],
            'SoLuong' => $row['SoLuong'],
            'DonVi' => $row['DonVi'],
            'CachDung' => $row['CachDung']
        ];
    }

} catch (PDOException $e) {
    echo "Lỗi: " . $e->getMessage();
}
?>

<div class="content">
    <h2 style="border-bottom: 2px solid #007bff; padding-bottom: 10px;">💊 Lịch Sử Kê Đơn Chi Tiết</h2>

    <div style="margin-bottom: 20px; background:white; padding:15px; border-radius:8px; box-shadow:0 2px 5px rgba(0,0,0,0.1);">
        <form method="GET" style="display:flex; gap:10px;">
            <input type="text" name="keyword" value="<?= htmlspecialchars($keyword) ?>" placeholder="🔍 Nhập tên bệnh nhân hoặc bác sĩ..." style="flex:1; padding:10px; border:1px solid #ddd; border-radius:4px;">
            <button type="submit" style="background:#007bff; color:white; padding:10px 20px; border:none; border-radius:4px; cursor:pointer;">Tìm kiếm</button>
            <?php if($keyword): ?>
                <a href="prescription_history.php" style="background:#6c757d; color:white; padding:10px 20px; text-decoration:none; border-radius:4px; line-height:1.5;">Hủy lọc</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="table-box" style="background:white; padding:20px; border-radius:8px; box-shadow:0 2px 5px rgba(0,0,0,0.1);">
        <table style="width:100%; border-collapse:collapse;">
            <thead>
                <tr style="background:#f8f9fa; border-bottom:2px solid #dee2e6;">
                    <th style="padding:10px; text-align:left; width: 15%;">Thời Gian / Bác Sĩ</th>
                    <th style="padding:10px; text-align:left; width: 20%;">Bệnh Nhân</th>
                    <th style="padding:10px; text-align:left; width: 20%;">Chẩn Đoán</th>
                    <th style="padding:10px; text-align:left;">Chi Tiết Thuốc Đã Kê</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($grouped_data)): ?>
                    <tr><td colspan="4" style="padding:20px; text-align:center;">Không tìm thấy dữ liệu nào.</td></tr>
                <?php else: ?>
                    <?php foreach ($grouped_data as $encounter): ?>
                        <tr style="border-bottom:1px solid #eee;">
                            <td style="padding:15px; vertical-align:top;">
                                <strong><?= date('H:i d/m/Y', strtotime($encounter['info']['ThoiGian'])) ?></strong><br>
                                <span style="color:#007bff; font-size:0.9em;"><?= htmlspecialchars($encounter['info']['BacSi']) ?></span>
                            </td>

                            <td style="padding:15px; vertical-align:top;">
                                <b><?= htmlspecialchars($encounter['info']['BenhNhan']) ?></b><br>
                                <small>☎ <?= htmlspecialchars($encounter['info']['SDT']) ?></small>
                            </td>

                            <td style="padding:15px; vertical-align:top; color:#dc3545; font-weight:500;">
                                <?= htmlspecialchars($encounter['info']['ChanDoan']) ?>
                            </td>

                            <td style="padding:10px; vertical-align:top; background:#fdfdfd;">
                                <table style="width:100%; font-size:0.95em;">
                                    <?php foreach ($encounter['drugs'] as $drug): ?>
                                        <tr>
                                            <td style="padding:4px 0; border-bottom:1px dashed #eee;">
                                                <b><?= htmlspecialchars($drug['TenThuoc']) ?></b>
                                            </td>
                                            <td style="padding:4px 10px; border-bottom:1px dashed #eee; width:80px; text-align:right;">
                                                <span style="background:#e9ecef; padding:2px 6px; border-radius:4px; font-weight:bold;">
                                                    <?= $drug['SoLuong'] ?> <?= $drug['DonVi'] ?>
                                                </span>
                                            </td>
                                            <td style="padding:4px 0 4px 10px; border-bottom:1px dashed #eee; color:#666; font-style:italic;">
                                                <?= htmlspecialchars($drug['CachDung']) ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </table>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>