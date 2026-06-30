<?php
/**
 * Hàm tiện ích dùng chung
 */

/**
 * Tạo badge trạng thái đơn hàng
 */
function badgeDonHang(string $tt): string {
    $map = [
        'moi'        => ['primary',   'Mới'],
        'dang_xu_ly' => ['warning',   'Đang xử lý'],
        'hoan_thanh' => ['success',   'Hoàn thành'],
        'huy'        => ['secondary', 'Đã huỷ'],
    ];
    [$cls, $label] = $map[$tt] ?? ['secondary', $tt];
    return "<span class=\"badge bg-{$cls}\">{$label}</span>";
}

/**
 * Tạo badge trạng thái lệnh gia công
 */
function badgeLenhGC(string $tt): string {
    $map = [
        'moi'        => ['primary',   'Mới'],
        'dang_sx'    => ['warning',   'Đang SX'],
        'hoan_thanh' => ['success',   'Hoàn thành'],
        'tam_dung'   => ['secondary', 'Tạm dừng'],
        'huy'        => ['danger',    'Đã huỷ'],
    ];
    [$cls, $label] = $map[$tt] ?? ['secondary', $tt];
    return "<span class=\"badge bg-{$cls}\">{$label}</span>";
}

/**
 * Tạo badge trạng thái giao hàng
 */
function badgeGiaoHang(string $tt): string {
    $map = [
        'cho_giao'  => ['warning',   'Chờ giao'],
        'dang_giao' => ['info',      'Đang giao'],
        'da_giao'   => ['success',   'Đã giao'],
        'that_bai'  => ['danger',    'Thất bại'],
    ];
    [$cls, $label] = $map[$tt] ?? ['secondary', $tt];
    return "<span class=\"badge bg-{$cls}\">{$label}</span>";
}

/**
 * Tạo badge trạng thái hoá đơn
 */
function badgeHoaDon(string $tt): string {
    $map = [
        'chua_tt'         => ['danger',  'Chưa TT'],
        'da_tt_mot_phan'  => ['warning', 'TT một phần'],
        'da_tt_het'       => ['success', 'Đã TT'],
    ];
    [$cls, $label] = $map[$tt] ?? ['secondary', $tt];
    return "<span class=\"badge bg-{$cls}\">{$label}</span>";
}

/**
 * Tạo badge trạng thái nhân viên
 */
function badgeNhanVien(string $tt): string {
    $map = [
        'dang_lam'  => ['success',   'Đang làm'],
        'nghi_viec' => ['secondary', 'Nghỉ việc'],
        'tam_nghi'  => ['warning',   'Tạm nghỉ'],
    ];
    [$cls, $label] = $map[$tt] ?? ['secondary', $tt];
    return "<span class=\"badge bg-{$cls}\">{$label}</span>";
}

/**
 * Tạo badge trạng thái bảng lương
 */
function badgeLuong(string $tt): string {
    $map = [
        'nhap'           => ['secondary', 'Nháp'],
        'da_duyet'       => ['warning',   'Đã duyệt'],
        'da_thanh_toan'  => ['success',   'Đã TT'],
    ];
    [$cls, $label] = $map[$tt] ?? ['secondary', $tt];
    return "<span class=\"badge bg-{$cls}\">{$label}</span>";
}

/**
 * Định dạng số tiền VND
 */
function fmtVnd(float $val): string {
    return number_format($val, 0, ',', '.') . ' ₫';
}

/**
 * Lấy thông báo flash từ session
 */
function flashMessage(): string {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        $cls = $f['type'] === 'success' ? 'success' : 'danger';
        return "<div class=\"alert alert-{$cls} alert-dismissible fade show\" role=\"alert\" data-auto-dismiss>"
             . htmlspecialchars($f['msg'])
             . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    }
    return '';
}

/**
 * Đặt thông báo flash
 */
function setFlash(string $type, string $msg): void {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

/**
 * Tạo số phiếu/lệnh tự động theo format PREFIX-YYYYMMDD-XXXX
 */
function genCode(string $prefix, \PDO $db, string $table, string $column): string {
    $today = date('Ymd');
    $pattern = $prefix . '-' . $today . '-%';
    $stmt = $db->prepare("SELECT COUNT(*) FROM `{$table}` WHERE `{$column}` LIKE ?");
    $stmt->execute([$pattern]);
    $count = (int)$stmt->fetchColumn() + 1;
    return $prefix . '-' . $today . '-' . str_pad((string)$count, 4, '0', STR_PAD_LEFT);
}

/**
 * Phân trang đơn giản
 */
function paginate(int $total, int $page, int $perPage, string $url): array {
    $totalPages = (int)ceil($total / $perPage);
    $page = max(1, min($page, max(1, $totalPages)));
    return [
        'total'       => $total,
        'per_page'    => $perPage,
        'current'     => $page,
        'total_pages' => $totalPages,
        'offset'      => ($page - 1) * $perPage,
    ];
}
