<?php
/**
 * Xác thực người dùng (session-based)
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Kiểm tra người dùng đã đăng nhập chưa.
 * Nếu chưa, chuyển về trang login.
 */
function requireLogin(): void {
    if (empty($_SESSION['user_id'])) {
        $base = getBasePath();
        header('Location: ' . $base . '/login.php');
        exit;
    }
}

/**
 * Kiểm tra quyền admin hoặc manager
 */
function requireManager(): void {
    requireLogin();
    if (!in_array($_SESSION['user_role'] ?? '', ['admin', 'manager'])) {
        header('HTTP/1.1 403 Forbidden');
        die('<p>Bạn không có quyền truy cập trang này.</p>');
    }
}

/**
 * Kiểm tra quyền admin
 */
function requireAdmin(): void {
    requireLogin();
    if (($_SESSION['user_role'] ?? '') !== 'admin') {
        header('HTTP/1.1 403 Forbidden');
        die('<p>Bạn không có quyền truy cập trang này.</p>');
    }
}

/**
 * Lấy đường dẫn gốc của ứng dụng (để dùng trong href)
 */
function getBasePath(): string {
    $scriptDir = dirname($_SERVER['SCRIPT_NAME']);
    // Tính đường dẫn tương đối từ thư mục gốc dự án
    $root = rtrim(str_replace('\\', '/', realpath(__DIR__ . '/..')), '/');
    $docRoot = rtrim(str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'])), '/');
    if ($root === $docRoot) {
        return '';
    }
    return str_replace($docRoot, '', $root);
}

/**
 * Lấy thông tin user hiện tại từ session
 */
function currentUser(): array {
    return [
        'id'        => $_SESSION['user_id']   ?? 0,
        'username'  => $_SESSION['username']  ?? '',
        'full_name' => $_SESSION['full_name'] ?? '',
        'role'      => $_SESSION['user_role'] ?? 'staff',
    ];
}

/**
 * Kiểm tra vai trò
 */
function hasRole(string ...$roles): bool {
    return in_array($_SESSION['user_role'] ?? '', $roles, true);
}
