<?php
// 1. Hàm lấy thống kê (Gọi SP sp_GetDashboardStats)
function getDashboardStats($conn) {
    try {
        $stmt = $conn->query("EXEC sp_GetDashboardStats");
        return $stmt->fetch(PDO::FETCH_ASSOC); // Lấy luôn 1 dòng chứa cả 4 số
    } catch (PDOException $e) {
        return ['today' => 0, 'patients' => 0, 'doctors' => 0, 'pending' => 0];
    }
}

// 2. Hàm lấy danh sách lịch hẹn (Gọi SP sp_GetAppointmentsList)
function getAppointments($conn, $role, $userId, $keyword = '', $date = '') {
    try {
        // Xử lý logic Doctor ID:
        // Nếu là Doctor thì phải tìm ID bác sĩ tương ứng với User ID đó
        $viewAsDoctorId = null;
        if ($role == 'Doctor') {
            $stmtDoc = $conn->prepare("SELECT doctor_id FROM Doctors WHERE user_id = ?");
            $stmtDoc->execute([$userId]);
            $viewAsDoctorId = $stmtDoc->fetchColumn();
        }

        // Xử lý tham số tìm kiếm (NULL nếu rỗng)
        $p_keyword = empty($keyword) ? null : $keyword;
        $p_date = empty($date) ? null : $date;

        // Gọi Procedure
        $sql = "EXEC sp_GetAppointmentsList @ViewAsDoctorId = ?, @Keyword = ?, @FilterDate = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$viewAsDoctorId, $p_keyword, $p_date]);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {
        return [];
    }
}

// --- CÁC HÀM HỖ TRỢ KHÁC (Dùng View hoặc Query đơn giản) ---

function getAllDoctors($conn) {
    // Gọi View đã tạo
    $stmt = $conn->query("SELECT * FROM v_DoctorList");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getAllPatients($conn) {
    $stmt = $conn->query("SELECT patient_id, full_name, cccd FROM Patients");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getAllDrugs($conn) {
    $stmt = $conn->query("SELECT drug_id, drug_name, unit FROM Drugs");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getRecentEncounters($conn) {
    // Câu này vẫn giữ nguyên vì logic JOIN đơn giản, hoặc bạn có thể tạo View nếu muốn
    $sql = "SELECT me.encounter_id, p.full_name, me.encounter_datetime 
            FROM Medical_Encounters me 
            JOIN Patients p ON me.patient_id = p.patient_id 
            ORDER BY me.encounter_datetime DESC";
    return $conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

function getAllDoctorSchedules($conn) {
    // Logic format ngày giờ nên để SQL xử lý (như cũ là tốt)
    // Hoặc tạo View v_DoctorSchedules để gọi cho gọn
    $sql = "SELECT doctor_id, day_of_week, 
            FORMAT(CAST(start_time AS DATETIME), 'HH:mm') as start_time, 
            FORMAT(CAST(end_time AS DATETIME), 'HH:mm') as end_time 
            FROM Doctor_Schedules";
    return $conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

function convertToVietnameseDay($dateString) {
    // Lấy tên thứ tiếng Anh (Monday, Tuesday...)
    $englishDay = date('l', strtotime($dateString));

    $daysMap = [
        'Monday'    => 'Thứ 2',
        'Tuesday'   => 'Thứ 3',
        'Wednesday' => 'Thứ 4',
        'Thursday'  => 'Thứ 5',
        'Friday'    => 'Thứ 6',
        'Saturday'  => 'Thứ 7',
        'Sunday'    => 'Chủ Nhật'
    ];

    // Trả về tên tiếng Việt, nếu không tìm thấy thì trả về gốc
    return $daysMap[$englishDay] ?? $englishDay;
}
?>