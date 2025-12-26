<?php
require_once 'config/db.php';       // 1. Kết nối DB
require_once 'includes/functions.php'; // 2. Gọi thư viện hàm

// Kiểm tra đăng nhập (An toàn)
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php"); exit();
}

include 'includes/header.php';      // 3. Load Header
include 'includes/sidebar.php';     // 4. Load Sidebar

// --- XỬ LÝ DỮ LIỆU ---
$keyword = $_GET['keyword'] ?? '';
$date = $_GET['date'] ?? '';
$role = $_SESSION['role']; // Lấy quyền hạn hiện tại

// Gọi hàm lấy dữ liệu
// Nếu là Admin thì lấy thống kê, nếu không thì trả về mảng rỗng để tránh lỗi
$stats = getDashboardStats($conn); 
$appointments = getAppointments($conn, $role, $_SESSION['user_id'], $keyword, $date);
?>

<div class="content">
    <div class="user-info">
        👋 Xin chào, <b><?= htmlspecialchars($_SESSION['full_name']) ?></b> (<?= htmlspecialchars($role) ?>)
    </div>

    <?php if ($stats): ?>
    <div class="stats-container">
        
        <div class="stat-card card-1" style="cursor: pointer;" 
             onclick="location.href='<?= ($role == 'Doctor') ? 'doctor_exam.php' : 'appointments.php' ?>'">
            <div><h3><?= $stats['today'] ?? 0 ?></h3><p>Lịch Hôm Nay</p></div>
            <div style="font-size:30px">📅</div>
        </div>

        <div class="stat-card card-2" style="cursor: pointer;" 
             onclick="location.href='patients.php'">
            <div><h3><?= $stats['patients'] ?? 0 ?></h3><p>Tổng Bệnh Nhân</p></div>
            <div style="font-size:30px">👥</div>
        </div>

        <?php if($role == 'Admin'): ?>
            <div class="stat-card card-3" style="cursor: pointer;" onclick="location.href='doctors.php'">
                <div><h3><?= $stats['doctors'] ?? 0 ?></h3><p>Tổng Bác Sĩ</p></div>
                <div style="font-size:30px">👨‍⚕️</div>
            </div>
        <?php else: ?>
            <div class="stat-card card-3"> <div><h3><?= $stats['doctors'] ?? 0 ?></h3><p>Tổng Bác Sĩ</p></div>
                <div style="font-size:30px">👨‍⚕️</div>
            </div>
        <?php endif; ?>

        <div class="stat-card card-4" style="cursor: pointer;" 
             onclick="location.href='<?= ($role == 'Doctor') ? 'doctor_exam.php' : 'appointments.php' ?>'">
            <div><h3><?= $stats['pending'] ?? 0 ?></h3><p>Đang Chờ Khám</p></div>
            <div style="font-size:30px">⏳</div>
        </div>

    </div>
    <?php endif; ?>

    <div class="table-box">
        <div style="display:flex; justify-content:space-between; align-items:center;">
            <h3>Danh sách lịch khám</h3>
            <form method="GET">
                <input type="text" name="keyword" placeholder="Tìm tên/SĐT..." value="<?= htmlspecialchars($keyword) ?>" style="padding:5px;">
                <input type="date" name="date" value="<?= htmlspecialchars($date) ?>" style="padding:5px;">
                <button type="submit" style="padding:6px 15px; cursor:pointer; background:#007bff; color:white; border:none; border-radius:3px;">Lọc</button>
            </form>
        </div>

        <table>
            <thead>
                <tr style="background:#f1f1f1;">
                    <th>Mã</th>
                    <th>Thời Gian</th>
                    <th>Bệnh Nhân</th>
                    <th>SĐT</th>
                    <th>Bác Sĩ</th>
                    <th>Trạng Thái</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($appointments)): ?>
                    <tr><td colspan="6" style="text-align:center; padding:20px;">Không tìm thấy lịch hẹn nào.</td></tr>
                <?php else: ?>
                    <?php foreach ($appointments as $row): 
                        $time = date('H:i d/m/Y', strtotime($row['appointment_datetime']));
                        
                        // Xử lý màu sắc trạng thái
                        $statusText = $row['status'];
                        $color = '#333';
                        if($statusText == 'Scheduled') { $color = '#007bff'; $statusText = 'Đã hẹn'; }
                        if($statusText == 'Waiting')   { $color = '#fd7e14'; $statusText = '⏳ Đang chờ'; }
                        if($statusText == 'Completed') { $color = '#28a745'; $statusText = '✅ Hoàn thành'; }
                        if($statusText == 'Cancelled') { $color = '#dc3545'; $statusText = '❌ Đã hủy'; }
                    ?>
                    <tr>
                        <td>#<?= $row['appointment_id'] ?></td>
                        <td style="font-weight:bold;"><?= $time ?></td>
                        <td style="color:#007bff; font-weight:bold;"><?= htmlspecialchars($row['TenBenhNhan']) ?></td>
                        <td><?= htmlspecialchars($row['sdt']) ?></td>
                        <td><?= htmlspecialchars($row['TenBacSi']) ?></td>
                        <td>
                            <span style="color:<?= $color ?>; font-weight:bold; padding:2px 8px; border:1px solid <?= $color ?>; border-radius:10px; font-size:0.9em;">
                                <?= $statusText ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>