<?php
/**
 * TRANG QUẢN LÝ LỊCH LÀM VIỆC (ADMIN)
 * Đã chuẩn hóa dữ liệu: Sử dụng Tiếng Việt (Thứ 2, Thứ 3...) và Định dạng 24h
 */
header('Content-Type: text/html; charset=utf-8');

require_once 'config/db.php';
include 'includes/header.php';
include 'includes/sidebar.php';

// --- 1. CHECK QUYỀN ---
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'Admin') {
    echo "<div class='content'><div class='alert alert-danger'>🚫 Bạn không có quyền truy cập trang này.</div></div>"; 
    include 'includes/footer.php'; 
    exit();
}

$message = '';
$error = '';

// --- 2. XỬ LÝ FORM (Thêm/Xóa) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        if (isset($_POST['action']) && $_POST['action'] == 'add') {
            // Dữ liệu gửi lên từ form giờ đã là "Thứ 2", "Thứ 3"... chuẩn theo DB
            $stmt = $conn->prepare("EXEC sp_AddSchedule @DoctorId=?, @DayOfWeek=?, @StartTime=?, @EndTime=?");
            $stmt->execute([
                $_POST['doctor_id'], 
                $_POST['day_of_week'], 
                $_POST['start_time'], 
                $_POST['end_time']
            ]);
            $message = "✅ Đã thêm lịch làm việc thành công!";
        } elseif (isset($_POST['action']) && $_POST['action'] == 'delete') {
            $stmt = $conn->prepare("EXEC sp_DeleteSchedule @ScheduleId=?");
            $stmt->execute([$_POST['schedule_id']]);
            $message = "🗑️ Đã xóa lịch làm việc!";
        }
    } catch (PDOException $e) {
        $rawError = $e->getMessage();
        // Xử lý thông báo lỗi cho gọn
        $parts = explode("] ", $rawError);
        $error = "❌ " . end($parts);
    }
}

// --- 3. LẤY DỮ LIỆU HIỂN THỊ ---
// Lấy danh sách bác sĩ
$doctors = $conn->query("SELECT d.doctor_id, u.full_name FROM Doctors d JOIN Users u ON d.user_id = u.user_id")->fetchAll(PDO::FETCH_ASSOC);

// Lấy lịch làm việc & Sắp xếp theo thứ tự tuần Việt Nam
// Lưu ý: SQL Server sắp xếp text nên phải dùng CASE để Thứ 2 lên đầu, CN xuống cuối
$sqlGetSchedules = "
    SELECT * FROM v_DoctorSchedules 
    ORDER BY 
    CASE 
        WHEN day_of_week = N'Thứ 2' THEN 2
        WHEN day_of_week = N'Thứ 3' THEN 3
        WHEN day_of_week = N'Thứ 4' THEN 4
        WHEN day_of_week = N'Thứ 5' THEN 5
        WHEN day_of_week = N'Thứ 6' THEN 6
        WHEN day_of_week = N'Thứ 7' THEN 7
        WHEN day_of_week = N'Chủ Nhật' THEN 8
        ELSE 9 -- Các trường hợp lỗi hoặc tiếng Anh cũ
    END ASC, 
    start_time ASC
";
$schedules = $conn->query($sqlGetSchedules)->fetchAll(PDO::FETCH_ASSOC);

// --- HÀM HỖ TRỢ: TẠO GIỜ 24H ---
function generateTimeOptions($defaultTime = '') {
    $start = strtotime('06:00');
    $end   = strtotime('22:00');
    $html  = '';
    // Bước nhảy 30 phút
    for ($i = $start; $i <= $end; $i += 1800) { 
        $time24 = date('H:i', $i); // VD: 14:30
        $selected = ($time24 == $defaultTime) ? 'selected' : '';
        $html .= "<option value='$time24' $selected>$time24</option>";
    }
    return $html;
}
?>

<div class="content">
    <h2 style="border-bottom: 2px solid #007bff; padding-bottom: 10px;">📅 Quản Lý Lịch Làm Việc Bác Sĩ</h2>
    
    <?php if($message): ?>
        <div style="color:#155724; background:#d4edda; border-color:#c3e6cb; padding:15px; margin-bottom:20px; border-radius:5px;">
            <?= $message ?>
        </div>
    <?php endif; ?>
    
    <?php if($error): ?>
        <div style="color:#721c24; background:#f8d7da; border-color:#f5c6cb; padding:15px; margin-bottom:20px; border-radius:5px;">
            <?= $error ?>
        </div>
    <?php endif; ?>

    <div style="display:flex; gap:20px; flex-wrap: wrap;">
        
        <div class="table-box" style="flex:1; min-width: 300px; height:fit-content; background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1);">
            <h3 style="margin-top:0; color: #007bff;">➕ Đăng Ký Lịch Mới</h3>
            <form method="POST">
                <input type="hidden" name="action" value="add">
                
                <div style="margin-bottom: 15px;">
                    <label style="font-weight:bold;">Chọn Bác sĩ:</label>
                    <select name="doctor_id" required style="width:100%; padding:10px; border:1px solid #ddd; border-radius:4px;">
                        <option value="">-- Chọn bác sĩ --</option>
                        <?php foreach($doctors as $d): ?>
                            <option value="<?= $d['doctor_id'] ?>"><?= $d['full_name'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div style="margin-bottom: 15px;">
                    <label style="font-weight:bold;">Ngày trong tuần:</label>
                    <select name="day_of_week" required style="width:100%; padding:10px; border:1px solid #ddd; border-radius:4px;">
                        <option value="Thứ 2">Thứ 2</option>
                        <option value="Thứ 3">Thứ 3</option>
                        <option value="Thứ 4">Thứ 4</option>
                        <option value="Thứ 5">Thứ 5</option>
                        <option value="Thứ 6">Thứ 6</option>
                        <option value="Thứ 7">Thứ 7</option>
                        <option value="Chủ Nhật">Chủ Nhật</option>
                    </select>
                </div>

                <div style="display:flex; gap:10px; margin-bottom: 15px;">
                    <div style="flex:1;">
                        <label style="font-weight:bold;">Từ giờ:</label>
                        <select name="start_time" required style="width:100%; padding:10px; border:1px solid #ddd; border-radius:4px;">
                            <?= generateTimeOptions() ?>
                        </select>
                    </div>
                    <div style="flex:1;">
                        <label style="font-weight:bold;">Đến giờ:</label>
                        <select name="end_time" required style="width:100%; padding:10px; border:1px solid #ddd; border-radius:4px;">
                            <?= generateTimeOptions() ?>
                        </select>
                    </div>
                </div>

                <button type="submit" style="background:#007bff; color:white; padding:12px; border:none; cursor:pointer; width:100%; font-weight:bold; border-radius:4px;">💾 Lưu Lịch Làm Việc</button>
            </form>
        </div>

        <div class="table-box" style="flex:2; min-width: 400px; background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1);">
            <h3 style="margin-top:0; color: #28a745;">📋 Danh Sách Lịch Đã Xếp</h3>
            <table style="width:100%; border-collapse:collapse;">
                <thead>
                    <tr style="background:#f8f9fa; border-bottom: 2px solid #dee2e6;">
                        <th style="padding:10px; text-align:left;">Thứ</th>
                        <th style="padding:10px; text-align:left;">Bác sĩ</th>
                        <th style="padding:10px; text-align:left;">Thời gian</th>
                        <th style="padding:10px; text-align:center;">Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($schedules) > 0): ?>
                        <?php foreach($schedules as $s): ?>
                        <tr style="border-bottom:1px solid #eee;">
                            <td style="padding:10px; font-weight:bold; color:#007bff;">
                                <?= htmlspecialchars($s['day_of_week']) ?>
                            </td>
                            <td style="padding:10px;">
                                <b>BS. <?= htmlspecialchars($s['doctor_name']) ?></b><br>
                                <span style="font-size:0.9em; color:#666;"><?= htmlspecialchars($s['specialty']) ?></span>
                            </td>
                            <td style="padding:10px;">
                                <span style="background:#e9ecef; padding:5px 10px; border-radius:20px; font-weight:600; color:#495057;">
                                    <?= date('H:i', strtotime($s['start_time'])) ?> - <?= date('H:i', strtotime($s['end_time'])) ?>
                                </span>
                            </td>
                            <td style="padding:10px; text-align:center;">
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Bạn chắc chắn muốn xóa lịch này?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="schedule_id" value="<?= $s['schedule_id'] ?>">
                                    <button type="submit" style="background:#dc3545; color:white; border:none; padding:5px 10px; cursor:pointer; border-radius:3px; font-size: 0.9em;">Xóa</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align:center; padding:20px; color:#666;">Chưa có lịch làm việc nào được tạo.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>