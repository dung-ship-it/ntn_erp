<?php
/**
 * API – Nhân viên & Chấm công
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

if (session_status() === PHP_SESSION_NONE) session_start();
requireLogin();

header('Content-Type: application/json; charset=utf-8');

$db = getDB();
$resource = $_GET['resource'] ?? 'nhan_vien';
$id = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : 0;

if ($resource === 'cham_cong') {
    $nv_id = (int)($_GET['nv_id'] ?? 0);
    $thang = (int)($_GET['thang'] ?? date('m'));
    $nam   = (int)($_GET['nam'] ?? date('Y'));
    if ($nv_id > 0) {
        $stmt = $db->prepare(
            'SELECT * FROM cham_cong WHERE nhan_vien_id=? AND thang=? AND nam=? ORDER BY ngay'
        );
        $stmt->execute([$nv_id, $thang, $nam]);
        echo json_encode($stmt->fetchAll());
    } else {
        echo json_encode(['error' => 'nv_id required']);
    }
} else {
    $q = trim($_GET['q'] ?? '');
    if ($id > 0) {
        $stmt = $db->prepare('SELECT id,ma_nv,ho_ten,chuc_vu,phong_ban,luong_co_ban,he_so_luong,trang_thai FROM nhan_vien WHERE id=?');
        $stmt->execute([$id]);
        echo json_encode($stmt->fetch() ?: ['error' => 'Not found']);
    } else {
        $where = $q ? 'WHERE ma_nv LIKE ? OR ho_ten LIKE ?' : "WHERE trang_thai != 'nghi_viec'";
        $params = $q ? ["%$q%", "%$q%"] : [];
        $stmt = $db->prepare("SELECT id,ma_nv,ho_ten,chuc_vu,phong_ban,luong_co_ban FROM nhan_vien $where ORDER BY ho_ten");
        $stmt->execute($params);
        echo json_encode($stmt->fetchAll());
    }
}
