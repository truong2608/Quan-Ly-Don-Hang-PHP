-- Import bằng phpMyAdmin, sau đó chạy: php database/seed.php
-- InnoDB bảo đảm cập nhật đơn hàng và tồn kho cùng thành công hoặc cùng rollback.
CREATE DATABASE IF NOT EXISTS quan_ly_don_hang CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE quan_ly_don_hang;
CREATE TABLE IF NOT EXISTS nguoi_dung (
 id INT AUTO_INCREMENT PRIMARY KEY,
 ten_dang_nhap VARCHAR(50) NOT NULL UNIQUE,
 mat_khau VARCHAR(255) NOT NULL,
 ho_ten VARCHAR(100) NOT NULL,
 email VARCHAR(150) NOT NULL,
 vai_tro ENUM('admin','staff') NOT NULL DEFAULT 'staff',
 reset_token_hash CHAR(64) NULL,
 reset_expires_at DATETIME NULL,
 auth_version INT UNSIGNED NOT NULL DEFAULT 1,
 UNIQUE KEY uq_nguoi_dung_email (email),
 INDEX idx_reset_token_hash (reset_token_hash)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS khach_hang (
 id INT AUTO_INCREMENT PRIMARY KEY,
 ho_ten VARCHAR(100) NOT NULL,
 sdt VARCHAR(20) NOT NULL,
 email VARCHAR(150) NOT NULL DEFAULT '',
 dia_chi VARCHAR(500) NOT NULL,
 ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 ngay_cap_nhat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS san_pham (
 id INT AUTO_INCREMENT PRIMARY KEY,
 ten_sp VARCHAR(200) NOT NULL,
 gia DECIMAL(15,0) NOT NULL,
 so_luong_ton_kho INT NOT NULL DEFAULT 0,
 mo_ta TEXT,
 anh_sp VARCHAR(500) NOT NULL DEFAULT '',
 CHECK (gia > 0), CHECK (so_luong_ton_kho >= 0)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS don_hang (
 id INT AUTO_INCREMENT PRIMARY KEY,
 nguoi_dung_id INT NOT NULL,
 khach_hang_id INT NOT NULL,
 ngay_dat_hang DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 tong_tien_don_hang DECIMAL(15,0) NOT NULL,
 trang_thai ENUM('pending','confirmed','shipping','completed','cancelled') NOT NULL DEFAULT 'pending',
 dia_chi_giao_hang VARCHAR(500) NOT NULL,
 ghi_chu VARCHAR(1000) NOT NULL DEFAULT '',
 lich_su JSON NOT NULL,
 FOREIGN KEY (nguoi_dung_id) REFERENCES nguoi_dung(id),
 FOREIGN KEY (khach_hang_id) REFERENCES khach_hang(id),
 INDEX idx_trang_thai_ngay (trang_thai, ngay_dat_hang)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS chi_tiet_don_hang (
 id INT AUTO_INCREMENT PRIMARY KEY,
 don_hang_id INT NOT NULL,
 sp_id INT NOT NULL,
 ten_sp_luc_dat VARCHAR(200) NOT NULL,
 so_luong INT NOT NULL,
 don_gia DECIMAL(15,0) NOT NULL,
 tong_tien DECIMAL(15,0) NOT NULL,
 FOREIGN KEY (don_hang_id) REFERENCES don_hang(id) ON DELETE CASCADE,
 FOREIGN KEY (sp_id) REFERENCES san_pham(id),
 UNIQUE KEY uq_don_sp (don_hang_id, sp_id),
 CHECK (so_luong > 0)
) ENGINE=InnoDB;
