<?php
require_once 'config/db.php';
include 'includes/header.php';
include 'includes/sidebar.php';

// Check quyền Admin
if ($_SESSION['role'] != 'Admin') {
    echo "<div class='content'>🚫 Bạn không có quyền!</div>"; include 'includes/footer.php'; exit();
}

$message = ''; $error = '';

// --- XỬ LÝ FORM (Thêm, Sửa, Xóa) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        if (isset($_POST['action']) && $_POST['action'] == 'add') {
            // THÊM MỚI
            $stmt = $conn->prepare("EXEC sp_AddDepartment @Name = ?, @ParentId = ?, @Phone = ?");
            $parent = empty($_POST['parent_id']) ? null : $_POST['parent_id'];
            $stmt->execute([$_POST['dept_name'], $parent, $_POST['phone']]);
            $message = "✅ Đã thêm khoa mới!";
        } 
        elseif (isset($_POST['action']) && $_POST['action'] == 'edit') {
            // CẬP NHẬT
            $stmt = $conn->prepare("EXEC sp_UpdateDepartment @DeptId=?, @Name=?, @ParentId=?, @HeadDoctorId=?, @Phone=?");
            $parent = empty($_POST['parent_id']) ? null : $_POST['parent_id'];
            $head = empty($_POST['head_doctor_id']) ? null : $_POST['head_doctor_id'];
            $stmt->execute([$_POST['dept_id'], $_POST['dept_name'], $parent, $head, $_POST['phone']]);
            $message = "✅ Cập nhật thành công!";
        }
        elseif (isset($_POST['action']) && $_POST['action'] == 'delete') {
            // XÓA
            $stmt = $conn->prepare("EXEC sp_DeleteDepartment @DeptId = ?");
            $stmt->execute([$_POST['dept_id']]);
            $message = "🗑️ Đã xóa khoa!";
        }
    } catch (PDOException $e) {
        $rawError = $e->getMessage();
        $parts = explode("] ", $rawError);
        $error = "❌ " . end($parts);
    }
}

// --- LẤY DỮ LIỆU HIỂN THỊ ---
// 1. Danh sách khoa (từ View vừa tạo)
$departments = $conn->query("SELECT * FROM v_DepartmentList ORDER BY department_id ASC")->fetchAll(PDO::FETCH_ASSOC);

// 2. Danh sách bác sĩ (để chọn trưởng khoa)
$doctors = $conn->query("SELECT d.doctor_id, u.full_name FROM Doctors d JOIN Users u ON d.user_id = u.user_id")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="content">
    <h2>🏥 Quản Lý Khoa Phòng</h2>
    <?php if($message) echo "<div style='color:green; background:#e6fffa; padding:10px;'>$message</div>"; ?>
    <?php if($error) echo "<div style='color:red; background:#fff5f5; padding:10px;'>$error</div>"; ?>

    <div style="display:flex; gap:20px; margin-top:20px;">
        <div class="table-box" style="flex:1; height:fit-content;">
            <h3 id="form_title">➕ Thêm Khoa Mới</h3>
            <form method="POST" id="dept_form">
                <input type="hidden" name="action" id="form_action" value="add">
                <input type="hidden" name="dept_id" id="form_dept_id">

                <label>Tên Khoa:</label>
                <input type="text" name="dept_name" id="form_name" required style="width:100%; padding:8px; margin-bottom:10px;">

                <label>SĐT Liên hệ:</label>
                <input type="text" name="phone" id="form_phone" style="width:100%; padding:8px; margin-bottom:10px;">

                <label>Thuộc Khoa (Khoa cha):</label>
                <select name="parent_id" id="form_parent" style="width:100%; padding:8px; margin-bottom:10px;">
                    <option value="">-- Không (Là khoa lớn) --</option>
                    <?php foreach($departments as $d): ?>
                        <option value="<?= $d['department_id'] ?>"><?= $d['department_name'] ?></option>
                    <?php endforeach; ?>
                </select>

                <div id="head_doctor_div" style="display:none;">
                    <label>Trưởng Khoa (Chỉ hiện khi sửa):</label>
                    <select name="head_doctor_id" id="form_head" style="width:100%; padding:8px; margin-bottom:10px;">
                        <option value="">-- Chưa bổ nhiệm --</option>
                        <?php foreach($doctors as $doc): ?>
                            <option value="<?= $doc['doctor_id'] ?>"><?= $doc['full_name'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" id="btn_submit" style="background:#007bff; color:white; padding:8px 15px; border:none; cursor:pointer; width:100%;">Lưu Lại</button>
                <button type="button" onclick="resetForm()" style="background:#6c757d; color:white; padding:8px 15px; border:none; cursor:pointer; width:100%; margin-top:5px;">Hủy / Nhập mới</button>
            </form>
        </div>

        <div class="table-box" style="flex:2;">
            <table>
                <thead>
                    <tr style="background:#f1f1f1;">
                        <th>ID</th>
                        <th>Tên Khoa</th>
                        <th>Khoa Cha</th>
                        <th>Trưởng Khoa</th>
                        <th>Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($departments as $row): ?>
                    <tr>
                        <td>#<?= $row['department_id'] ?></td>
                        <td style="font-weight:bold; color:#007bff;"><?= htmlspecialchars($row['department_name']) ?></td>
                        <td><?= $row['parent_name'] ?? '-' ?></td>
                        <td>
                            <?php if($row['head_doctor_name']): ?>
                                <span style="color:#28a745; font-weight:bold;"><?= $row['head_doctor_name'] ?></span>
                            <?php else: ?>
                                <span style="color:#999;">--</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button onclick='editDept(<?= json_encode($row) ?>)' style="background:#ffc107; border:none; padding:5px 10px; cursor:pointer; border-radius:3px;">Sửa</button>
                            
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Xóa khoa này?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="dept_id" value="<?= $row['department_id'] ?>">
                                <button type="submit" style="background:#dc3545; color:white; border:none; padding:5px 10px; cursor:pointer; border-radius:3px;">Xóa</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    function editDept(data) {
        // Điền dữ liệu vào form để sửa
        document.getElementById('form_title').innerText = '✏️ Sửa Khoa: ' + data.department_name;
        document.getElementById('form_action').value = 'edit';
        document.getElementById('form_dept_id').value = data.department_id;
        document.getElementById('form_name').value = data.department_name;
        document.getElementById('form_phone').value = data.phone_number;
        document.getElementById('form_parent').value = data.parent_id;
        document.getElementById('form_head').value = data.head_doctor_id;
        
        // Hiện ô chọn trưởng khoa (chỉ khi sửa mới cho chọn)
        document.getElementById('head_doctor_div').style.display = 'block';
        document.getElementById('btn_submit').innerText = 'Cập nhật';
        document.getElementById('btn_submit').style.background = '#ffc107';
        document.getElementById('btn_submit').style.color = 'black';
    }

    function resetForm() {
        // Reset về trạng thái thêm mới
        document.getElementById('dept_form').reset();
        document.getElementById('form_title').innerText = '➕ Thêm Khoa Mới';
        document.getElementById('form_action').value = 'add';
        document.getElementById('head_doctor_div').style.display = 'none'; // Ẩn trưởng khoa khi thêm mới
        document.getElementById('btn_submit').innerText = 'Lưu Lại';
        document.getElementById('btn_submit').style.background = '#007bff';
        document.getElementById('btn_submit').style.color = 'white';
    }
</script>

<?php include 'includes/footer.php'; ?>