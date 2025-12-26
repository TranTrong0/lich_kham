/* ==========================================================================
   PHẦN 1: TẠO CẤU TRÚC DATABASE & TABLES
   ========================================================================== */

USE master;
GO

-- 1. Xóa Database cũ nếu có (để làm sạch hoàn toàn)
IF EXISTS (SELECT * FROM sys.databases WHERE name = 'ClinicManagementDB')
BEGIN
    ALTER DATABASE ClinicManagementDB SET SINGLE_USER WITH ROLLBACK IMMEDIATE;
    DROP DATABASE ClinicManagementDB;
END
GO

-- 2. Tạo Database mới
CREATE DATABASE ClinicManagementDB;
GO
USE ClinicManagementDB;
GO

-- 3. Bảng Roles (Vai trò)
CREATE TABLE Roles (
    role_id     INT IDENTITY(1,1) PRIMARY KEY,
    role_name   NVARCHAR(50) NOT NULL UNIQUE
);
GO

-- 4. Bảng Users (Người dùng hệ thống)
CREATE TABLE Users (
    user_id         INT IDENTITY(1,1) PRIMARY KEY,
    username        VARCHAR(50) NOT NULL UNIQUE,
    password_hash   VARCHAR(255) NOT NULL,
    full_name       NVARCHAR(100) NOT NULL,
    email           VARCHAR(100),
    sdt             VARCHAR(15),
    cccd            VARCHAR(20) UNIQUE,
    sex             NVARCHAR(10) CHECK (sex IN (N'Nam', N'Nữ', N'Khác')),
    dob             DATE,
    is_active       BIT DEFAULT 1,
    created_at      DATETIME DEFAULT GETDATE()
);
GO

-- 5. Bảng User_Roles (Phân quyền N-N)
CREATE TABLE User_Roles (
    user_id     INT,
    role_id     INT,
    PRIMARY KEY (user_id, role_id),
    FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (role_id) REFERENCES Roles(role_id) ON DELETE CASCADE
);
GO

-- 6. Bảng Departments (Khoa phòng)
-- Lưu ý: head_doctor_id tạo sau vì bảng Doctors chưa có
CREATE TABLE Departments (
    department_id           INT IDENTITY(1,1) PRIMARY KEY,
    department_name         NVARCHAR(100) NOT NULL UNIQUE,
    parent_department_id    INT,
    head_doctor_id          INT, -- Sẽ tạo FK sau
    phone_number            VARCHAR(20),
    FOREIGN KEY (parent_department_id) REFERENCES Departments(department_id)
);
GO

-- 7. Bảng Doctors (Bác sĩ)
CREATE TABLE Doctors (
    doctor_id       INT IDENTITY(1,1) PRIMARY KEY,
    user_id         INT NOT NULL UNIQUE, -- Link 1-1 với Users
    department_id   INT,
    specialty       NVARCHAR(100),
    FOREIGN KEY (user_id) REFERENCES Users(user_id),
    FOREIGN KEY (department_id) REFERENCES Departments(department_id)
);
GO

-- 8. Cập nhật mối quan hệ vòng giữa Departments và Doctors
ALTER TABLE Departments
ADD CONSTRAINT FK_Departments_HeadDoctor
FOREIGN KEY (head_doctor_id) REFERENCES Doctors(doctor_id);
GO

-- 9. Bảng Patients (Bệnh nhân)
CREATE TABLE Patients (
    patient_id      INT IDENTITY(1,1) PRIMARY KEY,
    full_name       NVARCHAR(100) NOT NULL,
    dob             DATE NOT NULL,
    sex             NVARCHAR(10),
    sdt             VARCHAR(15),
    cccd            VARCHAR(20) UNIQUE,
    address         NVARCHAR(255)
);
GO

-- 10. Bảng Doctor_Schedules (Lịch làm việc)
CREATE TABLE Doctor_Schedules (
    schedule_id     INT IDENTITY(1,1) PRIMARY KEY,
    doctor_id       INT NOT NULL,
    day_of_week     NVARCHAR(10) NOT NULL, -- VD: 'Thứ 2'
    start_time      TIME(0) NOT NULL,
    end_time        TIME(0) NOT NULL,
    FOREIGN KEY (doctor_id) REFERENCES Doctors(doctor_id) ON DELETE CASCADE,
    CONSTRAINT CK_Schedule_Time CHECK (end_time > start_time)
);
GO

-- 11. Bảng Appointments (Lịch hẹn)
CREATE TABLE Appointments (
    appointment_id          INT IDENTITY(1,1) PRIMARY KEY,
    patient_id              INT NOT NULL,
    doctor_id               INT NOT NULL,
    appointment_datetime    DATETIME NOT NULL,
    status                  NVARCHAR(20) DEFAULT N'Scheduled', -- Scheduled, Completed, Cancelled
    notes                   NVARCHAR(MAX),
    FOREIGN KEY (patient_id) REFERENCES Patients(patient_id),
    FOREIGN KEY (doctor_id) REFERENCES Doctors(doctor_id)
);
GO

-- 12. Bảng Medical_Encounters (Lần khám bệnh)
CREATE TABLE Medical_Encounters (
    encounter_id        INT IDENTITY(1,1) PRIMARY KEY,
    appointment_id      INT UNIQUE, -- Link 1-1 với Lịch hẹn
    patient_id          INT NOT NULL,
    doctor_id           INT NOT NULL,
    encounter_datetime  DATETIME DEFAULT GETDATE(),
    symptoms            NVARCHAR(MAX), -- Triệu chứng
    diagnosis           NVARCHAR(MAX), -- Chẩn đoán
    treatment_notes     NVARCHAR(MAX), -- Hướng điều trị
    FOREIGN KEY (appointment_id) REFERENCES Appointments(appointment_id),
    FOREIGN KEY (patient_id) REFERENCES Patients(patient_id),
    FOREIGN KEY (doctor_id) REFERENCES Doctors(doctor_id)
);
GO

-- 13. Bảng Drugs (Danh mục thuốc)
CREATE TABLE Drugs (
    drug_id     INT IDENTITY(1,1) PRIMARY KEY,
    drug_name   NVARCHAR(100) NOT NULL UNIQUE,
    unit        NVARCHAR(20) -- Viên, Vỉ, Hộp
);
GO

-- 14. Bảng Drug_Inventory (Kho thuốc)
CREATE TABLE Drug_Inventory (
    drug_id             INT PRIMARY KEY, -- Vừa là PK vừa là FK 1-1
    quantity_on_hand    INT DEFAULT 0 CHECK (quantity_on_hand >= 0),
    FOREIGN KEY (drug_id) REFERENCES Drugs(drug_id) ON DELETE CASCADE
);
GO

-- 15. Bảng Prescriptions (Toa thuốc - Header)
CREATE TABLE Prescriptions (
    prescription_id     INT IDENTITY(1,1) PRIMARY KEY,
    encounter_id        INT NOT NULL UNIQUE,
    create_date         DATETIME DEFAULT GETDATE(),
    FOREIGN KEY (encounter_id) REFERENCES Medical_Encounters(encounter_id)
);
GO

-- 16. Bảng Prescription_Details (Chi tiết toa - Many-to-Many)
CREATE TABLE Prescription_Details (
    prescription_id     INT,
    drug_id             INT,
    quantity            INT NOT NULL CHECK (quantity > 0),
    dosage              NVARCHAR(200), -- Liều dùng
    PRIMARY KEY (prescription_id, drug_id),
    FOREIGN KEY (prescription_id) REFERENCES Prescriptions(prescription_id) ON DELETE CASCADE,
    FOREIGN KEY (drug_id) REFERENCES Drugs(drug_id)
);
GO

PRINT N'=== PHẦN 1: TẠO BẢNG THÀNH CÔNG ===';

/* ==========================================================================
   PHẦN 2: NHẬP DỮ LIỆU MẪU (MOCK DATA)
   ========================================================================== */

USE ClinicManagementDB;
GO

-- 1. Thêm Roles
INSERT INTO Roles (role_name) VALUES (N'Admin'), (N'Doctor'), (N'Receptionist');

-- 2. Thêm Users
INSERT INTO Users (username, password_hash, full_name, sdt, sex, dob) VALUES 
('admin', '123', N'Quản Trị Viên', '0901', N'Nam', '1990-01-01'),
('bs.hung', '123', N'BS. Nguyễn Văn Hùng', '0902', N'Nam', '1980-05-10'),
('bs.mai', '123', N'BS. Trần Thị Mai', '0903', N'Nữ', '1985-08-20'),
('letan', '123', N'Lê Thị Lễ Tân', '0904', N'Nữ', '1995-12-01');

-- 3. Gán quyền (User_Roles)
INSERT INTO User_Roles (user_id, role_id) VALUES (1, 1), (2, 2), (3, 2), (4, 3);

-- 4. Thêm Khoa (Departments)
INSERT INTO Departments (department_name, parent_department_id) VALUES 
(N'Khoa Khám Bệnh', NULL), -- ID 1
(N'Khoa Nội', 1),          -- ID 2
(N'Khoa Ngoại', 1);        -- ID 3

-- 5. Thêm Bác sĩ (Doctors)
INSERT INTO Doctors (user_id, department_id, specialty) VALUES 
(2, 2, N'Nội Tổng Quát'), -- BS Hùng (User 2) thuộc Khoa Nội
(3, 3, N'Ngoại Chấn Thương'); -- BS Mai (User 3) thuộc Khoa Ngoại

-- 6. Cập nhật Trưởng khoa
UPDATE Departments SET head_doctor_id = 1 WHERE department_id = 2; -- BS Hùng làm trưởng Khoa Nội

-- 7. Thêm Bệnh nhân (Patients)
INSERT INTO Patients (full_name, dob, sex, sdt) VALUES 
(N'Nguyễn Văn Bệnh', '1990-01-01', N'Nam', '0912345678'),
(N'Trần Thị Ốm', '1992-02-02', N'Nữ', '0987654321');

-- 8. Thêm Thuốc & Kho (Drugs & Inventory)
INSERT INTO Drugs (drug_name, unit) VALUES
(N'Paracetamol 500mg', N'Viên'), (N'Vitamin C', N'Tuýp');
INSERT INTO Drug_Inventory (drug_id, quantity_on_hand) VALUES
(1, 1000), (2, 500);

-- 9. Thêm Lịch hẹn (Appointments)
INSERT INTO Appointments (patient_id, doctor_id, appointment_datetime, status, notes) VALUES
(1, 1, GETDATE(), N'Completed', N'Đau đầu'); -- Hẹn hôm nay

-- 10. Thêm Khám bệnh & Kê toa (Encounters, Prescriptions)
-- Khám
INSERT INTO Medical_Encounters (appointment_id, patient_id, doctor_id, symptoms, diagnosis) VALUES
(1, 1, 1, N'Đau đầu, sốt nhẹ', N'Cảm cúm');

-- Kê toa (Lấy encounter_id = 1)
INSERT INTO Prescriptions (encounter_id) VALUES (1);

-- Chi tiết thuốc (Lấy prescription_id = 1)
INSERT INTO Prescription_Details (prescription_id, drug_id, quantity, dosage) VALUES
(1, 1, 10, N'Sáng 1, Chiều 1'); -- Kê 10 viên Paracetamol

-- Thêm lịch mới
INSERT INTO Doctor_Schedules (doctor_id, day_of_week, start_time, end_time)
VALUES 
-- 1. Lịch của Bác sĩ ID 1 (BS. Hùng)
(1, N'Thứ 2', '08:00:00', '17:00:00'), -- Làm cả ngày Thứ 2
(1, N'Thứ 4', '08:00:00', '12:00:00'), -- Chỉ làm sáng Thứ 4
(1, N'Thứ 6', '13:00:00', '17:00:00'), -- Chỉ làm chiều Thứ 6

-- 2. Lịch của Bác sĩ ID 2 (BS. Mai)
(2, N'Thứ 3', '08:00:00', '17:00:00'), -- Làm cả ngày Thứ 3
(2, N'Thứ 5', '08:00:00', '17:00:00'); -- Làm cả ngày Thứ 5
GO

-- Kiểm tra lại xem đã vào chưa
SELECT 
    d.doctor_id,
    u.full_name,
    ds.day_of_week,
    ds.start_time,
    ds.end_time
FROM Doctor_Schedules ds
JOIN Doctors d ON ds.doctor_id = d.doctor_id
JOIN Users u ON d.user_id = u.user_id;
GO

PRINT N'=== PHẦN 2: NHẬP DỮ LIỆU THÀNH CÔNG ===';



USE ClinicManagementDB;
GO

/* ==========================================================================
   BƯỚC 0: DỌN DẸP DỮ LIỆU CŨ & RESET ID (ĐỂ TRÁNH LỖI KHI CHẠY LẠI)
   ========================================================================== */
-- Tắt kiểm tra khóa ngoại tạm thời để xóa dữ liệu dễ dàng
EXEC sp_msforeachtable "ALTER TABLE ? NOCHECK CONSTRAINT all";

-- Xóa dữ liệu các bảng (theo thứ tự ngược)
DELETE FROM Prescription_Details;
DELETE FROM Prescriptions;
DELETE FROM Drug_Inventory;
DELETE FROM Drugs;
DELETE FROM Medical_Encounters;
DELETE FROM Appointments;
DELETE FROM Doctor_Schedules;
DELETE FROM Patients;
DELETE FROM Doctors; -- Reset Head Doctor trong Departments về NULL trước khi xóa Doctor
UPDATE Departments SET head_doctor_id = NULL;
DELETE FROM Departments;
DELETE FROM User_Roles;
DELETE FROM Users;
DELETE FROM Roles;

-- Reset bộ đếm ID về 0 (để Insert bắt đầu từ 1)
DBCC CHECKIDENT ('Roles', RESEED, 0);
DBCC CHECKIDENT ('Users', RESEED, 0);
DBCC CHECKIDENT ('Departments', RESEED, 0);
DBCC CHECKIDENT ('Doctors', RESEED, 0);
DBCC CHECKIDENT ('Patients', RESEED, 0);
DBCC CHECKIDENT ('Doctor_Schedules', RESEED, 0);
DBCC CHECKIDENT ('Appointments', RESEED, 0);
DBCC CHECKIDENT ('Medical_Encounters', RESEED, 0);
DBCC CHECKIDENT ('Drugs', RESEED, 0);
DBCC CHECKIDENT ('Prescriptions', RESEED, 0);

-- Bật lại kiểm tra khóa ngoại
EXEC sp_msforeachtable "ALTER TABLE ? WITH CHECK CHECK CONSTRAINT all";
GO

/* ==========================================================================
   BƯỚC 1: NHẬP DỮ LIỆU MỚI (ĐÃ FIX LỖI UNIQUE NULL)
   ========================================================================== */

-- 1. Thêm Roles
INSERT INTO Roles (role_name) VALUES
(N'Admin'), (N'Doctor'), (N'Receptionist');

-- 2. Thêm Users (QUAN TRỌNG: Đã thêm CCCD giả để không bị lỗi Unique)
INSERT INTO Users (username, password_hash, full_name, sdt, sex, dob, cccd, email) VALUES 
('admin', '123', N'Quản Trị Viên', '0901', N'Nam', '1990-01-01', '001090000001', 'admin@email.com'),
('bs.hung', '123', N'BS. Nguyễn Văn Hùng', '0902', N'Nam', '1980-05-10', '001080000002', 'hung@email.com'),
('bs.mai', '123', N'BS. Trần Thị Mai', '0903', N'Nữ', '1985-08-20', '001085000003', 'mai@email.com'),
('letan', '123', N'Lê Thị Lễ Tân', '0904', N'Nữ', '1995-12-01', '001095000004', 'letan@email.com');

-- 3. Gán quyền (User_Roles)
-- ID bây giờ chắc chắn là 1, 2, 3, 4 do đã Reset
INSERT INTO User_Roles (user_id, role_id) VALUES 
(1, 1), -- Admin
(2, 2), -- BS Hùng
(3, 2), -- BS Mai
(4, 3); -- Lễ tân

-- 4. Thêm Khoa (Departments)
INSERT INTO Departments (department_name, parent_department_id) VALUES 
(N'Khoa Khám Bệnh', NULL), -- ID 1
(N'Khoa Nội', 1),          -- ID 2
(N'Khoa Ngoại', 1);        -- ID 3

-- 5. Thêm Bác sĩ (Doctors)
INSERT INTO Doctors (user_id, department_id, specialty) VALUES 
(2, 2, N'Nội Tổng Quát'), -- BS Hùng (User 2)
(3, 3, N'Ngoại Chấn Thương'); -- BS Mai (User 3)

-- 6. Cập nhật Trưởng khoa
UPDATE Departments SET head_doctor_id = 1 WHERE department_id = 2; -- BS Hùng (Doctor ID 1) làm trưởng Khoa Nội

-- 7. Thêm Bệnh nhân (Patients)
-- (QUAN TRỌNG: Đã thêm CCCD giả)
INSERT INTO Patients (full_name, dob, sex, sdt, cccd, address) VALUES 
(N'Nguyễn Văn Bệnh', '1990-01-01', N'Nam', '0912345678', '03409000001', N'Hà Nội'),
(N'Trần Thị Ốm', '1992-02-02', N'Nữ', '0987654321', '03409200002', N'Hà Nam');

-- 8. Thêm Thuốc & Kho (Drugs & Inventory)
INSERT INTO Drugs (drug_name, unit) VALUES
(N'Paracetamol 500mg', N'Viên'), (N'Vitamin C', N'Tuýp');
INSERT INTO Drug_Inventory (drug_id, quantity_on_hand) VALUES
(1, 1000), (2, 500);

-- 9. Thêm Lịch hẹn (Appointments)
INSERT INTO Appointments (patient_id, doctor_id, appointment_datetime, status, notes) VALUES
(1, 1, GETDATE(), N'Completed', N'Đau đầu'); 

-- 10. Thêm Khám bệnh (Medical_Encounters)
INSERT INTO Medical_Encounters (appointment_id, patient_id, doctor_id, symptoms, diagnosis) VALUES
(1, 1, 1, N'Đau đầu, sốt nhẹ', N'Cảm cúm');

-- 11. Kê toa (Prescriptions)
INSERT INTO Prescriptions (encounter_id) VALUES (1);

-- 12. Chi tiết thuốc (Prescription_Details)
INSERT INTO Prescription_Details (prescription_id, drug_id, quantity, dosage) VALUES
(1, 1, 10, N'Sáng 1, Chiều 1'); 

PRINT N'=== ĐÃ SỬA LỖI VÀ NHẬP DỮ LIỆU THÀNH CÔNG! ===';



USE ClinicManagementDB;
GO

-- 1. Xem danh sách tất cả các bảng đã tạo
SELECT TABLE_NAME 
FROM INFORMATION_SCHEMA.TABLES 
WHERE TABLE_TYPE = 'BASE TABLE'
ORDER BY TABLE_NAME;

-- 2. Kiểm tra dữ liệu Module Người dùng
PRINT '--- USERS & ROLES ---';
SELECT * FROM Roles;
SELECT * FROM Users;
SELECT * FROM User_Roles;

-- 3. Kiểm tra dữ liệu Module Tổ chức & Bác sĩ
PRINT '--- KHOA & BÁC SĨ ---';
SELECT * FROM Departments;
SELECT * FROM Doctors; -- Chú ý: doctor_id và user_id

-- 4. Kiểm tra dữ liệu Bệnh nhân & Thuốc
PRINT '--- BỆNH NHÂN & KHO THUỐC ---';
SELECT * FROM Patients;
SELECT * FROM Drugs;
SELECT * FROM Drug_Inventory;

-- 5. Kiểm tra dữ liệu Nghiệp vụ (Đặt lịch - Khám - Kê toa)
PRINT '--- NGHIỆP VỤ ---';
SELECT * FROM Appointments;
SELECT * FROM Medical_Encounters;
SELECT * FROM Prescriptions;
SELECT * FROM Prescription_Details;


USE ClinicManagementDB;
GO

ALTER PROCEDURE sp_KeDonThuoc
    @encounter_id INT,
    @drug_id INT,
    @quantity INT,
    @dosage NVARCHAR(200)
AS
BEGIN
    SET NOCOUNT ON;
    BEGIN TRANSACTION;

    BEGIN TRY
        -- 1. KIỂM TRA TỒN KHO
        DECLARE @current_stock INT;
        SELECT @current_stock = quantity_on_hand 
        FROM Drug_Inventory 
        WHERE drug_id = @drug_id;

        IF @current_stock IS NULL
        BEGIN
            RAISERROR(N'Lỗi: Thuốc này không tồn tại!', 16, 1);
            ROLLBACK TRANSACTION;
            RETURN;
        END

        IF @current_stock < @quantity
        BEGIN
            DECLARE @msg NVARCHAR(200) = N'Lỗi: Kho không đủ thuốc. Tồn: ' + CAST(@current_stock AS NVARCHAR(10));
            RAISERROR(@msg, 16, 1);
            ROLLBACK TRANSACTION;
            RETURN;
        END

        -- 2. XỬ LÝ HEADER TOA THUỐC
        DECLARE @prescription_id INT;
        SELECT @prescription_id = prescription_id FROM Prescriptions WHERE encounter_id = @encounter_id;

        IF @prescription_id IS NULL
        BEGIN
            INSERT INTO Prescriptions (encounter_id, create_date) VALUES (@encounter_id, GETDATE());
            SET @prescription_id = SCOPE_IDENTITY();
        END

        -- 3. XỬ LÝ CHI TIẾT (Logic mới: Kiểm tra trùng)
        IF EXISTS (SELECT 1 FROM Prescription_Details WHERE prescription_id = @prescription_id AND drug_id = @drug_id)
        BEGIN
            -- A. Nếu thuốc đã có trong toa -> Cộng dồn số lượng
            UPDATE Prescription_Details
            SET quantity = quantity + @quantity, 
                dosage = @dosage -- Cập nhật luôn liều dùng mới nhất
            WHERE prescription_id = @prescription_id AND drug_id = @drug_id;
            
            PRINT N'Thông báo: Thuốc đã có trong toa -> Đã cộng dồn số lượng.';
        END
        ELSE
        BEGIN
            -- B. Nếu chưa có -> Thêm mới
            INSERT INTO Prescription_Details (prescription_id, drug_id, quantity, dosage)
            VALUES (@prescription_id, @drug_id, @quantity, @dosage);
            
            PRINT N'Thông báo: Đã thêm dòng thuốc mới vào toa.';
        END

        -- 4. TRỪ KHO (Luôn thực hiện)
        UPDATE Drug_Inventory
        SET quantity_on_hand = quantity_on_hand - @quantity
        WHERE drug_id = @drug_id;

        COMMIT TRANSACTION;
    END TRY
    BEGIN CATCH
        IF @@TRANCOUNT > 0 ROLLBACK TRANSACTION;
        DECLARE @ErrorMessage NVARCHAR(4000) = ERROR_MESSAGE();
        RAISERROR(@ErrorMessage, 16, 1);
    END CATCH
END;
GO

-- Kê thêm 20 viên Paracetamol (ID 1) vào Toa cũ
/*
EXEC sp_KeDonThuoc 
    @encounter_id = 1, 
    @drug_id = 1, 
    @quantity = 20, 
    @dosage = N'Uống khi đau đầu nhiều';

    -- Cố tình kê 2000 viên Paracetamol (Trong khi kho chỉ còn 980)
EXEC sp_KeDonThuoc 
    @encounter_id = 1, 
    @drug_id = 1, 
    @quantity = 2000, 
    @dosage = N'Uống trừ cơm';  */

USE ClinicManagementDB;
GO

CREATE OR ALTER PROCEDURE sp_DatLichKham
    @patient_id INT,
    @doctor_id INT,
    @booking_time DATETIME,
    @notes NVARCHAR(MAX)
AS
BEGIN
    SET NOCOUNT ON;
    
    -- Giả định thời gian khám trung bình là 30 phút
    DECLARE @duration_minutes INT = 30; 

    BEGIN TRANSACTION;
    BEGIN TRY
        -- ---------------------------------------------------------
        -- BƯỚC 1: KIỂM TRA BÁC SĨ CÓ LÀM VIỆC GIỜ ĐÓ KHÔNG?
        -- ---------------------------------------------------------
        
        -- A. Lấy thứ trong tuần (SQL Server mặc định CN là 1, T2 là 2...)
        DECLARE @day_of_week_num INT;
        SET DATEFIRST 7; -- Đặt Chủ Nhật là ngày đầu tuần
        SET @day_of_week_num = DATEPART(dw, @booking_time);

        -- B. Chuyển sang chuỗi Tiếng Việt để so sánh với DB (VD: 'Thứ 2')
        DECLARE @day_str NVARCHAR(10);
        SET @day_str = CASE @day_of_week_num
            WHEN 2 THEN N'Thứ 2'
            WHEN 3 THEN N'Thứ 3'
            WHEN 4 THEN N'Thứ 4'
            WHEN 5 THEN N'Thứ 5'
            WHEN 6 THEN N'Thứ 6'
            WHEN 7 THEN N'Thứ 7'
            WHEN 1 THEN N'CN'
        END;

        -- C. Lấy giờ từ biến datetime
        DECLARE @time_check TIME = CAST(@booking_time AS TIME);

        -- D. Truy vấn kiểm tra bảng Doctor_Schedules
        IF NOT EXISTS (
            SELECT 1 FROM Doctor_Schedules
            WHERE doctor_id = @doctor_id
              AND day_of_week = @day_str
              AND @time_check >= start_time 
              AND @time_check <= DATEADD(minute, -@duration_minutes, end_time) -- Phải xong trước giờ về
        )
        BEGIN
            RAISERROR(N'Lỗi: Bác sĩ không làm việc vào khung giờ/ngày này!', 16, 1);
            ROLLBACK TRANSACTION;
            RETURN;
        END

        -- ---------------------------------------------------------
        -- BƯỚC 2: KIỂM TRA CÓ TRÙNG LỊCH NGƯỜI KHÁC KHÔNG?
        -- ---------------------------------------------------------
        -- Logic: Tìm xem có cuộc hẹn nào của bác sĩ đó nằm trong khoảng +- 29 phút không
        IF EXISTS (
            SELECT 1 FROM Appointments
            WHERE doctor_id = @doctor_id
              AND status <> 'Cancelled' -- Không tính lịch đã hủy
              AND ABS(DATEDIFF(minute, appointment_datetime, @booking_time)) < @duration_minutes
        )
        BEGIN
            RAISERROR(N'Lỗi: Bác sĩ đã có lịch hẹn khác trong khung giờ này!', 16, 1);
            ROLLBACK TRANSACTION;
            RETURN;
        END

        -- ---------------------------------------------------------
        -- BƯỚC 3: THÊM LỊCH HẸN MỚI
        -- ---------------------------------------------------------
        INSERT INTO Appointments (patient_id, doctor_id, appointment_datetime, status, notes)
        VALUES (@patient_id, @doctor_id, @booking_time, N'Scheduled', @notes);

        COMMIT TRANSACTION;
        PRINT N'Thành công: Đã đặt lịch hẹn!';
        
    END TRY
    BEGIN CATCH
        IF @@TRANCOUNT > 0 ROLLBACK TRANSACTION;
        DECLARE @ErrorMessage NVARCHAR(4000) = ERROR_MESSAGE();
        RAISERROR(@ErrorMessage, 16, 1);
    END CATCH
END;
GO


DECLARE @NgayDat DATETIME = '2025-12-15 09:00:00'; -- Chỉnh ngày này thành Thứ 2

EXEC sp_DatLichKham 
    @patient_id = 2, 
    @doctor_id = 1, 
    @booking_time = @NgayDat, 
    @notes = N'Đặt lịch khám test';


USE ClinicManagementDB;
GO

CREATE OR ALTER PROCEDURE sp_TraCuuLichHen
    @input_info VARCHAR(20) -- Có thể nhập SĐT hoặc CCCD
AS
BEGIN
    SET NOCOUNT ON;

    -- Lấy danh sách lịch hẹn KHỚP thông tin và LÀ NGÀY HÔM NAY
    SELECT 
        a.appointment_id AS [Mã Lịch],
        p.full_name AS [Tên Bệnh Nhân],
        p.dob AS [Năm Sinh],
        p.sdt AS [SĐT],
        u.full_name AS [Bác Sĩ Khám],
        d.department_name AS [Chuyên Khoa],
        FORMAT(a.appointment_datetime, 'HH:mm') AS [Giờ Hẹn],
        a.status AS [Trạng Thái],
        a.notes AS [Ghi Chú]
    FROM Appointments a
    JOIN Patients p ON a.patient_id = p.patient_id
    JOIN Doctors doc ON a.doctor_id = doc.doctor_id
    JOIN Users u ON doc.user_id = u.user_id -- Để lấy tên bác sĩ
    JOIN Departments d ON doc.department_id = d.department_id -- Để lấy tên khoa
    WHERE 
        -- 1. Tìm theo SĐT hoặc CCCD
        (p.sdt = @input_info OR p.cccd = @input_info)
        -- 2. Chỉ hiện lịch CỦA HÔM NAY (Vì lễ tân chỉ quan tâm khách đến hôm nay)
        AND CAST(a.appointment_datetime AS DATE) = CAST(GETDATE() AS DATE);
END;
GO

select * from Appointments;
select * from Patients;

-- Kiểm tra xem SĐT 0912345678 hôm nay có lịch không
EXEC sp_TraCuuLichHen '0912345678';



CREATE VIEW v_LichSuKhamBenh_ChiTiet AS
SELECT 
    p.patient_id AS [Mã BN],
    p.full_name AS [Tên Bệnh Nhân],
    me.encounter_datetime AS [Ngày Khám],
    u.full_name AS [Bác Sĩ Khám],
    d.department_name AS [Khoa],
    me.symptoms AS [Triệu Chứng],
    me.diagnosis AS [Chẩn Đoán],
    me.treatment_notes AS [Hướng Điều Trị]
FROM Medical_Encounters me
JOIN Patients p ON me.patient_id = p.patient_id
JOIN Doctors doc ON me.doctor_id = doc.doctor_id
JOIN Users u ON doc.user_id = u.user_id
JOIN Departments d ON doc.department_id = d.department_id;
GO

SELECT * FROM v_LichSuKhamBenh_ChiTiet WHERE [Mã BN] = 1;

USE ClinicManagementDB;
GO

CREATE PROCEDURE sp_BaoCaoSuDungThuoc
    @Month INT, -- Tháng cần xem
    @Year INT   -- Năm cần xem
AS
BEGIN
    SELECT 
        d.drug_id AS [Mã Thuốc],
        d.drug_name AS [Tên Thuốc],
        d.unit AS [Đơn Vị],
        SUM(pd.quantity) AS [Tổng Số Lượng Kê],
        COUNT(pd.prescription_id) AS [Số Lần Kê] -- Kê bao nhiêu đơn có thuốc này
    FROM Prescription_Details pd
    JOIN Drugs d ON pd.drug_id = d.drug_id
    JOIN Prescriptions p ON pd.prescription_id = p.prescription_id
    WHERE MONTH(p.create_date) = @Month 
      AND YEAR(p.create_date) = @Year
    GROUP BY d.drug_id, d.drug_name, d.unit
    ORDER BY [Tổng Số Lượng Kê] DESC; -- Thuốc nào dùng nhiều nhất lên đầu
END;
GO

-- Ví dụ xem tháng 11/2023 (hoặc thời điểm bạn vừa nhập liệu)
EXEC sp_BaoCaoSuDungThuoc @Month = 11, @Year = 2023;

USE ClinicManagementDB;
GO

CREATE TRIGGER trg_ChanXoaBacSi
ON Doctors
INSTEAD OF DELETE -- Thay vì xóa ngay, thì chạy cái này trước
AS
BEGIN
    DECLARE @doctor_id INT;
    SELECT @doctor_id = doctor_id FROM deleted;

    -- Kiểm tra xem bác sĩ này có lịch hẹn hoặc hồ sơ khám nào không
    IF EXISTS (SELECT 1 FROM Appointments WHERE doctor_id = @doctor_id)
       OR EXISTS (SELECT 1 FROM Medical_Encounters WHERE doctor_id = @doctor_id)
    BEGIN
        RAISERROR(N'Không thể xóa bác sĩ này vì đã có dữ liệu khám chữa bệnh!', 16, 1);
        ROLLBACK TRANSACTION; -- Hủy lệnh xóa
    END
    ELSE
    BEGIN
        -- Nếu sạch sẽ chưa làm gì thì cho xóa
        DELETE FROM Doctors WHERE doctor_id = @doctor_id;
    END
END;
GO

--DELETE FROM Doctors WHERE doctor_id = 1;

-- Tạo backup đầy đủ (Full Backup)
BACKUP DATABASE ClinicManagementDB
TO DISK = 'D:\ClinicManagementDB_Full.bak' -- Bạn sửa lại đường dẫn ổ đĩa của bạn
WITH FORMAT,
     MEDIANAME = 'SQLServerBackups',
     NAME = 'Full Backup of ClinicManagementDB';
GO

CREATE OR ALTER PROCEDURE sp_GetDashboardStats --tối ưu hóa Dashboard
AS
BEGIN
    SET NOCOUNT ON;
    SELECT 
        (SELECT COUNT(*) FROM Appointments WHERE CAST(appointment_datetime AS DATE) = CAST(GETDATE() AS DATE)) AS today,
        (SELECT COUNT(*) FROM Patients) AS patients,
        (SELECT COUNT(*) FROM Doctors) AS doctors,
        (SELECT COUNT(*) FROM Appointments WHERE status = 'Scheduled') AS pending;
END;
GO

CREATE OR ALTER PROCEDURE sp_GetAppointmentsList --tối ưu hóa lọc lịch hẹn 
    @ViewAsDoctorId INT = NULL, -- Nếu là Admin/Lễ tân thì truyền NULL, nếu là Bác sĩ thì truyền ID
    @Keyword NVARCHAR(100) = NULL,
    @FilterDate DATE = NULL
AS
BEGIN
    SET NOCOUNT ON;

    SELECT a.appointment_id, 
           p.full_name AS TenBenhNhan, 
           p.sdt, 
           u.full_name AS TenBacSi, 
           a.appointment_datetime, 
           a.status 
    FROM Appointments a
    JOIN Patients p ON a.patient_id = p.patient_id
    JOIN Doctors d ON a.doctor_id = d.doctor_id
    JOIN Users u ON d.user_id = u.user_id
    WHERE 
        -- 1. Logic phân quyền: Nếu @ViewAsDoctorId có giá trị thì chỉ hiện lịch của bác sĩ đó
        (@ViewAsDoctorId IS NULL OR a.doctor_id = @ViewAsDoctorId)
        
        -- 2. Logic tìm kiếm từ khóa (Tên hoặc SĐT)
        AND (@Keyword IS NULL OR p.full_name LIKE N'%' + @Keyword + '%' OR p.sdt LIKE '%' + @Keyword + '%')
        
        -- 3. Logic lọc theo ngày
        AND (@FilterDate IS NULL OR CAST(a.appointment_datetime AS DATE) = @FilterDate)
    
    ORDER BY a.appointment_datetime DESC;
END;
GO

-- View danh sách bác sĩ
CREATE VIEW v_DoctorList AS
SELECT d.doctor_id, u.full_name, d.specialty 
FROM Doctors d JOIN Users u ON d.user_id = u.user_id;
GO

-- 1. SP Lấy danh sách bệnh nhân đang chờ khám theo Bác sĩ
CREATE OR ALTER PROCEDURE sp_GetWaitingPatients
    @DoctorId INT
AS
BEGIN
    SET NOCOUNT ON;
    SELECT a.appointment_id, 
           a.appointment_datetime, 
           p.patient_id, 
           p.full_name, 
           p.sex, 
           YEAR(GETDATE()) - YEAR(p.dob) as age, 
           a.notes
    FROM Appointments a
    JOIN Patients p ON a.patient_id = p.patient_id
    WHERE a.doctor_id = @DoctorId 
      AND a.status = 'Scheduled' -- Chỉ lấy lịch chưa khám
    ORDER BY a.appointment_datetime ASC;
END;
GO

-- 2. SP Lưu kết quả khám (Xử lý Transaction an toàn)
CREATE OR ALTER PROCEDURE sp_SaveExamResult
    @AppointmentId INT,
    @PatientId INT,
    @DoctorId INT,
    @Symptoms NVARCHAR(MAX),
    @Diagnosis NVARCHAR(MAX)
AS
BEGIN
    SET NOCOUNT ON;
    BEGIN TRANSACTION;
    BEGIN TRY
        -- A. Tạo lần khám bệnh
        INSERT INTO Medical_Encounters (appointment_id, patient_id, doctor_id, encounter_datetime, symptoms, diagnosis) 
        VALUES (@AppointmentId, @PatientId, @DoctorId, GETDATE(), @Symptoms, @Diagnosis);
        
        -- Lấy ID vừa tạo để trả về cho PHP (dùng để chuyển sang kê đơn)
        DECLARE @NewEncounterId INT = SCOPE_IDENTITY();

        -- B. Cập nhật trạng thái lịch hẹn thành 'Completed'
        UPDATE Appointments 
        SET status = 'Completed' 
        WHERE appointment_id = @AppointmentId;

        COMMIT TRANSACTION;
        
        -- Trả về ID ca khám
        SELECT @NewEncounterId AS encounter_id;
    END TRY
    BEGIN CATCH
        ROLLBACK TRANSACTION;
        -- Ném lỗi ra cho PHP bắt
        DECLARE @ErrorMessage NVARCHAR(4000) = ERROR_MESSAGE();
        RAISERROR(@ErrorMessage, 16, 1);
    END CATCH
END;
GO

-- 1. View xem danh sách khoa chi tiết (Kèm tên Khoa cha và Trưởng khoa)
CREATE OR ALTER VIEW v_DepartmentList AS
SELECT 
    d.department_id,
    d.department_name,
    d.phone_number,
    parent.department_name AS parent_name,
    parent.department_id AS parent_id,
    u.full_name AS head_doctor_name,
    d.head_doctor_id
FROM Departments d
LEFT JOIN Departments parent ON d.parent_department_id = parent.department_id
LEFT JOIN Doctors doc ON d.head_doctor_id = doc.doctor_id
LEFT JOIN Users u ON doc.user_id = u.user_id;
GO

-- 2. SP Thêm Khoa Mới
CREATE OR ALTER PROCEDURE sp_AddDepartment
    @Name NVARCHAR(100),
    @ParentId INT = NULL,
    @Phone VARCHAR(20) = NULL
AS
BEGIN
    -- Kiểm tra trùng tên
    IF EXISTS (SELECT 1 FROM Departments WHERE department_name = @Name)
    BEGIN
        RAISERROR(N'Tên khoa này đã tồn tại!', 16, 1);
        RETURN;
    END

    INSERT INTO Departments (department_name, parent_department_id, phone_number)
    VALUES (@Name, @ParentId, @Phone);
END;
GO

-- 3. SP Cập Nhật Khoa (Sửa tên, đổi cha, bổ nhiệm trưởng khoa)
CREATE OR ALTER PROCEDURE sp_UpdateDepartment
    @DeptId INT,
    @Name NVARCHAR(100),
    @ParentId INT = NULL,
    @HeadDoctorId INT = NULL,
    @Phone VARCHAR(20) = NULL
AS
BEGIN
    -- Không cho phép Khoa cha là chính nó (tránh vòng lặp vô tận)
    IF @DeptId = @ParentId
    BEGIN
        RAISERROR(N'Khoa cha không thể là chính nó!', 16, 1);
        RETURN;
    END

    UPDATE Departments
    SET department_name = @Name,
        parent_department_id = @ParentId,
        head_doctor_id = @HeadDoctorId,
        phone_number = @Phone
    WHERE department_id = @DeptId;
END;
GO

-- 4. SP Xóa Khoa (An toàn)
CREATE OR ALTER PROCEDURE sp_DeleteDepartment
    @DeptId INT
AS
BEGIN
    -- Kiểm tra: Có bác sĩ nào đang thuộc khoa này không?
    IF EXISTS (SELECT 1 FROM Doctors WHERE department_id = @DeptId)
    BEGIN
        RAISERROR(N'Không thể xóa: Đang có bác sĩ thuộc khoa này!', 16, 1);
        RETURN;
    END

    -- Kiểm tra: Có khoa con nào không?
    IF EXISTS (SELECT 1 FROM Departments WHERE parent_department_id = @DeptId)
    BEGIN
        RAISERROR(N'Không thể xóa: Khoa này đang chứa các khoa con khác!', 16, 1);
        RETURN;
    END

    DELETE FROM Departments WHERE department_id = @DeptId;
END;
GO

-- Dùng CREATE OR ALTER để chấp nhận cả 2 trường hợp (Chưa có hoặc Đã có)
CREATE OR ALTER PROCEDURE sp_GetWaitingPatients
    @DoctorId INT
AS
BEGIN
    SET NOCOUNT ON;
    
    SELECT a.appointment_id, 
           a.appointment_datetime, 
           p.patient_id, 
           p.full_name, 
           p.sex, 
           YEAR(GETDATE()) - YEAR(p.dob) as age, 
           a.notes,
           a.status
    FROM Appointments a
    JOIN Patients p ON a.patient_id = p.patient_id
    WHERE a.doctor_id = @DoctorId 
      -- Lấy cả trạng thái 'Scheduled' (Mới đặt) và 'Waiting' (Đã check-in)
      AND (a.status = 'Scheduled' OR a.status = 'Waiting')
    ORDER BY 
        -- Ưu tiên người đã đến (Waiting) lên trước
        CASE WHEN a.status = 'Waiting' THEN 1 ELSE 2 END,
        a.appointment_datetime ASC;
END;
GO


CREATE OR ALTER PROCEDURE sp_SaveExamResult
    @AppointmentId INT,
    @PatientId INT,
    @DoctorId INT,
    @Symptoms NVARCHAR(MAX),
    @Diagnosis NVARCHAR(MAX)
AS
BEGIN
    -- QUAN TRỌNG: Ngăn SQL trả về thông báo "1 row affected", giúp PHP không bị lỗi
    SET NOCOUNT ON; 

    BEGIN TRANSACTION;
    BEGIN TRY
        -- 1. Thêm dữ liệu vào bảng Khám Bệnh
        INSERT INTO Medical_Encounters (appointment_id, patient_id, doctor_id, encounter_datetime, symptoms, diagnosis) 
        VALUES (@AppointmentId, @PatientId, @DoctorId, GETDATE(), @Symptoms, @Diagnosis);
        
        -- Lấy ID vừa tạo để trả về cho PHP
        DECLARE @NewEncounterId INT = SCOPE_IDENTITY();

        -- 2. CẬP NHẬT TRẠNG THÁI LỊCH HẸN -> 'Completed' (QUAN TRỌNG)
        UPDATE Appointments 
        SET status = 'Completed' 
        WHERE appointment_id = @AppointmentId;

        COMMIT TRANSACTION;
        
        -- Trả về ID ca khám để PHP chuyển hướng
        SELECT @NewEncounterId AS encounter_id;
    END TRY
    BEGIN CATCH
        ROLLBACK TRANSACTION;
        
        -- Ném lỗi ra để PHP bắt được
        DECLARE @ErrorMessage NVARCHAR(4000) = ERROR_MESSAGE();
        RAISERROR(@ErrorMessage, 16, 1);
    END CATCH
END;
GO


-- 1. Cập nhật thông tin bệnh nhân
CREATE OR ALTER PROCEDURE sp_UpdatePatient
    @PatientId INT,
    @FullName NVARCHAR(100),
    @Dob DATE,
    @Sex NVARCHAR(10),
    @Sdt VARCHAR(15),
    @Cccd VARCHAR(20),
    @Address NVARCHAR(255)
AS
BEGIN
    UPDATE Patients
    SET full_name = @FullName,
        dob = @Dob,
        sex = @Sex,
        sdt = @Sdt,
        cccd = @Cccd,
        address = @Address
    WHERE patient_id = @PatientId;
END;
GO

-- 2. Xóa bệnh nhân (Chỉ xóa khi chưa khám lần nào)
CREATE OR ALTER PROCEDURE sp_DeletePatient
    @PatientId INT
AS
BEGIN
    -- Kiểm tra: Nếu đã từng khám bệnh (có hồ sơ y tế) thì KHÔNG ĐƯỢC XÓA
    IF EXISTS (SELECT 1 FROM Medical_Encounters WHERE patient_id = @PatientId)
    BEGIN
        RAISERROR(N'Không thể xóa: Bệnh nhân này đã có hồ sơ bệnh án!', 16, 1);
        RETURN;
    END

    -- Nếu chỉ mới đặt lịch (chưa khám), xóa lịch hẹn trước rồi xóa bệnh nhân
    DELETE FROM Appointments WHERE patient_id = @PatientId;
    DELETE FROM Patients WHERE patient_id = @PatientId;
END;
GO


CREATE OR ALTER PROCEDURE sp_RescheduleAppointment
    @AppointmentId INT,
    @NewDateTime DATETIME
AS
BEGIN
    UPDATE Appointments
    SET appointment_datetime = @NewDateTime,
        status = 'Scheduled' -- Reset lại trạng thái nếu lỡ đang hủy
    WHERE appointment_id = @AppointmentId;
END;
GO


-- 1. THÊM BÁC SĨ MỚI (Tạo User -> Gán quyền -> Tạo Doctor)
CREATE OR ALTER PROCEDURE sp_AddDoctor
    @Username VARCHAR(50),
    @Password VARCHAR(255),
    @FullName NVARCHAR(100),
    @Phone VARCHAR(15),
    @Email VARCHAR(100),
    @Specialty NVARCHAR(100),
    @DepartmentId INT
AS
BEGIN
    SET NOCOUNT ON;
    
    -- Kiểm tra trùng username
    IF EXISTS (SELECT 1 FROM Users WHERE username = @Username)
    BEGIN
        RAISERROR(N'Tên đăng nhập đã tồn tại!', 16, 1);
        RETURN;
    END

    BEGIN TRANSACTION;
    BEGIN TRY
        -- A. Tạo User
        INSERT INTO Users (username, password_hash, full_name, sdt, email)
        VALUES (@Username, @Password, @FullName, @Phone, @Email);
        
        DECLARE @NewUserId INT = SCOPE_IDENTITY();

        -- B. Gán quyền Doctor (ID quyền thường là 2, nhưng ta lấy dynamic cho chắc)
        DECLARE @RoleId INT = (SELECT role_id FROM Roles WHERE role_name = 'Doctor');
        INSERT INTO User_Roles (user_id, role_id) VALUES (@NewUserId, @RoleId);

        -- C. Tạo thông tin Doctor
        INSERT INTO Doctors (user_id, specialty, department_id)
        VALUES (@NewUserId, @Specialty, @DepartmentId);

        COMMIT TRANSACTION;
    END TRY
    BEGIN CATCH
        ROLLBACK TRANSACTION;
        DECLARE @ErrorMsg NVARCHAR(2000) = ERROR_MESSAGE();
        RAISERROR(@ErrorMsg, 16, 1);
    END CATCH
END;
GO

-- 2. SỬA THÔNG TIN BÁC SĨ
CREATE OR ALTER PROCEDURE sp_UpdateDoctor
    @DoctorId INT,
    @FullName NVARCHAR(100),
    @Phone VARCHAR(15),
    @Email VARCHAR(100),
    @Specialty NVARCHAR(100),
    @DepartmentId INT
AS
BEGIN
    SET NOCOUNT ON;
    BEGIN TRANSACTION;
    BEGIN TRY
        -- Lấy UserID từ DoctorID
        DECLARE @UserId INT = (SELECT user_id FROM Doctors WHERE doctor_id = @DoctorId);

        -- A. Cập nhật bảng Users (Thông tin cá nhân)
        UPDATE Users 
        SET full_name = @FullName, sdt = @Phone, email = @Email
        WHERE user_id = @UserId;

        -- B. Cập nhật bảng Doctors (Chuyên môn)
        UPDATE Doctors
        SET specialty = @Specialty, department_id = @DepartmentId
        WHERE doctor_id = @DoctorId;

        COMMIT TRANSACTION;
    END TRY
    BEGIN CATCH
        ROLLBACK TRANSACTION;
        RAISERROR(N'Lỗi khi cập nhật bác sĩ', 16, 1);
    END CATCH
END;
GO

-- 3. XÓA BÁC SĨ
CREATE OR ALTER PROCEDURE sp_DeleteDoctor
    @DoctorId INT
AS
BEGIN
    SET NOCOUNT ON;
    
    -- Kiểm tra: Nếu bác sĩ đã có lịch khám thì KHÔNG ĐƯỢC XÓA
    IF EXISTS (SELECT 1 FROM Appointments WHERE doctor_id = @DoctorId)
    BEGIN
        RAISERROR(N'Không thể xóa: Bác sĩ này đang có lịch hẹn/hồ sơ khám!', 16, 1);
        RETURN;
    END

    BEGIN TRANSACTION;
    BEGIN TRY
        DECLARE @UserId INT = (SELECT user_id FROM Doctors WHERE doctor_id = @DoctorId);

        -- Xóa theo thứ tự: Doctor -> UserRoles -> User
        DELETE FROM Doctors WHERE doctor_id = @DoctorId;
        DELETE FROM User_Roles WHERE user_id = @UserId;
        DELETE FROM Users WHERE user_id = @UserId;

        COMMIT TRANSACTION;
    END TRY
    BEGIN CATCH
        ROLLBACK TRANSACTION;
        RAISERROR(N'Lỗi khi xóa bác sĩ', 16, 1);
    END CATCH
END;
GO


-- 1. Tạo View xem lịch (Bắt buộc phải có để hiện danh sách)
CREATE OR ALTER VIEW v_DoctorSchedules AS
SELECT 
    s.schedule_id,
    s.doctor_id,
    u.full_name AS doctor_name,
    d.specialty,
    s.day_of_week, 
    s.start_time,
    s.end_time
FROM Doctor_Schedules s
JOIN Doctors d ON s.doctor_id = d.doctor_id
JOIN Users u ON d.user_id = u.user_id;
GO

-- 2. Tạo thủ tục Xóa lịch (Bắt buộc phải có)
CREATE OR ALTER PROCEDURE sp_DeleteSchedule
    @ScheduleId INT
AS
BEGIN
    DELETE FROM Doctor_Schedules WHERE schedule_id = @ScheduleId;
END;
GO

-- 3. Tạo thủ tục Thêm lịch (PHIÊN BẢN NÂNG CẤP: Check trùng theo Khoa)
-- Đây là phiên bản xịn nhất, thay thế cho bản cũ bạn vừa hỏi
CREATE OR ALTER PROCEDURE sp_AddSchedule
    @DoctorId INT,
    @DayOfWeek VARCHAR(20),
    @StartTime TIME,
    @EndTime TIME
AS
BEGIN
    SET NOCOUNT ON;

    -- A. Kiểm tra giờ hợp lệ
    IF @StartTime >= @EndTime
    BEGIN
        RAISERROR(N'Giờ bắt đầu phải nhỏ hơn giờ kết thúc!', 16, 1);
        RETURN;
    END

    -- B. Lấy Khoa của bác sĩ
    DECLARE @CurrentDeptId INT;
    SELECT @CurrentDeptId = department_id FROM Doctors WHERE doctor_id = @DoctorId;

    -- C. Kiểm tra trùng lịch với đồng nghiệp CÙNG KHOA
    IF EXISTS (
        SELECT 1 
        FROM Doctor_Schedules s
        JOIN Doctors d ON s.doctor_id = d.doctor_id
        WHERE d.department_id = @CurrentDeptId -- Chỉ check trùng trong nội bộ khoa
        AND s.day_of_week = @DayOfWeek
        AND (
            (@StartTime >= s.start_time AND @StartTime < s.end_time) OR
            (@EndTime > s.start_time AND @EndTime <= s.end_time) OR
            (@StartTime <= s.start_time AND @EndTime >= s.end_time)
        )
    )
    BEGIN
        -- Tìm tên người đang giữ lịch đó để báo lỗi
        DECLARE @ConflictDoctor NVARCHAR(100);
        SELECT TOP 1 @ConflictDoctor = u.full_name
        FROM Doctor_Schedules s
        JOIN Doctors d ON s.doctor_id = d.doctor_id
        JOIN Users u ON d.user_id = u.user_id
        WHERE d.department_id = @CurrentDeptId
        AND s.day_of_week = @DayOfWeek
        AND (
            (@StartTime >= s.start_time AND @StartTime < s.end_time) OR
            (@EndTime > s.start_time AND @EndTime <= s.end_time) OR
            (@StartTime <= s.start_time AND @EndTime >= s.end_time)
        );

        DECLARE @ErrorMsg NVARCHAR(2000) = N'Xung đột! Giờ này tại khoa đã có BS. ' + @ConflictDoctor + N' trực.';
        RAISERROR(@ErrorMsg, 16, 1);
        RETURN;
    END

    -- D. Nếu ổn thì thêm
    INSERT INTO Doctor_Schedules (doctor_id, day_of_week, start_time, end_time)
    VALUES (@DoctorId, @DayOfWeek, @StartTime, @EndTime);
END;
GO


CREATE OR ALTER PROCEDURE sp_AddSchedule
    @DoctorId INT,
    @DayOfWeek NVARCHAR(50), -- <--- QUAN TRỌNG: Phải có chữ N ở đây
    @StartTime TIME,
    @EndTime TIME
AS
BEGIN
    INSERT INTO Doctor_Schedules (doctor_id, day_of_week, start_time, end_time)
    VALUES (@DoctorId, @DayOfWeek, @StartTime, @EndTime);
END


CREATE OR ALTER PROCEDURE sp_XemLichSuKeDon
    @Keyword NVARCHAR(100) = NULL -- Tìm theo tên bệnh nhân hoặc tên bác sĩ
AS
BEGIN
    SET NOCOUNT ON;

    SELECT 
        me.encounter_id,
        me.encounter_datetime AS [ThoiGianKham],
        p.full_name AS [TenBenhNhan],
        p.sdt AS [SDT_BenhNhan],
        u.full_name AS [TenBacSi],
        me.diagnosis AS [ChanDoan],
        dr.drug_name AS [TenThuoc],
        dr.unit AS [DonVi],
        pd.quantity AS [SoLuong],
        pd.dosage AS [CachDung]
    FROM Prescription_Details pd
    JOIN Prescriptions pre ON pd.prescription_id = pre.prescription_id
    JOIN Medical_Encounters me ON pre.encounter_id = me.encounter_id
    JOIN Patients p ON me.patient_id = p.patient_id
    JOIN Doctors d ON me.doctor_id = d.doctor_id
    JOIN Users u ON d.user_id = u.user_id
    JOIN Drugs dr ON pd.drug_id = dr.drug_id
    WHERE 
        (@Keyword IS NULL OR p.full_name LIKE N'%' + @Keyword + '%' OR u.full_name LIKE N'%' + @Keyword + '%')
    ORDER BY me.encounter_datetime DESC;
END;
GO

UPDATE Users
SET 
    cccd = '038203029715',    
    sex = N'Nam',               
    dob = '2000-12-14'          
WHERE username = 'bs.trong'; 

UPDATE Users
Set
    full_name = N'Trần Thị Mai'
Where username = 'bs.mai';

UPDATE Users
Set
    full_name = N'Nguyễn Văn Hùng'
Where username = 'bs.hung';

/* --- BẢNG BỆNH NHÂN --- */
-- Lưu ý: CCCD của bệnh nhân nên để NULL 
ALTER TABLE Patients ALTER COLUMN dob DATE NOT NULL;
ALTER TABLE Patients ALTER COLUMN sex NVARCHAR(10) NOT NULL;

/* --- BẢNG THUỐC & KHO --- */
ALTER TABLE Drugs ALTER COLUMN unit NVARCHAR(20) NOT NULL;
ALTER TABLE Drug_Inventory ALTER COLUMN quantity_on_hand INT NOT NULL;

/* --- BẢNG KHÁM & KÊ ĐƠN --- */
ALTER TABLE Medical_Encounters ALTER COLUMN diagnosis NVARCHAR(MAX) NOT NULL;
ALTER TABLE Prescription_Details ALTER COLUMN dosage NVARCHAR(255) NOT NULL;

-- 1. Xóa ràng buộc UNIQUE đang gây lỗi (Dùng đúng tên trong thông báo lỗi của bạn)
ALTER TABLE Users DROP CONSTRAINT UQ__Users__37D42BFA83286859;
GO
-- 2. Bây giờ cột đã tự do, hãy chuyển nó sang NOT NULL
ALTER TABLE Users ALTER COLUMN cccd VARCHAR(20) NOT NULL;
GO
-- 3. Tạo lại ràng buộc UNIQUE (Đặt tên mới cho đẹp và dễ quản lý sau này)
ALTER TABLE Users ADD CONSTRAINT UQ_Users_CCCD UNIQUE(cccd);
GO

ALTER TABLE Users ALTER COLUMN sex NVARCHAR(10) NOT NULL;
GO
-- 3. Tạo lại ràng buộc CHECK
ALTER TABLE Users ADD CONSTRAINT CK_Users_Sex CHECK (sex IN (N'Nam', N'Nữ', N'Khác'));
GO

ALTER TABLE Users ALTER COLUMN dob DATE NOT NULL;
GO

ALTER TABLE Medical_Encounters 
DROP COLUMN treatment_notes;
    