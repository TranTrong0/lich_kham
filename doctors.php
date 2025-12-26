<?php
require_once 'config/db.php';
include 'includes/header.php';
include 'includes/sidebar.php';

// --- CHECK QUYỀN (Chỉ Admin mới được vào) ---
if ($_SESSION['role'] != 'Admin') {
    echo "<div class='content'>🚫 Bạn không có quyền truy cập trang này.</div>";
    include 'includes/footer.php'; exit();
}

$message = '';
$error = '';

// --- XỬ LÝ FORM (Thêm / Sửa / Xóa) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $action = $_POST['action'];

        if ($action == 'add') {
            // THÊM MỚI (Cần username/password)
            $stmt = $conn->prepare("EXEC sp_AddDoctor @Username=?, @Password=?, @FullName=?, @Phone=?, @Email=?, @Specialty=?, @DepartmentId=?");
            $stmt->execute([
                $_POST['username'], $_POST['password'], // Password để nguyên (hoặc hash nếu muốn)
                $_POST['full_name'], $_POST['phone'], $_POST['email'],
                $_POST['specialty'], $_POST['department_id']
            ]);
            $message = "✅ Đã thêm bác sĩ mới thành công!";
        } 
        elseif ($action == 'update') {
            // CẬP NHẬT (Không sửa username/password ở đây)
            $stmt = $conn->prepare("EXEC sp_UpdateDoctor @DoctorId=?, @FullName=?, @Phone=?, @Email=?, @Specialty=?, @DepartmentId=?");
            $stmt->execute([
                $_POST['doctor_id'], $_POST['full_name'], $_POST['phone'], 
                $_POST['email'], $_POST['specialty'], $_POST['department_id']
            ]);
            $message = "✅ Cập nhật thông tin thành công!";
        }
        elseif ($action == 'delete') {
            // XÓA
            $stmt = $conn->prepare("EXEC sp_DeleteDoctor @DoctorId=?");
            $stmt->execute([$_POST['doctor_id']]);
            $message = "🗑️ Đã xóa bác sĩ khỏi hệ thống!";
        }
    } catch (PDOException $e) {
        $rawError = $e->getMessage();
        $parts = explode("] ", $rawError); // Lọc bỏ mã lỗi SQL rườm rà
        $error = "❌ " . end($parts);
    }
}

// --- LẤY DỮ LIỆU HIỂN THỊ ---
// 1. Danh sách khoa phòng (Cho Dropdown)
$departments = $conn->query("SELECT * FROM Departments")->fetchAll(PDO::FETCH_ASSOC);

// 2. Danh sách bác sĩ
$sql = "SELECT d.doctor_id, u.full_name, u.username, u.sdt, u.email, d.specialty, d.department_id, dept.department_name
        FROM Doctors d
        JOIN Users u ON d.user_id = u.user_id
        LEFT JOIN Departments dept ON d.department_id = dept.department_id
        ORDER BY d.doctor_id DESC";
$doctors = $conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="content">
    <h2>👨‍⚕️ Quản Lý Đội Ngũ Bác Sĩ</h2>
    
    <?php if($message) echo "<div style='color:green; background:#e6fffa; padding:10px; margin-bottom:10px;'>$message</div>"; ?>
    <?php if($error) echo "<div style='color:red; background:#fff5f5; padding:10px; margin-bottom:10px;'>$error</div>"; ?>

    <div style="display:flex; gap:20px;">
        
        <div class="table-box" style="flex:1; height:fit-content;">
            <h3 id="form_title" style="margin-top:0;">➕ Thêm Bác Sĩ Mới</h3>
            <form method="POST" id="doctor_form">
                <input type="hidden" name="action" id="form_action" value="add">
                <input type="hidden" name="doctor_id" id="form_id">

                <div id="account_fields" style="background:#f8f9fa; padding:10px; border-radius:5px; margin-bottom:10px;">
                    <label>Tên đăng nhập (Username):</label>
                    <input type="text" name="username" id="form_username" required style="width:100%; padding:8px; margin-bottom:5px;">
                    
                    <label>Mật khẩu:</label>
                    <input type="text" name="password" id="form_password" required style="width:100%; padding:8px;">
                </div>

                <label>Họ và Tên:</label>
                <input type="text" name="full_name" id="form_name" required style="width:100%; padding:8px; margin-bottom:10px;">

                <div style="display:flex; gap:10px;">
                    <div style="flex:1;">
                        <label>SĐT:</label>
                        <input type="text" name="phone" id="form_phone" required style="width:100%; padding:8px;">
                    </div>
                    <div style="flex:1;">
                        <label>Email:</label>
                        <input type="email" name="email" id="form_email" style="width:100%; padding:8px;">
                    </div>
                </div>

                <label style="margin-top:10px; display:block;">Chuyên khoa:</label>
                <input type="text" name="specialty" id="form_specialty" placeholder="VD: Nội tổng quát" required style="width:100%; padding:8px; margin-bottom:10px;">

                <label>Thuộc Khoa/Phòng:</label>
                <select name="department_id" id="form_dept" required style="width:100%; padding:8px; margin-bottom:15px;">
                    <option value="">-- Chọn Khoa --</option>
                    <?php foreach($departments as $dept): ?>
                        <option value="<?= $dept['department_id'] ?>"><?= $dept['department_name'] ?></option>
                    <?php endforeach; ?>
                </select>

                <button type="submit" id="btn_submit" style="background:#007bff; color:white; padding:10px; border:none; cursor:pointer; width:100%;">Lưu Bác Sĩ</button>
                <button type="button" onclick="resetForm()" style="background:#6c757d; color:white; padding:10px; border:none; cursor:pointer; width:100%; margin-top:5px;">Hủy / Nhập mới</button>
            </form>
        </div>

        <div class="table-box" style="flex:2;">
            <table style="width:100%; border-collapse:collapse;">
                <thead>
                    <tr style="background:#f1f1f1;">
                        <th>ID</th>
                        <th>Thông tin Bác sĩ</th>
                        <th>Chuyên môn</th>
                        <th>Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($doctors as $d): ?>
                    <tr style="border-bottom:1px solid #eee;">
                        <td>#<?= $d['doctor_id'] ?></td>
                        <td>
                            <strong style="color:#007bff;"><?= $d['full_name'] ?></strong><br>
                            <small>User: <i><?= $d['username'] ?></i></small><br>
                            <small>📞 <?= $d['sdt'] ?></small>
                        </td>
                        <td>
                            <b><?= $d['specialty'] ?></b><br>
                            <span style="background:#e2e6ea; padding:2px 5px; border-radius:3px; font-size:12px;">
                                <?= $d['department_name'] ?? 'Chưa phân khoa' ?>
                            </span>
                        </td>
                        <td>
                            <button onclick='editDoctor(<?= json_encode($d) ?>)' 
                                    style="background:#ffc107; border:none; padding:5px 10px; cursor:pointer; border-radius:3px;">Sửa</button>
                            
                            <form method="POST" style="display:inline;" onsubmit="return confirm('⚠️ Bạn có chắc muốn xóa bác sĩ này?\n(Lưu ý: Không thể xóa nếu bác sĩ đã có lịch khám)');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="doctor_id" value="<?= $d['doctor_id'] ?>">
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
    function editDoctor(data) {
        // Chuyển sang chế độ Sửa
        document.getElementById('form_title').innerText = '✏️ Sửa Thông Tin Bác Sĩ';
        document.getElementById('form_action').value = 'update';
        document.getElementById('form_id').value = data.doctor_id;
        
        // Điền dữ liệu cũ
        document.getElementById('form_name').value = data.full_name;
        document.getElementById('form_phone').value = data.sdt;
        document.getElementById('form_email').value = data.email;
        document.getElementById('form_specialty').value = data.specialty;
        document.getElementById('form_dept').value = data.department_id;

        // Ẩn phần Username/Password (Không cho sửa ở đây)
        document.getElementById('account_fields').style.display = 'none';
        document.getElementById('form_username').removeAttribute('required');
        document.getElementById('form_password').removeAttribute('required');

        // Đổi nút
        document.getElementById('btn_submit').innerText = 'Cập Nhật';
        document.getElementById('btn_submit').style.background = '#ffc107';
        document.getElementById('btn_submit').style.color = 'black';
    }

    function resetForm() {
        // Reset về chế độ Thêm mới
        document.getElementById('doctor_form').reset();
        document.getElementById('form_title').innerText = '➕ Thêm Bác Sĩ Mới';
        document.getElementById('form_action').value = 'add';
        document.getElementById('form_id').value = '';

        // Hiện lại phần Username/Password
        document.getElementById('account_fields').style.display = 'block';
        document.getElementById('form_username').setAttribute('required', 'true');
        document.getElementById('form_password').setAttribute('required', 'true');

        // Đổi nút
        document.getElementById('btn_submit').innerText = 'Lưu Bác Sĩ';
        document.getElementById('btn_submit').style.background = '#007bff';
        document.getElementById('btn_submit').style.color = 'white';
    }
</script>

<?php include 'includes/footer.php'; ?>