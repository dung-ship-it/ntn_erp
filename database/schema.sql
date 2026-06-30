-- ntn_erp Database Schema
-- MySQL 5.7+
-- Encoding: UTF-8

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- Database
CREATE DATABASE IF NOT EXISTS ntn_erp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ntn_erp;

-- ============================================================
-- Bảng người dùng hệ thống
-- ============================================================
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `role` ENUM('admin','manager','staff') NOT NULL DEFAULT 'staff',
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tài khoản admin mặc định (mật khẩu: admin123)
-- Mật khẩu mặc định: password  (thay đổi ngay sau khi cài đặt)
INSERT INTO `users` (`username`, `password`, `full_name`, `role`) VALUES
('admin', '$2y$10$vxiA0ob5cRnOyK9v0k.uVOKIE7ivceFZgr.FJkm3i4Ggtv77tPmNu', 'Quản trị viên', 'admin');

-- ============================================================
-- Nhà cung cấp
-- ============================================================
CREATE TABLE IF NOT EXISTS `nha_cung_cap` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ma_ncc` VARCHAR(20) NOT NULL UNIQUE,
  `ten_ncc` VARCHAR(200) NOT NULL,
  `dia_chi` VARCHAR(300) DEFAULT NULL,
  `dien_thoai` VARCHAR(20) DEFAULT NULL,
  `email` VARCHAR(100) DEFAULT NULL,
  `nguoi_lien_he` VARCHAR(100) DEFAULT NULL,
  `ghi_chu` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Khách hàng
-- ============================================================
CREATE TABLE IF NOT EXISTS `khach_hang` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ma_kh` VARCHAR(20) NOT NULL UNIQUE,
  `ten_kh` VARCHAR(200) NOT NULL,
  `dia_chi` VARCHAR(300) DEFAULT NULL,
  `dien_thoai` VARCHAR(20) DEFAULT NULL,
  `email` VARCHAR(100) DEFAULT NULL,
  `nguoi_lien_he` VARCHAR(100) DEFAULT NULL,
  `ghi_chu` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Nguyên vật liệu (danh mục)
-- ============================================================
CREATE TABLE IF NOT EXISTS `nguyen_vat_lieu` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ma_nvl` VARCHAR(20) NOT NULL UNIQUE,
  `ten_nvl` VARCHAR(200) NOT NULL,
  `don_vi` VARCHAR(30) NOT NULL DEFAULT 'kg',
  `mo_ta` TEXT DEFAULT NULL,
  `ton_kho` DECIMAL(15,3) NOT NULL DEFAULT 0,
  `don_gia` DECIMAL(15,0) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Phiếu nhập NVL
-- ============================================================
CREATE TABLE IF NOT EXISTS `phieu_nhap_nvl` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `so_phieu` VARCHAR(30) NOT NULL UNIQUE,
  `ngay_nhap` DATE NOT NULL,
  `nha_cung_cap_id` INT UNSIGNED DEFAULT NULL,
  `tong_tien` DECIMAL(15,0) NOT NULL DEFAULT 0,
  `ghi_chu` TEXT DEFAULT NULL,
  `nguoi_tao` INT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`nha_cung_cap_id`) REFERENCES `nha_cung_cap`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`nguoi_tao`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Chi tiết phiếu nhập NVL
-- ============================================================
CREATE TABLE IF NOT EXISTS `chi_tiet_nhap_nvl` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `phieu_nhap_id` INT UNSIGNED NOT NULL,
  `nvl_id` INT UNSIGNED NOT NULL,
  `so_luong` DECIMAL(15,3) NOT NULL,
  `don_gia` DECIMAL(15,0) NOT NULL DEFAULT 0,
  `thanh_tien` DECIMAL(15,0) NOT NULL DEFAULT 0,
  `ghi_chu` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`phieu_nhap_id`) REFERENCES `phieu_nhap_nvl`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`nvl_id`) REFERENCES `nguyen_vat_lieu`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Sản phẩm (thành phẩm - danh mục)
-- ============================================================
CREATE TABLE IF NOT EXISTS `san_pham` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ma_sp` VARCHAR(20) NOT NULL UNIQUE,
  `ten_sp` VARCHAR(200) NOT NULL,
  `don_vi` VARCHAR(30) NOT NULL DEFAULT 'cái',
  `mo_ta` TEXT DEFAULT NULL,
  `don_gia_ban` DECIMAL(15,0) NOT NULL DEFAULT 0,
  `ton_kho` DECIMAL(15,3) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Đơn hàng
-- ============================================================
CREATE TABLE IF NOT EXISTS `don_hang` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `so_don` VARCHAR(30) NOT NULL UNIQUE,
  `ngay_dat` DATE NOT NULL,
  `khach_hang_id` INT UNSIGNED DEFAULT NULL,
  `ngay_giao_du_kien` DATE DEFAULT NULL,
  `trang_thai` ENUM('moi','dang_xu_ly','hoan_thanh','huy') NOT NULL DEFAULT 'moi',
  `tong_tien` DECIMAL(15,0) NOT NULL DEFAULT 0,
  `ghi_chu` TEXT DEFAULT NULL,
  `nguoi_tao` INT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`khach_hang_id`) REFERENCES `khach_hang`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`nguoi_tao`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Chi tiết đơn hàng
-- ============================================================
CREATE TABLE IF NOT EXISTS `chi_tiet_don_hang` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `don_hang_id` INT UNSIGNED NOT NULL,
  `san_pham_id` INT UNSIGNED NOT NULL,
  `so_luong` DECIMAL(15,3) NOT NULL,
  `don_gia` DECIMAL(15,0) NOT NULL DEFAULT 0,
  `thanh_tien` DECIMAL(15,0) NOT NULL DEFAULT 0,
  `ghi_chu` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`don_hang_id`) REFERENCES `don_hang`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`san_pham_id`) REFERENCES `san_pham`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Lệnh gia công
-- ============================================================
CREATE TABLE IF NOT EXISTS `lenh_gia_cong` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `so_lenh` VARCHAR(30) NOT NULL UNIQUE,
  `ngay_tao` DATE NOT NULL,
  `don_hang_id` INT UNSIGNED DEFAULT NULL,
  `san_pham_id` INT UNSIGNED NOT NULL,
  `so_luong_yc` DECIMAL(15,3) NOT NULL,
  `so_luong_ht` DECIMAL(15,3) NOT NULL DEFAULT 0,
  `ngay_bat_dau` DATE DEFAULT NULL,
  `ngay_ket_thuc_du_kien` DATE DEFAULT NULL,
  `trang_thai` ENUM('moi','dang_sx','hoan_thanh','tam_dung','huy') NOT NULL DEFAULT 'moi',
  `ghi_chu` TEXT DEFAULT NULL,
  `nguoi_tao` INT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`don_hang_id`) REFERENCES `don_hang`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`san_pham_id`) REFERENCES `san_pham`(`id`),
  FOREIGN KEY (`nguoi_tao`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Tiến độ gia công
-- ============================================================
CREATE TABLE IF NOT EXISTS `tien_do_gia_cong` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `lenh_id` INT UNSIGNED NOT NULL,
  `ngay_cap_nhat` DATE NOT NULL,
  `so_luong_hoan_thanh` DECIMAL(15,3) NOT NULL,
  `ghi_chu` TEXT DEFAULT NULL,
  `nguoi_cap_nhat` INT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`lenh_id`) REFERENCES `lenh_gia_cong`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`nguoi_cap_nhat`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Phiếu xuất thành phẩm
-- ============================================================
CREATE TABLE IF NOT EXISTS `phieu_xuat_tp` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `so_phieu` VARCHAR(30) NOT NULL UNIQUE,
  `ngay_xuat` DATE NOT NULL,
  `don_hang_id` INT UNSIGNED DEFAULT NULL,
  `ghi_chu` TEXT DEFAULT NULL,
  `nguoi_tao` INT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`don_hang_id`) REFERENCES `don_hang`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`nguoi_tao`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Chi tiết phiếu xuất thành phẩm
-- ============================================================
CREATE TABLE IF NOT EXISTS `chi_tiet_xuat_tp` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `phieu_xuat_id` INT UNSIGNED NOT NULL,
  `san_pham_id` INT UNSIGNED NOT NULL,
  `so_luong` DECIMAL(15,3) NOT NULL,
  `ghi_chu` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`phieu_xuat_id`) REFERENCES `phieu_xuat_tp`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`san_pham_id`) REFERENCES `san_pham`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Giao hàng
-- ============================================================
CREATE TABLE IF NOT EXISTS `giao_hang` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `so_phieu` VARCHAR(30) NOT NULL UNIQUE,
  `ngay_giao` DATE NOT NULL,
  `khach_hang_id` INT UNSIGNED DEFAULT NULL,
  `don_hang_id` INT UNSIGNED DEFAULT NULL,
  `dia_chi_giao` VARCHAR(300) DEFAULT NULL,
  `nguoi_giao` VARCHAR(100) DEFAULT NULL,
  `phuong_tien` VARCHAR(100) DEFAULT NULL,
  `trang_thai` ENUM('cho_giao','dang_giao','da_giao','that_bai') NOT NULL DEFAULT 'cho_giao',
  `ghi_chu` TEXT DEFAULT NULL,
  `nguoi_tao` INT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`khach_hang_id`) REFERENCES `khach_hang`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`don_hang_id`) REFERENCES `don_hang`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`nguoi_tao`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Chi tiết giao hàng
-- ============================================================
CREATE TABLE IF NOT EXISTS `chi_tiet_giao_hang` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `giao_hang_id` INT UNSIGNED NOT NULL,
  `san_pham_id` INT UNSIGNED NOT NULL,
  `so_luong` DECIMAL(15,3) NOT NULL,
  `ghi_chu` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`giao_hang_id`) REFERENCES `giao_hang`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`san_pham_id`) REFERENCES `san_pham`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Hoá đơn
-- ============================================================
CREATE TABLE IF NOT EXISTS `hoa_don` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `so_hd` VARCHAR(30) NOT NULL UNIQUE,
  `ngay_hd` DATE NOT NULL,
  `khach_hang_id` INT UNSIGNED DEFAULT NULL,
  `don_hang_id` INT UNSIGNED DEFAULT NULL,
  `tong_tien` DECIMAL(15,0) NOT NULL DEFAULT 0,
  `tien_da_tt` DECIMAL(15,0) NOT NULL DEFAULT 0,
  `trang_thai_tt` ENUM('chua_tt','da_tt_mot_phan','da_tt_het') NOT NULL DEFAULT 'chua_tt',
  `han_thanh_toan` DATE DEFAULT NULL,
  `ghi_chu` TEXT DEFAULT NULL,
  `nguoi_tao` INT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`khach_hang_id`) REFERENCES `khach_hang`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`don_hang_id`) REFERENCES `don_hang`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`nguoi_tao`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Chi tiết hoá đơn
-- ============================================================
CREATE TABLE IF NOT EXISTS `chi_tiet_hoa_don` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `hoa_don_id` INT UNSIGNED NOT NULL,
  `san_pham_id` INT UNSIGNED NOT NULL,
  `so_luong` DECIMAL(15,3) NOT NULL,
  `don_gia` DECIMAL(15,0) NOT NULL DEFAULT 0,
  `thanh_tien` DECIMAL(15,0) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`hoa_don_id`) REFERENCES `hoa_don`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`san_pham_id`) REFERENCES `san_pham`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Nhân viên
-- ============================================================
CREATE TABLE IF NOT EXISTS `nhan_vien` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ma_nv` VARCHAR(20) NOT NULL UNIQUE,
  `ho_ten` VARCHAR(100) NOT NULL,
  `ngay_sinh` DATE DEFAULT NULL,
  `gioi_tinh` ENUM('nam','nu','khac') DEFAULT NULL,
  `so_cmnd` VARCHAR(20) DEFAULT NULL,
  `dia_chi` VARCHAR(300) DEFAULT NULL,
  `dien_thoai` VARCHAR(20) DEFAULT NULL,
  `email` VARCHAR(100) DEFAULT NULL,
  `chuc_vu` VARCHAR(100) DEFAULT NULL,
  `phong_ban` VARCHAR(100) DEFAULT NULL,
  `luong_co_ban` DECIMAL(15,0) NOT NULL DEFAULT 0,
  `he_so_luong` DECIMAL(5,2) NOT NULL DEFAULT 1.00,
  `ngay_vao_lam` DATE DEFAULT NULL,
  `trang_thai` ENUM('dang_lam','nghi_viec','tam_nghi') NOT NULL DEFAULT 'dang_lam',
  `ghi_chu` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Chấm công
-- ============================================================
CREATE TABLE IF NOT EXISTS `cham_cong` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nhan_vien_id` INT UNSIGNED NOT NULL,
  `thang` TINYINT UNSIGNED NOT NULL,
  `nam` SMALLINT UNSIGNED NOT NULL,
  `ngay` DATE NOT NULL,
  `gio_vao` TIME DEFAULT NULL,
  `gio_ra` TIME DEFAULT NULL,
  `so_gio_lam` DECIMAL(4,2) DEFAULT NULL,
  `loai_ngay` ENUM('lam_viec','nghi_phep','nghi_le','nghi_khong_phep','nua_ngay') NOT NULL DEFAULT 'lam_viec',
  `ghi_chu` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_cham_cong` (`nhan_vien_id`, `ngay`),
  PRIMARY KEY (`id`),
  FOREIGN KEY (`nhan_vien_id`) REFERENCES `nhan_vien`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Bảng lương
-- ============================================================
CREATE TABLE IF NOT EXISTS `bang_luong` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nhan_vien_id` INT UNSIGNED NOT NULL,
  `thang` TINYINT UNSIGNED NOT NULL,
  `nam` SMALLINT UNSIGNED NOT NULL,
  `so_ngay_cong` DECIMAL(5,2) NOT NULL DEFAULT 0,
  `so_gio_lam_them` DECIMAL(7,2) NOT NULL DEFAULT 0,
  `luong_co_ban` DECIMAL(15,0) NOT NULL DEFAULT 0,
  `phu_cap` DECIMAL(15,0) NOT NULL DEFAULT 0,
  `thuong` DECIMAL(15,0) NOT NULL DEFAULT 0,
  `khau_tru` DECIMAL(15,0) NOT NULL DEFAULT 0,
  `luong_lam_them` DECIMAL(15,0) NOT NULL DEFAULT 0,
  `luong_thuc_linh` DECIMAL(15,0) NOT NULL DEFAULT 0,
  `trang_thai` ENUM('nhap','da_duyet','da_thanh_toan') NOT NULL DEFAULT 'nhap',
  `ghi_chu` TEXT DEFAULT NULL,
  `nguoi_tao` INT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_luong` (`nhan_vien_id`, `thang`, `nam`),
  PRIMARY KEY (`id`),
  FOREIGN KEY (`nhan_vien_id`) REFERENCES `nhan_vien`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`nguoi_tao`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
