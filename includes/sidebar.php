<div class="sidebar">
    <h2>🏥 Admin Clinic</h2>
    <div class="menu">
    <a href="index.php" class="<?= basename($_SERVER['PHP_SELF'])=='index.php'?'active':'' ?>">📊 Tổng quan</a>
    
    <?php if($_SESSION['role'] == 'Receptionist' || $_SESSION['role'] == 'Admin'): ?>
        <a href="booking.php" class="<?= basename($_SERVER['PHP_SELF'])=='booking.php'?'active':'' ?>">📅 Đặt Lịch Khám</a>
        <a href="appointments.php" class="<?= basename($_SERVER['PHP_SELF'])=='appointments.php'?'active':'' ?>">📋 Check-in Hôm Nay</a>
    <?php endif; ?>

    <?php if($_SESSION['role'] == 'Doctor'): ?>
        <a href="doctor_exam.php" class="<?= basename($_SERVER['PHP_SELF'])=='doctor_exam.php'?'active':'' ?>">🩺 Khám Bệnh (DS Chờ)</a>
    <?php endif; ?>

    <?php if($_SESSION['role'] == 'Admin' || $_SESSION['role'] == 'Doctor'): ?>
        <a href="prescribe.php" class="<?= basename($_SERVER['PHP_SELF'])=='prescribe.php'?'active':'' ?>">💊 Kê Đơn Thuốc</a>
    <?php endif; ?>
    
    <?php if($_SESSION['role'] == 'Admin'): ?>
        <a href="departments.php" class="<?= basename($_SERVER['PHP_SELF'])=='departments.php'?'active':'' ?>">🏢 Quản lý Khoa Phòng</a>
        <a href="doctors.php" class="<?= basename($_SERVER['PHP_SELF'])=='doctors.php'?'active':'' ?>">👨‍⚕️ Quản lý Bác sĩ</a>
        <a href="schedule.php" class="<?= basename($_SERVER['PHP_SELF'])=='schedule.php'?'active':'' ?>">📅 Lịch làm việc</a>
        <a href="drugs.php" class="<?= basename($_SERVER['PHP_SELF'])=='drugs.php'?'active':'' ?>">📦 Quản lý Kho Thuốc</a>
        <a href="report.php" class="<?= basename($_SERVER['PHP_SELF'])=='report.php'?'active':'' ?>">📉 Báo Cáo</a>
        <?php if(isset($_SESSION['role']) && $_SESSION['role'] == 'Admin'): ?>
    <hr style="border: 0; border-top: 1px solid #555; margin: 10px 0;"> <a href="users.php" class="menu-item" style="color: #ffc107;">
        👥 Quản Lý Người Dùng
    </a>
    <?php endif; ?>
    <?php endif; ?>
    <a href="prescription_history.php" class="menu-item">
    💊 Lịch Sử Kê Đơn
    </a>
    <a href="logout.php" style="color: #ff6b6b;">🚪 Đăng xuất</a>
</div>
</div>