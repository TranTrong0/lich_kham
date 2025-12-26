<?php
/**
 * TRANG QUẢN LÝ NGƯỜI DÙNG (ADMIN)
 * Tương thích chuẩn với SQL Schema: Users <-> User_Roles <-> Roles
 */

require_once 'config/db.php';
include 'includes/header.php';
include 'includes/sidebar.php';

// --- 1. CHECK QUYỀN ADMIN ---
// (Giả sử lúc login bạn đã lưu 'role' vào session. Nếu chưa thì đoạn này có thể cần điều chỉnh tùy logic login)
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'Admin') {
    echo "<div class='content'><div class='alert alert-danger'>🚫 Bạn không có quyền truy cập trang này.</div></div>";
    include 'includes/footer.php'; exit();
}

$message = '';
$error = '';

// --- 2. XỬ LÝ FORM (POST) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $action = $_POST['action'];

        // A. THÊM NGƯỜI DÙNG MỚI
        if ($action == 'add_user') {
            // Lấy dữ liệu từ form
            $username = trim($_POST['username']);
            $password = $_POST['password']; // Trong SQL mẫu bạn để 123 plain text
            $fullName = trim($_POST['full_name']);
            $email    = trim($_POST['email']);
            $sdt      = trim($_POST['sdt']);
            $cccd     = trim($_POST['cccd']); // Bắt buộc vì Unique
            $sex      = $_POST['sex'];
            $dob      = $_POST['dob'];
            $role_id  = $_POST['role_id']; 

            // Kiểm tra dữ liệu cơ bản
            if(empty($username) || empty($password) || empty($fullName) || empty($cccd)) {
                throw new Exception("Vui lòng nhập đủ các trường bắt buộc (*)");
            }

            // Hash password (Nếu hệ thống dùng hash, nếu không giữ nguyên)
            // $passHash = password_hash($password, PASSWORD_DEFAULT); 
            $passHash = $password; // Giữ nguyên theo data mẫu của bạn

            $conn->beginTransaction();

            // BƯỚC 1: Insert vào bảng Users
            $sqlUser = "INSERT INTO Users (username, password_hash, full_name, email, sdt, cccd, sex, dob, is_active, created_at) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, GETDATE())";
            $stmt = $conn->prepare($sqlUser);
            $stmt->execute([$username, $passHash, $fullName, $email, $sdt, $cccd, $sex, $dob]);
            
            $newUserId = $conn->lastInsertId();

            // BƯỚC 2: Insert vào bảng User_Roles (Bảng trung gian)
            $sqlRole = "INSERT INTO User_Roles (user_id, role_id) VALUES (?, ?)";
            $stmtRole = $conn->prepare($sqlRole);
            $stmtRole->execute([$newUserId, $role_id]);

            // BƯỚC 3: Nếu là Bác sĩ -> Insert thêm vào bảng Doctors
            // Lấy tên Role để kiểm tra
            $stmtRoleName = $conn->prepare("SELECT role_name FROM Roles WHERE role_id = ?");
            $stmtRoleName->execute([$role_id]);
            $roleName = $stmtRoleName->fetchColumn();

            if ($roleName == 'Doctor') {
                $specialty = $_POST['specialty'] ?? 'Đa khoa';
                $deptId    = $_POST['department_id']; // Bắt buộc trong SQL Doctors
                
                if(empty($deptId)) throw new Exception("Vui lòng chọn Khoa cho bác sĩ.");

                $sqlDoc = "INSERT INTO Doctors (user_id, specialty, department_id) VALUES (?, ?, ?)";
                $stmtDoc = $conn->prepare($sqlDoc);
                $stmtDoc->execute([$newUserId, $specialty, $deptId]);
            }

            $conn->commit();
            $message = "✅ Đã tạo tài khoản <b>$username</b> ($roleName) thành công!";
        }

        // B. KHÓA / MỞ KHÓA TÀI KHOẢN
        elseif ($action == 'toggle_status') {
            $userId = $_POST['user_id'];
            $newStatus = $_POST['current_status'] == 1 ? 0 : 1;
            
            $stmt = $conn->prepare("UPDATE Users SET is_active = ? WHERE user_id = ?");
            $stmt->execute([$newStatus, $userId]);
            $message = "✅ Cập nhật trạng thái thành công!";
        }

        // C. RESET MẬT KHẨU
        elseif ($action == 'reset_pass') {
            $userId = $_POST['user_id'];
            $defaultPass = '123456'; // Reset về giống data mẫu
            
            $stmt = $conn->prepare("UPDATE Users SET password_hash = ? WHERE user_id = ?");
            $stmt->execute([$defaultPass, $userId]);
            $message = "🔄 Đã reset mật khẩu về: <b>123456</b>";
        }

    } catch (Exception $e) {
        if ($conn->inTransaction()) $conn->rollBack();
        
        // Xử lý thông báo lỗi SQL (Ví dụ trùng CCCD)
        $rawError = $e->getMessage();
        if (strpos($rawError, 'Violation of UNIQUE KEY') !== false) {
             $error = "❌ Lỗi: Username hoặc CCCD đã tồn tại!";
        } else {
             $parts = explode("] ", $rawError);
             $error = "❌ Lỗi: " . end($parts);
        }
    }
}

// --- 3. LẤY DỮ LIỆU ĐỂ HIỂN THỊ ---

// Lấy danh sách Roles
$roles = $conn->query("SELECT * FROM Roles")->fetchAll(PDO::FETCH_ASSOC);

// Lấy danh sách Khoa (Departments) - Để dùng khi thêm Bác sĩ
$departments = $conn->query("SELECT * FROM Departments")->fetchAll(PDO::FETCH_ASSOC);

// Lấy danh sách Users (JOIN 3 bảng: Users - User_Roles - Roles)
$sqlGet = "SELECT u.*, r.role_name as role, r.role_id 
           FROM Users u
           LEFT JOIN User_Roles ur ON u.user_id = ur.user_id
           LEFT JOIN Roles r ON ur.role_id = r.role_id
           ORDER BY u.created_at DESC";
$users = $conn->query($sqlGet)->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="content">
    <h2 style="border-bottom: 2px solid #007bff; padding-bottom: 10px;">👥 Quản Lý Người Dùng</h2>

    <?php if($message) echo "<div style='color:#155724; background:#d4edda; padding:15px; margin-bottom:20px; border-radius:5px;'>$message</div>"; ?>
    <?php if($error) echo "<div style='color:#721c24; background:#f8d7da; padding:15px; margin-bottom:20px; border-radius:5px;'>$error</div>"; ?>

    <button onclick="document.getElementById('modal_add').style.display='block'" 
            style="background:#007bff; color:white; padding:10px 20px; border:none; border-radius:5px; cursor:pointer; font-weight:bold; margin-bottom:20px;">
        + Thêm Nhân Viên Mới
    </button>

    <div class="table-box" style="background:white; padding:20px; border-radius:8px; box-shadow:0 0 10px rgba(0,0,0,0.1); overflow-x:auto;">
        <table style="width:100%; border-collapse:collapse; min-width:800px;">
            <thead>
                <tr style="background:#f8f9fa; border-bottom:2px solid #dee2e6;">
                    <th style="padding:10px;">ID</th>
                    <th style="padding:10px;">Username</th>
                    <th style="padding:10px;">Họ Tên</th>
                    <th style="padding:10px;">Vai Trò</th>
                    <th style="padding:10px;">Trạng Thái</th>
                    <th style="padding:10px; text-align:center;">Hành Động</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($users as $u): ?>
                <tr style="border-bottom:1px solid #eee;">
                    <td style="padding:10px; color:#888;">#<?= $u['user_id'] ?></td>
                    <td style="padding:10px;">
                        <span style="font-weight:bold; color:#007bff;"><?= htmlspecialchars($u['username']) ?></span>
                        <br><small><?= htmlspecialchars($u['email']) ?></small>
                    </td>
                    <td style="padding:10px;">
                        <?= htmlspecialchars($u['full_name']) ?>
                        <br><small>CCCD: <?= htmlspecialchars($u['cccd']) ?></small>
                    </td>
                    
                    <td style="padding:10px;">
                        <?php 
                            $bg = '#6c757d'; 
                            if ($u['role'] == 'Admin') $bg = '#dc3545';
                            if ($u['role'] == 'Doctor') $bg = '#28a745';
                            if ($u['role'] == 'Receptionist') $bg = '#17a2b8';
                        ?>
                        <span style="background:<?= $bg ?>; color:white; padding:3px 8px; border-radius:10px; font-size:0.85em;">
                            <?= htmlspecialchars($u['role'] ?? 'Chưa cấp quyền') ?>
                        </span>
                    </td>

                    <td style="padding:10px;">
                        <?= $u['is_active'] ? '<span style="color:green; font-weight:bold;">Hoạt động</span>' : '<span style="color:red; font-weight:bold;">Đã khóa</span>' ?>
                    </td>
                    <td style="padding:10px; text-align:center;">
                        <form method="POST" style="display:inline-block;" onsubmit="return confirm('Bạn có chắc muốn đổi trạng thái?');">
                            <input type="hidden" name="action" value="toggle_status">
                            <input type="hidden" name="user_id" value="<?= $u['user_id'] ?>">
                            <input type="hidden" name="current_status" value="<?= $u['is_active'] ?>">
                            <button type="submit" style="border:1px solid #ccc; background:white; padding:5px 8px; cursor:pointer; border-radius:4px;" title="Khóa/Mở">🔒</button>
                        </form>
                        
                        <form method="POST" style="display:inline-block; margin-left:5px;" onsubmit="return confirm('Mật khẩu sẽ về 123456. Tiếp tục?');">
                            <input type="hidden" name="action" value="reset_pass">
                            <input type="hidden" name="user_id" value="<?= $u['user_id'] ?>">
                            <button type="submit" style="border:1px solid #ffc107; background:#fff3cd; color:#856404; padding:5px 8px; cursor:pointer; border-radius:4px;" title="Reset Password">🔄</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div id="modal_add" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:999; overflow-y: auto;">
        <div style="background:white; width:600px; margin:30px auto; padding:25px; border-radius:8px; box-shadow:0 5px 15px rgba(0,0,0,0.3);">
            <div style="display:flex; justify-content:space-between; margin-bottom:15px; border-bottom:1px solid #eee; padding-bottom:10px;">
                <h3 style="margin:0; color:#007bff;">Thêm Người Dùng Mới</h3>
                <span onclick="document.getElementById('modal_add').style.display='none'" style="cursor:pointer; font-size:24px;">&times;</span>
            </div>
            
            <form method="POST">
                <input type="hidden" name="action" value="add_user">
                
                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:15px; margin-bottom:10px;">
                    <div>
                        <label>Username (*)</label>
                        <input type="text" name="username" required style="width:100%; padding:8px; border:1px solid #ddd; border-radius:4px;">
                    </div>
                    <div>
                        <label>Password (*)</label>
                        <input type="password" name="password" required style="width:100%; padding:8px; border:1px solid #ddd; border-radius:4px;">
                    </div>
                </div>

                <div style="margin-bottom:10px;">
                    <label>Họ và Tên (*)</label>
                    <input type="text" name="full_name" required style="width:100%; padding:8px; border:1px solid #ddd; border-radius:4px;">
                </div>

                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:15px; margin-bottom:10px;">
                    <div>
                        <label>Email</label>
                        <input type="email" name="email" style="width:100%; padding:8px; border:1px solid #ddd; border-radius:4px;">
                    </div>
                    <div>
                        <label>Số điện thoại</label>
                        <input type="text" name="sdt" style="width:100%; padding:8px; border:1px solid #ddd; border-radius:4px;">
                    </div>
                </div>

                <div style="display:grid; grid-template-columns: 2fr 1fr; gap:15px; margin-bottom:10px;">
                    <div>
                        <label>CCCD/CMND (*)</label>
                        <input type="text" name="cccd" required placeholder="Nhập số CCCD khác nhau" style="width:100%; padding:8px; border:1px solid #ddd; border-radius:4px;">
                    </div>
                    <div>
                        <label>Giới tính</label>
                        <select name="sex" style="width:100%; padding:8px; border:1px solid #ddd; border-radius:4px;">
                            <option value="Nam">Nam</option>
                            <option value="Nữ">Nữ</option>
                            <option value="Khác">Khác</option>
                        </select>
                    </div>
                </div>
                
                <div style="margin-bottom:15px;">
                     <label>Ngày sinh</label>
                     <input type="date" name="dob" value="1990-01-01" style="width:100%; padding:8px; border:1px solid #ddd; border-radius:4px;">
                </div>

                <hr style="border:0; border-top:1px dashed #ccc; margin: 15px 0;">

                <div style="margin-bottom:15px;">
                    <label style="font-weight:bold;">Vai trò hệ thống (*)</label>
                    <select name="role_id" id="role_select" onchange="toggleDoctorFields()" required style="width:100%; padding:10px; border:1px solid #007bff; border-radius:4px;">
                        <?php foreach($roles as $r): ?>
                            <option value="<?= $r['role_id'] ?>" data-name="<?= $r['role_name'] ?>">
                                <?= $r['role_name'] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div id="doctor_fields" style="display:none; background:#e9f7ef; padding:15px; border-radius:5px; border:1px solid #28a745; margin-bottom:15px;">
                    <h4 style="margin-top:0; color:#155724;">Thông tin Bác sĩ</h4>
                    
                    <div style="margin-bottom:10px;">
                        <label>Thuộc Khoa (*)</label>
                        <select name="department_id" style="width:100%; padding:8px;">
                            <option value="">-- Chọn Khoa --</option>
                            <?php foreach($departments as $d): ?>
                                <option value="<?= $d['department_id'] ?>"><?= $d['department_name'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label>Chuyên khoa (Hiển thị)</label>
                        <input type="text" name="specialty" placeholder="VD: Nội tổng quát" style="width:100%; padding:8px;">
                    </div>
                </div>

                <button type="submit" style="background:#28a745; color:white; width:100%; padding:12px; border:none; cursor:pointer; font-weight:bold; font-size:16px; border-radius:4px;">💾 Lưu Người Dùng</button>
            </form>
        </div>
    </div>
</div>

<script>
    function toggleDoctorFields() {
        var select = document.getElementById('role_select');
        // Lấy tên role từ attribute data-name
        var selectedRoleName = select.options[select.selectedIndex].getAttribute('data-name');
        var docFields = document.getElementById('doctor_fields');
        
        if (selectedRoleName === 'Doctor') {
            docFields.style.display = 'block';
        } else {
            docFields.style.display = 'none';
        }
    }
    
    // Chạy 1 lần khi load trang để check trạng thái ban đầu
    toggleDoctorFields();
</script>

<?php include 'includes/footer.php'; ?>