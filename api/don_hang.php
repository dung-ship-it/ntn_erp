<?php
/**
 * API – Đơn hàng
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

if (session_status() === PHP_SESSION_NONE) session_start();
requireLogin();

header('Content-Type: application/json; charset=utf-8');

$db = getDB();
$id = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : 0;
$q  = trim($_GET['q'] ?? '');

if ($id > 0) {
    $stmt = $db->prepare(
        'SELECT d.*, k.ten_kh FROM don_hang d LEFT JOIN khach_hang k ON k.id=d.khach_hang_id WHERE d.id=?'
    );
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if ($row) {
        $ctStmt = $db->prepare(
            'SELECT ct.*, s.ten_sp, s.don_vi FROM chi_tiet_don_hang ct LEFT JOIN san_pham s ON s.id=ct.san_pham_id WHERE ct.don_hang_id=?'
        );
        $ctStmt->execute([$id]);
        $row['chi_tiet'] = $ctStmt->fetchAll();
    }
    echo json_encode($row ?: ['error' => 'Not found']);
} else {
    $where = $q ? "WHERE (d.so_don LIKE ? OR k.ten_kh LIKE ?) AND d.trang_thai != 'huy'"
                : "WHERE d.trang_thai != 'huy'";
    $params = $q ? ["%$q%", "%$q%"] : [];
    $stmt = $db->prepare(
        "SELECT d.id, d.so_don, d.ngay_dat, d.trang_thai, d.tong_tien, k.ten_kh
         FROM don_hang d LEFT JOIN khach_hang k ON k.id=d.khach_hang_id
         $where ORDER BY d.created_at DESC LIMIT 50"
    );
    $stmt->execute($params);
    echo json_encode($stmt->fetchAll());
}
