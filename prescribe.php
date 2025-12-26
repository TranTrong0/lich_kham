<?php
require_once 'config/db.php';
require_once 'includes/functions.php';
include 'includes/header.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $encounter_id = $_POST['encounter_id'];
    $drug_id = $_POST['drug_id'];
    $quantity = $_POST['quantity'];
    $dosage = $_POST['dosage'];

    try {
        $stmt = $conn->prepare("EXEC sp_KeDonThuoc @encounter_id = ?, @drug_id = ?, @quantity = ?, @dosage = ?");
        $stmt->execute([$encounter_id, $drug_id, $quantity, $dosage]);
        $message = "Đã kê thuốc thành công! (Kho đã tự động trừ)";
    } catch (PDOException $e) {
        $rawError = $e->getMessage();
        $parts = explode("] ", $rawError);
        $error = "Lỗi " . end($parts);
    }
}

$encounters = getRecentEncounters($conn);
$drugs = getAllDrugs($conn);

include 'includes/sidebar.php';
?>

<div class="content">
    <h2> Kê Đơn Thuốc</h2>
    
    <?php if($message): ?><div style="color:green; background:#e6fffa; padding:15px; margin-bottom:20px; border-left:5px solid green;"><?= $message ?></div><?php endif; ?>
    <?php if($error): ?><div style="color:red; background:#fff5f5; padding:15px; margin-bottom:20px; border-left:5px solid red;"><?= $error ?></div><?php endif; ?>

    <div class="table-box" style="max-width: 600px;">
        <form method="POST">
            <div style="margin-bottom: 15px;">
                <label><b>Chọn Ca Khám (Bệnh nhân):</b></label>
                <select name="encounter_id" style="width:100%; padding:10px; margin-top:5px;" required>
                    <?php foreach($encounters as $e): ?>
                        <option value="<?= $e['encounter_id'] ?>">
                            #<?= $e['encounter_id'] ?> - <?= $e['full_name'] ?> (<?= date('d/m/Y H:i', strtotime($e['encounter_datetime'])) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="margin-bottom: 15px;">
                <label><b>Chọn Thuốc:</b></label>
                <select name="drug_id" style="width:100%; padding:10px; margin-top:5px;" required>
                    <?php foreach($drugs as $d): ?>
                        <option value="<?= $d['drug_id'] ?>"><?= $d['drug_name'] ?> (Đơn vị: <?= $d['unit'] ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="display:flex; gap:10px;">
                <div style="flex:1; margin-bottom: 15px;">
                    <label><b>Số lượng:</b></label>
                    <input type="number" name="quantity" min="1" style="width:100%; padding:10px; margin-top:5px;" required>
                </div>
                <div style="flex:2; margin-bottom: 15px;">
                    <label><b>Liều dùng (Sáng/Trưa/Chiều):</b></label>
                    <input type="text" name="dosage" placeholder="VD: Sáng 1, Chiều 1" style="width:90%; padding:10px; margin-top:5px;" required>
                </div>
            </div>

            <button type="submit" style="background:#28a745; color:white; padding:10px 20px; border:none; cursor:pointer; width:100%;">➕ Thêm thuốc vào đơn</button>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>