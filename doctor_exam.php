<?php
require_once 'config/db.php';
include 'includes/header.php';
include 'includes/sidebar.php';

// --- CHECK QUYỀN ---
if ($_SESSION['role'] != 'Doctor') {
    echo "<div class='content'><h2 style='color:red'>🚫 Chỉ dành cho Bác sĩ!</h2></div>";
    include 'includes/footer.php'; exit();
}

// 1. Lấy ID Bác sĩ (Câu này đơn giản nên giữ lại hoặc viết SP nếu muốn)
$stmt = $conn->prepare("SELECT doctor_id FROM Doctors WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$current_doctor_id = $stmt->fetchColumn();

// 2. Xử lý LƯU KẾT QUẢ (Gọi SP sp_SaveExamResult)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        // Gọi Procedure 
        $sql = "EXEC sp_SaveExamResult @AppointmentId=?, @PatientId=?, @DoctorId=?, @Symptoms=?, @Diagnosis=?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            $_POST['appointment_id'], 
            $_POST['patient_id'], 
            $current_doctor_id, 
            $_POST['symptoms'], 
            $_POST['diagnosis']
        ]);
        
        // Lấy ID ca khám vừa tạo để chuyển sang trang kê đơn
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $new_encounter_id = $result['encounter_id'];

        echo "<script>
            alert('✅ Đã lưu kết quả khám! Chuyển sang kê đơn thuốc...');
            window.location.href = 'prescribe.php?encounter_id=$new_encounter_id'; 
        </script>";
        exit();

    } catch (PDOException $e) {
        $rawError = $e->getMessage();
        $parts = explode("] ", $rawError);
        echo "<script>alert('❌ Lỗi: " . end($parts) . "');</script>";
    }
}

// 3. Lấy danh sách chờ (Gọi SP sp_GetWaitingPatients)
$patients_waiting = [];
try {
    $stmtList = $conn->prepare("EXEC sp_GetWaitingPatients @DoctorId = ?");
    $stmtList->execute([$current_doctor_id]);
    $patients_waiting = $stmtList->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // Xử lý lỗi nạp danh sách nếu cần
}
?>

<div class="content">
    <h2>🩺 Bác Sĩ Khám Bệnh</h2>
    
    <div style="display:flex; gap:20px;">
        <div class="table-box" style="flex:1;">
            <h3 style="color:#e67e22;">⏳ Bệnh nhân đang chờ</h3>
            <?php if(empty($patients_waiting)): ?>
                <p><i>Hiện không có bệnh nhân nào đặt lịch.</i></p>
            <?php else: ?>
                <ul style="list-style:none; padding:0;">
                    <?php foreach($patients_waiting as $p): ?>
                        <li style="background:#fff3cd; padding:10px; margin-bottom:10px; border-radius:5px; border-left:5px solid #ffc107; cursor:pointer;"
                            onclick="selectPatient(<?= $p['appointment_id'] ?>, <?= $p['patient_id'] ?>, '<?= $p['full_name'] ?>')">
                            <strong><?= $p['full_name'] ?></strong> (<?= $p['sex'] ?>, <?= $p['age'] ?> tuổi)<br>
                            <small>🕒 Hẹn lúc: <?= date('H:i d/m', strtotime($p['appointment_datetime'])) ?></small><br>
                            <small>📝 Lý do: <?= $p['notes'] ?></small>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <div class="table-box" style="flex:2;">
            <h3>📝 Kết Quả Khám Lâm Sàng</h3>
            <div id="select_warning" style="color:#666; padding:20px; text-align:center; background:#f8f9fa;">
                ⬅ Vui lòng chọn bệnh nhân từ danh sách bên trái để bắt đầu khám.
            </div>

            <form method="POST" id="exam_form" style="display:none;">
                <input type="hidden" name="appointment_id" id="form_appt_id">
                <input type="hidden" name="patient_id" id="form_patient_id">
                
                <h4 style="color:#007bff; border-bottom:1px solid #eee; padding-bottom:10px;">
                    Đang khám cho: <span id="form_patient_name" style="font-weight:bold; color:black;">...</span>
                </h4>

                <label><b>Triệu chứng (Symptoms):</b></label>
                <textarea name="symptoms" rows="3" required placeholder="VD: Ho, sốt cao, đau họng..." style="width:100%; padding:10px; margin-top:5px; margin-bottom:15px;"></textarea>

                <label><b>Chẩn đoán (Diagnosis):</b></label>
                <textarea name="diagnosis" rows="3" required placeholder="VD: Viêm họng cấp..." style="width:100%; padding:10px; margin-top:5px; margin-bottom:15px;"></textarea>

                <button type="submit" style="background:#28a745; color:white; padding:12px 20px; border:none; cursor:pointer; width:100%; font-size:16px;">
                    💾 Lưu Kết Quả & Chuyển Sang Kê Toa ➡
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    function selectPatient(apptId, patientId, name) {
        document.getElementById('select_warning').style.display = 'none';
        document.getElementById('exam_form').style.display = 'block';
        document.getElementById('form_appt_id').value = apptId;
        document.getElementById('form_patient_id').value = patientId;
        document.getElementById('form_patient_name').innerText = name;
    }
</script>

<?php include 'includes/footer.php'; ?>