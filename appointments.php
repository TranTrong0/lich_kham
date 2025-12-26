<?php
require_once 'config/db.php';
include 'includes/header.php';
include 'includes/sidebar.php';

// --- CHECK QUYỀN (Lễ tân & Admin) ---
if ($_SESSION['role'] != 'Receptionist' && $_SESSION['role'] != 'Admin') {
    echo "<div class='content'><h2 style='color:red'>🚫 Bạn không có quyền truy cập!</h2></div>";
    include 'includes/footer.php'; exit();
}

// --- 1. XỬ LÝ HÀNH ĐỘNG GET (Check-in / Hủy) ---
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = $_GET['id'];
    $action = $_GET['action'];
    
    $new_status = '';
    $msg = '';

    if ($action == 'checkin') {
        $new_status = 'Waiting'; 
        $msg = "✅ Đã check-in! Khách chuyển sang 'Chờ khám'.";
    } elseif ($action == 'cancel') {
        $new_status = 'Cancelled';
        $msg = "⚠️ Đã hủy lịch hẹn này.";
    }

    if ($new_status) {
        try {
            $stmt = $conn->prepare("UPDATE Appointments SET status = ? WHERE appointment_id = ?");
            $stmt->execute([$new_status, $id]);
            echo "<script>alert('$msg'); window.location.href='appointments.php';</script>";
        } catch (Exception $e) {
            echo "<script>alert('Lỗi: " . $e->getMessage() . "');</script>";
        }
    }
}

// --- 2. XỬ LÝ DỜI LỊCH POST (QUAN TRỌNG: Phải nằm ngoài block GET ở trên) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'reschedule') {
    try {
        // Gọi Stored Procedure dời lịch
        $stmt = $conn->prepare("EXEC sp_RescheduleAppointment @AppointmentId = ?, @NewDateTime = ?");
        $stmt->execute([$_POST['appt_id'], $_POST['new_time']]);
        
        echo "<script>alert('✅ Đã dời lịch thành công!'); window.location.href='appointments.php';</script>";
    } catch (Exception $e) {
        // Xử lý lỗi hiển thị
        $err = $e->getMessage();
        echo "<script>alert('Lỗi: $err');</script>";
    }
}

// --- 3. LẤY DANH SÁCH LỊCH HẸN HÔM NAY ---
$sql = "SELECT a.appointment_id, 
               p.full_name, p.sdt, p.cccd,
               u.full_name as doctor_name, 
               a.appointment_datetime, 
               a.status, a.notes
        FROM Appointments a 
        JOIN Patients p ON a.patient_id = p.patient_id 
        JOIN Doctors d ON a.doctor_id = d.doctor_id
        JOIN Users u ON d.user_id = u.user_id
        WHERE CAST(a.appointment_datetime AS DATE) = CAST(GETDATE() AS DATE)
        ORDER BY a.appointment_datetime ASC";

$stmt = $conn->query($sql);
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="content">
    <div style="display:flex; justify-content:space-between; align-items:center;">
        <h2>📅 Quản Lý Check-in Hôm Nay (<?= date('d/m/Y') ?>)</h2>
        <a href="booking.php" style="background:#007bff; color:white; padding:10px 15px; border-radius:5px; text-decoration:none;">+ Đặt Lịch Mới</a>
    </div>

    <div class="table-box">
        <table>
            <thead>
                <tr style="background:#f8f9fa;">
                    <th>Giờ hẹn</th>
                    <th>Bệnh nhân</th>
                    <th>Bác sĩ phụ trách</th>
                    <th>Ghi chú</th>
                    <th>Trạng thái</th>
                    <th style="min-width: 150px;">Hành động</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($appointments)): ?>
                    <tr><td colspan="6" style="text-align:center; padding:20px;">Hôm nay chưa có lịch hẹn nào.</td></tr>
                <?php else: ?>
                    <?php foreach($appointments as $row): ?>
                        <tr>
                            <td style="font-size:1.1em; font-weight:bold;">
                                <?= date('H:i', strtotime($row['appointment_datetime'])) ?>
                            </td>
                            <td>
                                <b><?= htmlspecialchars($row['full_name']) ?></b><br>
                                <small>SĐT: <?= htmlspecialchars($row['sdt']) ?></small>
                            </td>
                            <td><?= htmlspecialchars($row['doctor_name']) ?></td>
                            <td><small><?= htmlspecialchars($row['notes']) ?></small></td>
                            <td>
                                <?php 
                                    $si = $row['status'];
                                    $color = 'black';
                                    $text = $si;

                                    if($si == 'Scheduled') { $color = '#007bff'; $text = 'Đã hẹn'; }
                                    if($si == 'Waiting')   { $color = '#fd7e14'; $text = '⏳ Đang chờ'; }
                                    if($si == 'Completed') { $color = '#28a745'; $text = '✅ Hoàn thành'; }
                                    if($si == 'Cancelled') { $color = '#dc3545'; $text = '❌ Đã hủy'; }
                                ?>
                                <span style="color:<?= $color ?>; font-weight:bold; border:1px solid <?= $color ?>; padding:3px 8px; border-radius:10px; font-size:0.9em;">
                                    <?= $text ?>
                                </span>
                            </td>
                            <td>
                                <?php if($si == 'Scheduled'): ?>
                                    <div style="margin-bottom: 8px;">
                                        <a href="?action=checkin&id=<?= $row['appointment_id'] ?>" 
                                           style="background:#17a2b8; color:white; padding:4px 8px; border-radius:4px; font-size:12px; text-decoration:none; margin-right:5px;"
                                           title="Khách đã đến">
                                           ✅ Check-in
                                        </a>
                                        <a href="?action=cancel&id=<?= $row['appointment_id'] ?>" 
                                           style="background:#dc3545; color:white; padding:4px 8px; border-radius:4px; font-size:12px; text-decoration:none;" 
                                           onclick="return confirm('Bạn chắc chắn muốn hủy lịch này?')"
                                           title="Hủy lịch">
                                           ❌ Hủy
                                        </a>
                                    </div>

                                    <form method="POST" style="display:flex; gap:3px; align-items:center; background:#f1f1f1; padding:5px; border-radius:4px;">
                                        <input type="hidden" name="action" value="reschedule">
                                        <input type="hidden" name="appt_id" value="<?= $row['appointment_id'] ?>">
                                        
                                        <input type="datetime-local" name="new_time" required 
                                               style="font-size:11px; width:115px; border:1px solid #ccc; border-radius:3px; padding:2px;">
                                        
                                        <button type="submit" style="background:#ffc107; color:black; border:none; padding:3px 6px; cursor:pointer; font-size:11px; border-radius:3px; font-weight:bold;">
                                            Dời
                                        </button>
                                    </form>

                                <?php elseif($si == 'Waiting'): ?>
                                    <span style="color:#fd7e14; font-size:13px;"><i>Đang đợi BS gọi...</i></span>
                                <?php elseif($si == 'Completed'): ?>
                                    <span style="color:#28a745; font-size:13px;"><i>Đã xong</i></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>