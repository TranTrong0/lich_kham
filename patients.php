<?php
require_once 'config/db.php';
include 'includes/header.php';
include 'includes/sidebar.php';

// --- CHECK QUYỀN (Lễ tân & Admin được sửa/xóa) ---
$can_edit = ($_SESSION['role'] == 'Admin' || $_SESSION['role'] == 'Receptionist');
$message = '';
$error = '';

// --- XỬ LÝ FORM (POST) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $can_edit) {
    try {
        $action = $_POST['action'];
        
        if ($action == 'update') {
            $stmt = $conn->prepare("EXEC sp_UpdatePatient @PatientId=?, @FullName=?, @Dob=?, @Sex=?, @Sdt=?, @Cccd=?, @Address=?");
            $stmt->execute([
                $_POST['patient_id'], $_POST['full_name'], $_POST['dob'], 
                $_POST['sex'], $_POST['sdt'], $_POST['cccd'], $_POST['address']
            ]);
            $message = "✅ Đã cập nhật thông tin bệnh nhân!";
        } 
        elseif ($action == 'delete') {
            $stmt = $conn->prepare("EXEC sp_DeletePatient @PatientId=?");
            $stmt->execute([$_POST['patient_id']]);
            $message = "🗑️ Đã xóa hồ sơ bệnh nhân!";
        }
    } catch (PDOException $e) {
        $rawError = $e->getMessage();
        $parts = explode("] ", $rawError);
        $error = "❌ " . end($parts);
    }
}

// --- LẤY DANH SÁCH ---
$keyword = $_GET['keyword'] ?? '';
$sql = "SELECT * FROM Patients WHERE full_name LIKE ? OR sdt LIKE ? ORDER BY patient_id DESC";
$stmt = $conn->prepare($sql);
$stmt->execute(["%$keyword%", "%$keyword%"]);
$patients = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="content">
    <h2>👥 Quản Lý Hồ Sơ Bệnh Nhân</h2>
    
    <?php if($message) echo "<div style='color:green; background:#e6fffa; padding:10px; margin-bottom:10px;'>$message</div>"; ?>
    <?php if($error) echo "<div style='color:red; background:#fff5f5; padding:10px; margin-bottom:10px;'>$error</div>"; ?>

    <div style="display:flex; gap:20px;">
        
        <div class="table-box" id="edit_box" style="flex:1; display:none; height:fit-content; border-left: 5px solid #ffc107;">
            <h3 style="margin-top:0;">✏️ Chỉnh Sửa Thông Tin</h3>
            <form method="POST">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="patient_id" id="edit_id">

                <label>Họ tên:</label>
                <input type="text" name="full_name" id="edit_name" required style="width:100%; padding:8px; margin-bottom:10px;">
                
                <div style="display:flex; gap:10px;">
                    <div style="flex:1;">
                        <label>Ngày sinh:</label>
                        <input type="date" name="dob" id="edit_dob" required style="width:100%; padding:8px;">
                    </div>
                    <div style="flex:1;">
                        <label>Giới tính:</label>
                        <select name="sex" id="edit_sex" style="width:100%; padding:8px;">
                            <option value="Nam">Nam</option>
                            <option value="Nữ">Nữ</option>
                        </select>
                    </div>
                </div>

                <label style="margin-top:10px; display:block;">SĐT:</label>
                <input type="text" name="sdt" id="edit_sdt" required style="width:100%; padding:8px; margin-bottom:10px;">

                <label>CCCD:</label>
                <input type="text" name="cccd" id="edit_cccd" style="width:100%; padding:8px; margin-bottom:10px;">

                <label>Địa chỉ:</label>
                <input type="text" name="address" id="edit_address" style="width:100%; padding:8px; margin-bottom:10px;">

                <button type="submit" style="background:#ffc107; color:black; padding:8px 15px; border:none; cursor:pointer; width:100%;">Lưu Thay Đổi</button>
                <button type="button" onclick="cancelEdit()" style="background:#6c757d; color:white; padding:8px 15px; border:none; cursor:pointer; width:100%; margin-top:5px;">Hủy bỏ</button>
            </form>
        </div>

        <div class="table-box" style="flex:2;">
            <form method="GET" style="margin-bottom:15px; display:flex; gap:10px;">
                <input type="text" name="keyword" value="<?= htmlspecialchars($keyword) ?>" placeholder="🔍 Tìm tên hoặc SĐT..." style="padding:8px; width:100%;">
                <button type="submit" style="background:#007bff; color:white; border:none; padding:8px 15px;">Tìm</button>
            </form>

            <table style="width:100%; border-collapse:collapse;">
                <thead>
                    <tr style="background:#f1f1f1;">
                        <th>ID</th>
                        <th>Họ Tên</th>
                        <th>Năm sinh</th>
                        <th>SĐT</th>
                        <th>Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($patients as $p): ?>
                    <tr style="border-bottom:1px solid #eee;">
                        <td>#<?= $p['patient_id'] ?></td>
                        <td style="font-weight:bold; color:#007bff;"><?= htmlspecialchars($p['full_name']) ?></td>
                        <td><?= date('Y', strtotime($p['dob'])) ?> (<?= $p['sex'] ?>)</td>
                        <td><?= $p['sdt'] ?></td>
                        <td>
                            <?php if($can_edit): ?>
                                <button onclick='openEdit(<?= json_encode($p) ?>)' style="background:#ffc107; border:none; padding:5px 10px; cursor:pointer; border-radius:3px;">Sửa</button>
                                
                                <form method="POST" style="display:inline;" onsubmit="return confirm('⚠️ CẢNH BÁO: Bạn có chắc chắn muốn xóa bệnh nhân này?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="patient_id" value="<?= $p['patient_id'] ?>">
                                    <button type="submit" style="background:#dc3545; color:white; border:none; padding:5px 10px; cursor:pointer; border-radius:3px;">Xóa</button>
                                </form>
                            <?php else: ?>
                                <small>🔒</small>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function openEdit(data) {
    document.getElementById('edit_box').style.display = 'block';
    document.getElementById('edit_id').value = data.patient_id;
    document.getElementById('edit_name').value = data.full_name;
    document.getElementById('edit_dob').value = data.dob;
    document.getElementById('edit_sex').value = data.sex;
    document.getElementById('edit_sdt').value = data.sdt;
    document.getElementById('edit_cccd').value = data.cccd;
    document.getElementById('edit_address').value = data.address;
}
function cancelEdit() {
    document.getElementById('edit_box').style.display = 'none';
}
</script>

<?php include 'includes/footer.php'; ?>