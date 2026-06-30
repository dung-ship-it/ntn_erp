<?php
/**
 * API – Thống kê dashboard
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

if (session_status() === PHP_SESSION_NONE) session_start();
requireLogin();

header('Content-Type: application/json; charset=utf-8');

$db = getDB();

$data = [];

// Doanh thu theo tháng (6 tháng gần nhất)
$stmt = $db->query(
    "SELECT DATE_FORMAT(ngay_hd,'%Y-%m') AS thang,
            SUM(tong_tien) AS doanh_thu,
            SUM(tien_da_tt) AS da_thu
     FROM hoa_don
     WHERE ngay_hd >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
     GROUP BY DATE_FORMAT(ngay_hd,'%Y-%m')
     ORDER BY thang"
);
$data['doanh_thu'] = $stmt->fetchAll();

// Đơn hàng theo trạng thái
$stmt = $db->query(
    "SELECT trang_thai, COUNT(*) AS so_luong FROM don_hang GROUP BY trang_thai"
);
$data['don_hang_tt'] = $stmt->fetchAll();

// Top 5 sản phẩm bán nhiều
$stmt = $db->query(
    "SELECT s.ten_sp, SUM(ct.so_luong) AS tong_sl
     FROM chi_tiet_don_hang ct JOIN san_pham s ON s.id=ct.san_pham_id
     GROUP BY ct.san_pham_id ORDER BY tong_sl DESC LIMIT 5"
);
$data['top_sp'] = $stmt->fetchAll();

echo json_encode($data);
