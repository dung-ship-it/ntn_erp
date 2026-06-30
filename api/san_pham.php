<?php
/**
 * API – Sản phẩm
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
    $stmt = $db->prepare('SELECT * FROM san_pham WHERE id=?');
    $stmt->execute([$id]);
    echo json_encode($stmt->fetch() ?: ['error' => 'Not found']);
} else {
    $where = $q ? 'WHERE ma_sp LIKE ? OR ten_sp LIKE ?' : '';
    $params = $q ? ["%$q%", "%$q%"] : [];
    $stmt = $db->prepare("SELECT id, ma_sp, ten_sp, don_vi, ton_kho, don_gia_ban FROM san_pham $where ORDER BY ma_sp");
    $stmt->execute($params);
    echo json_encode($stmt->fetchAll());
}
