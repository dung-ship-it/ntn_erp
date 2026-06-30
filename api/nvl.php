<?php
/**
 * API – Nguyên vật liệu
 * GET  /api/nvl.php            – danh sách NVL (JSON)
 * GET  /api/nvl.php?id=X       – chi tiết NVL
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
    $stmt = $db->prepare('SELECT * FROM nguyen_vat_lieu WHERE id=?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    echo json_encode($row ?: ['error' => 'Not found']);
} else {
    $where = $q ? 'WHERE ma_nvl LIKE ? OR ten_nvl LIKE ?' : '';
    $params = $q ? ["%$q%", "%$q%"] : [];
    $stmt = $db->prepare("SELECT id, ma_nvl, ten_nvl, don_vi, ton_kho, don_gia FROM nguyen_vat_lieu $where ORDER BY ma_nvl");
    $stmt->execute($params);
    echo json_encode($stmt->fetchAll());
}
