<?php
require_once 'config/db.php';
include 'includes/header.php';
include 'includes/sidebar.php';

// --- CHECK QUYỀN (Chỉ Admin mới được vào) ---
if ($_SESSION['role'] != 'Admin') {
    echo "<div class='content'><h2 style='color:red'>🚫 Bạn không có quyền!</h2></div>";
    include 'includes/footer.php'; exit();
}

$message = '';
$error = '';

// --- XỬ LÝ FORM ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // 1. Xử lý Thêm thuốc mới
    if (isset($_POST['action']) && $_POST['action'] == 'add_drug') {
        $name = $_POST['drug_name'];
        $unit = $_POST['unit'];
        try {
            $conn->beginTransaction();
            // Thêm vào bảng Drugs
            $stmt = $conn->prepare("INSERT INTO Drugs (drug_name, unit) VALUES (?, ?)");
            $stmt->execute([$name, $unit]);
            $new_id = $conn->lastInsertId();
            
            // Khởi tạo kho = 0 (Bắt buộc)
            $conn->exec("INSERT INTO Drug_Inventory (drug_id, quantity_on_hand) VALUES ($new_id, 0)");
            
            $conn->commit();
            $message = "✅ Đã thêm thuốc mới: $name";
        } catch (Exception $e) {
            $conn->rollBack();
            $error = "❌ Lỗi: " . $e->getMessage();
        }
    }
    
    // 2. Xử lý Nhập kho (Tăng số lượng)
    if (isset($_POST['action']) && $_POST['action'] == 'import_stock') {
        $drug_id = $_POST['drug_id'];
        $amount = (int)$_POST['amount'];
        
        if ($amount > 0) {
            $stmt = $conn->prepare("UPDATE Drug_Inventory SET quantity_on_hand = quantity_on_hand + ? WHERE drug_id = ?");
            $stmt->execute([$amount, $drug_id]);
            $message = "✅ Đã nhập thêm $amount đơn vị vào kho.";
        } else {
            $error = "❌ Số lượng nhập phải lớn hơn 0";
        }
    }
}

// Lấy danh sách thuốc + tồn kho
$sql = "SELECT d.drug_id, d.drug_name, d.unit, i.quantity_on_hand 
        FROM Drugs d JOIN Drug_Inventory i ON d.drug_id = i.drug_id";
$drugs = $conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="content">
    <h2>💊 Quản Lý Kho Thuốc</h2>
    <?php if($message) echo "<div style='color:green; background:#e6fffa; padding:10px;'>$message</div>"; ?>
    <?php if($error) echo "<div style='color:red; background:#fff5f5; padding:10px;'>$error</div>"; ?>

    <div style="display:flex; gap:20px; margin-top:20px;">
        <div class="table-box" style="flex:1;">
            <h3>➕ Thêm Thuốc Mới</h3>
            <form method="POST">
                <input type="hidden" name="action" value="add_drug">
                <label>Tên thuốc:</label>
                <input type="text" name="drug_name" required style="width:100%; padding:8px; margin-bottom:10px;">
                <label>Đơn vị tính:</label>
                <input type="text" name="unit" placeholder="Viên, Vỉ, Chai..." required style="width:100%; padding:8px; margin-bottom:10px;">
                <button type="submit" style="background:#007bff; color:white; padding:8px 15px; border:none; cursor:pointer;">Lưu Thuốc</button>
            </form>
        </div>

        <div class="table-box" style="flex:1;">
            <h3>📦 Nhập Hàng Vào Kho</h3>
            <form method="POST">
                <input type="hidden" name="action" value="import_stock">
                <label>Chọn thuốc:</label>
                <select name="drug_id" style="width:100%; padding:8px; margin-bottom:10px;">
                    <?php foreach($drugs as $d): ?>
                        <option value="<?= $d['drug_id'] ?>"><?= $d['drug_name'] ?> (Tồn: <?= $d['quantity_on_hand'] ?>)</option>
                    <?php endforeach; ?>
                </select>
                <label>Số lượng nhập thêm:</label>
                <input type="number" name="amount" min="1" required style="width:100%; padding:8px; margin-bottom:10px;">
                <button type="submit" style="background:#28a745; color:white; padding:8px 15px; border:none; cursor:pointer;">Nhập Kho</button>
            </form>
        </div>
    </div>

    <div class="table-box">
        <h3>Danh mục hiện có</h3>
        <table>
            <thead>
                <tr style="background:#f1f1f1;">
                    <th>ID</th>
                    <th>Tên Thuốc</th>
                    <th>Đơn Vị</th>
                    <th>Tồn Kho</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($drugs as $d): ?>
                <tr>
                    <td>#<?= $d['drug_id'] ?></td>
                    <td style="font-weight:bold; color:#007bff"><?= $d['drug_name'] ?></td>
                    <td><?= $d['unit'] ?></td>
                    <td style="font-weight:bold; color:<?= $d['quantity_on_hand'] < 10 ? 'red' : 'green' ?>">
                        <?= $d['quantity_on_hand'] ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include 'includes/footer.php'; ?>