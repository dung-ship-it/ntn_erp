<?php
/**
 * API – Khách hàng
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
    $stmt = $db->prepare('SELECT * FROM khach_hang WHERE id=?');
    $stmt->execute([$id]);
    echo json_encode($stmt->fetch() ?: ['error' => 'Not found']);
} else {
    $where = $q ? 'WHERE ma_kh LIKE ? OR ten_kh LIKE ?' : '';
    $params = $q ? ["%$q%", "%$q%"] : [];
    $stmt = $db->prepare("SELECT id, ma_kh, ten_kh, dien_thoai, email FROM khach_hang $where ORDER BY ten_kh");
    $stmt->execute($params);
    echo json_encode($stmt->fetchAll());
}
