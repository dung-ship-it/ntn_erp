<?php
/**
 * Điểm vào chính – chuyển hướng đến dashboard hoặc login
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!empty($_SESSION['user_id'])) {
    header('Location: modules/dashboard.php');
} else {
    header('Location: login.php');
}
exit;
