<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

include 'includes/header.php';
include 'includes/sidebar.php'; 

// --- CHECK QUYỀN ---
if (!isset($_SESSION['role']) || ($_SESSION['role'] != 'Receptionist' && $_SESSION['role'] != 'Admin')) {
    echo "<div class='content'><div class='alert alert-danger'>🚫 <b>Truy cập bị từ chối:</b> Bạn không có quyền.</div></div>";
    include 'includes/footer.php'; 
    exit();
}

// --- GIỮ LẠI DỮ LIỆU CŨ NẾU LỖI ---
$old_patient_type = $_POST['patient_type'] ?? 'old';
$old_patient_id   = $_POST['patient_id'] ?? '';
$old_new_name     = $_POST['new_name'] ?? ''; 
$old_new_sdt      = $_POST['new_sdt'] ?? '';
$old_new_dob      = $_POST['new_dob'] ?? ''; 
$old_new_sex      = $_POST['new_sex'] ?? 'Nam';
$old_new_cccd     = $_POST['new_cccd'] ?? ''; 
$old_new_address  = $_POST['new_address'] ?? '';
$old_doctor_id    = $_POST['doctor_id'] ?? '';
$old_booking_time = $_POST['booking_time'] ?? '';
$old_notes        = $_POST['notes'] ?? '';

$error = ''; 

// --- XỬ LÝ FORM ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $doctor_id = $_POST['doctor_id'];
    $notes     = trim($_POST['notes']);
    $raw_time  = $_POST['booking_time']; 
    
    // --- ÉP KIỂU VỀ 24H (H:i:s) ---
    // Chữ 'H' hoa đại diện cho định dạng 24 giờ (00 đến 23)
    // strtotime sẽ tự hiểu input từ datetime-local là 24h hoặc 12h và đổi chuẩn về timestamp
    $booking_time = date('Y-m-d H:i:s', strtotime($raw_time));
    
    $patient_id = null;

    try {
        $conn->beginTransaction();

        // 1. Xử lý khách
        if ($_POST['patient_type'] == 'new') {
            if (empty($old_new_name) || empty($old_new_sdt)) throw new Exception("Vui lòng nhập Tên và SĐT.");
            
            $sqlInsert = "INSERT INTO Patients (full_name, dob, sex, sdt, cccd, address) VALUES (?, ?, ?, ?, ?, ?)";
            $stmtInsert = $conn->prepare($sqlInsert);
            $stmtInsert->execute([$old_new_name, $old_new_dob, $old_new_sex, $old_new_sdt, $old_new_cccd, $old_new_address]);
            $patient_id = $conn->lastInsertId();
        } else {
            $patient_id = $_POST['patient_id'];
        }

        // 2. Đặt lịch (Dữ liệu $booking_time giờ đây đã là 24h chuẩn)
        $stmt = $conn->prepare("EXEC sp_DatLichKham @patient_id = ?, @doctor_id = ?, @booking_time = ?, @notes = ?");
        $stmt->execute([$patient_id, $doctor_id, $booking_time, $notes]);

        $conn->commit();

        // Format lại giờ để hiển thị thông báo cho đẹp (H:i)
        $display_time = date('H:i d/m/Y', strtotime($booking_time));
        
        echo "<script>
            alert('✅ Đã đặt lịch lúc: $display_time');
            window.location.href = 'index.php'; 
        </script>";
        exit();

    } catch (Exception $e) {
        if ($conn->inTransaction()) $conn->rollBack();
        $rawError = $e->getMessage();
        $parts = explode("] ", $rawError);
        $error = "❌ " . end($parts);
    }
}

// --- LẤY DỮ LIỆU ---
$doctors   = getAllDoctors($conn);
$patients  = getAllPatients($conn);
$raw_schedules = getAllDoctorSchedules($conn);

// --- XỬ LÝ LẠI MẢNG LỊCH ĐỂ HIỂN THỊ 24H ---
// (Phòng trường hợp Database trả về chuỗi có AM/PM)
$schedules = [];
foreach ($raw_schedules as $s) {
    // Ép kiểu giờ bắt đầu và kết thúc về H:i (Ví dụ: 14:00)
    $s['start_time'] = date('H:i', strtotime($s['start_time'])); 
    $s['end_time']   = date('H:i', strtotime($s['end_time']));
    $schedules[] = $s;
}
?>

<div class="content">
    <h2>📅 Tiếp Nhận Đặt Lịch</h2>
    
    <?php if($error): ?>
        <div style="background:#f8d7da; color:#721c24; padding:15px; margin-bottom:20px; border-radius:5px;">
            <?= $error ?>
        </div>
    <?php endif; ?>

    <div style="display:flex; gap: 20px; flex-wrap: wrap;">
        <div class="table-box" style="flex: 2; min-width: 400px; background:white; padding:20px; border-radius:8px; box-shadow:0 0 10px #ddd;">
            <form method="POST">
                
                <div style="margin-bottom: 20px; background: #f1f3f5; padding: 10px; border-radius: 5px;">
                    <label style="margin-right:15px; font-weight:bold;">Khách hàng:</label>
                    <input type="radio" id="type_old" name="patient_type" value="old" <?= $old_patient_type == 'old' ? 'checked' : '' ?> onchange="togglePatientForm()">
                    <label for="type_old" style="margin-right:15px; cursor:pointer">Bệnh nhân cũ</label>
                    
                    <input type="radio" id="type_new" name="patient_type" value="new" <?= $old_patient_type == 'new' ? 'checked' : '' ?> onchange="togglePatientForm()">
                    <label for="type_new" style="color: #007bff; font-weight:bold; cursor:pointer">Tạo mới</label>
                </div>

                <div id="form_old_patient" style="margin-bottom: 15px;">
                    <select name="patient_id" class="form-control" style="width:100%; padding:10px;">
                        <?php foreach($patients as $p): ?>
                            <option value="<?= $p['patient_id'] ?>" <?= $old_patient_id == $p['patient_id'] ? 'selected' : '' ?>>
                                <?= $p['full_name'] ?> 
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div id="form_new_patient" style="display:none; margin-bottom: 15px; border: 1px dashed #007bff; padding: 15px; background: #f8fbff; border-radius: 5px;">
                    <h4 style="margin-top:0; margin-bottom:15px; color:#007bff;">📝 Thông tin bệnh nhân mới</h4>
                    
                    <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div>
                            <label style="font-weight:bold; display:block; margin-bottom:5px;">Họ Tên (*):</label>
                            <input type="text" name="new_name" value="<?= htmlspecialchars($old_new_name) ?>" style="width:80%; padding:8px; border:1px solid #ccc; border-radius:4px;">
                        </div>

                        <div>
                            <label style="font-weight:bold; display:block; margin-bottom:5px;">Số ĐT (*):</label>
                            <input type="text" name="new_sdt" value="<?= htmlspecialchars($old_new_sdt) ?>" style="width:80%; padding:8px; border:1px solid #ccc; border-radius:4px;">
                        </div>

                        <div>
                            <label style="font-weight:bold; display:block; margin-bottom:5px;">Ngày sinh:</label>
                            <input type="date" name="new_dob" value="<?= htmlspecialchars($old_new_dob) ?>" style="width:80%; padding:8px; border:1px solid #ccc; border-radius:4px;">
                        </div>

                        <div>
                            <label style="font-weight:bold; display:block; margin-bottom:5px;">Giới tính:</label>
                            <select name="new_sex" style="width:80%; padding:8px; border:1px solid #ccc; border-radius:4px;">
                                <option value="Nam" <?= $old_new_sex == 'Nam' ? 'selected' : '' ?>>Nam</option>
                                <option value="Nữ" <?= $old_new_sex == 'Nữ' ? 'selected' : '' ?>>Nữ</option>
                                <option value="Khác" <?= $old_new_sex == 'Khác' ? 'selected' : '' ?>>Khác</option>
                            </select>
                        </div>

                        <div>
                            <label style="font-weight:bold; display:block; margin-bottom:5px;">CCCD/CMND:</label>
                            <input type="text" name="new_cccd" value="<?= htmlspecialchars($old_new_cccd) ?>" style="width:80%; padding:8px; border:1px solid #ccc; border-radius:4px;">
                        </div>

                        <div>
                            <label style="font-weight:bold; display:block; margin-bottom:5px;">Địa chỉ:</label>
                            <input type="text" name="new_address" value="<?= htmlspecialchars($old_new_address) ?>" style="width:80%; padding:8px; border:1px solid #ccc; border-radius:4px;">
                        </div>
                    </div>
                </div>

                <div style="margin-bottom: 15px;">
                    <label><b>Bác Sĩ:</b></label>
                    <select name="doctor_id" id="doctor_select" onchange="showSchedule()" style="width:100%; padding:10px;" required>
                        <option value="">-- Chọn bác sĩ --</option>
                        <?php foreach($doctors as $d): ?>
                            <option value="<?= $d['doctor_id'] ?>" <?= $old_doctor_id == $d['doctor_id'] ? 'selected' : '' ?>>
                                <?= $d['full_name'] ?> (<?= $d['specialty'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div style="margin-bottom: 15px;">
                    <label><b>Ngày Giờ:</b></label>
                    <input type="datetime-local" name="booking_time" value="<?= htmlspecialchars($old_booking_time) ?>" style="width:96%; padding:10px;" required>
                </div>

                <div style="margin-bottom: 15px;">
                    <label><b>Ghi chú:</b></label>
                    <textarea name="notes" rows="2" style="width:96%; padding:10px;"><?= htmlspecialchars($old_notes) ?></textarea>
                </div>

                <button type="submit" style="background:#28a745; color:white; padding:12px; width:100%; border:none; cursor:pointer; font-weight:bold;">💾 LƯU LỊCH KHÁM</button>
            </form>
        </div>

        <div class="table-box" style="flex: 1; min-width: 250px; background: #fff3cd; padding:15px; height: fit-content; border: 1px solid #ffeeba;">
            <h3 style="margin-top:0; color:#856404;">🕒 Lịch Bác Sĩ</h3>
            <div id="schedule_display">
                <p style="color:#666;">Chọn bác sĩ để xem lịch...</p>
            </div>
        </div>
    </div>
</div>

<script>
    // Dữ liệu này đã được PHP format về 24h ở trên
    const allSchedules = <?= json_encode($schedules) ?>;

    function showSchedule() {
        const doctorId = document.getElementById('doctor_select').value;
        const displayDiv = document.getElementById('schedule_display');

        if (!doctorId) {
            displayDiv.innerHTML = '<p style="color:#666;">Chọn bác sĩ để xem lịch...</p>';
            return;
        }
        const docSchedules = allSchedules.filter(s => s.doctor_id == doctorId);
        
        if (docSchedules.length === 0) {
            displayDiv.innerHTML = '<p style="color:red;">Chưa có lịch làm việc!</p>';
        } else {
            let html = '<ul style="padding-left: 20px;">';
            docSchedules.forEach(s => {
                // Hiển thị giờ 24h (đã format từ PHP)
                html += `<li style="margin-bottom:8px;">
                            <strong>${s.day_of_week}:</strong><br> 
                            <span style="color:#007bff; font-weight:bold;">${s.start_time} - ${s.end_time}</span>
                         </li>`;
            });
            html += '</ul>';
            displayDiv.innerHTML = html;
        }
    }

    function togglePatientForm() {
        var isNew = document.getElementById('type_new').checked;
        document.getElementById('form_old_patient').style.display = isNew ? 'none' : 'block';
        document.getElementById('form_new_patient').style.display = isNew ? 'block' : 'none';
    }
    
    window.onload = function() {
        togglePatientForm();
        showSchedule();
    }
</script>

<?php include 'includes/footer.php'; ?>