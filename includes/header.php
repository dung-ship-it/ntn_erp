<?php
/**
 * Header chung cho toàn bộ ứng dụng
 * Biến $pageTitle cần được khai báo trước khi include file này
 */
if (!isset($pageTitle)) {
    $pageTitle = 'NTN ERP';
}
$base = getBasePath();
$user = currentUser();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle) ?> – NTN ERP</title>
  <!-- Bootstrap 5.3 -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
  <!-- Font Awesome 6.4 -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    :root {
      --sidebar-width: 260px;
      --topbar-height: 56px;
      --primary: #0d6efd;
    }
    body { background: #f5f7fb; }
    /* Sidebar */
    #sidebar {
      position: fixed; top: 0; left: 0; bottom: 0;
      width: var(--sidebar-width);
      background: #1e2a3a;
      color: #cdd5e0;
      overflow-y: auto;
      z-index: 1000;
      transition: transform .25s ease;
    }
    #sidebar .sidebar-brand {
      height: var(--topbar-height);
      display: flex; align-items: center; justify-content: center;
      font-size: 1.25rem; font-weight: 700;
      color: #fff; text-decoration: none;
      border-bottom: 1px solid #2d3f57;
    }
    #sidebar .nav-link {
      color: #aab4c4; padding: .5rem 1.25rem;
      border-radius: .375rem; margin: 2px 8px;
      display: flex; align-items: center; gap: .6rem;
      font-size: .875rem;
    }
    #sidebar .nav-link:hover,
    #sidebar .nav-link.active {
      background: #2d3f57; color: #fff;
    }
    #sidebar .nav-section {
      font-size: .7rem; text-transform: uppercase;
      letter-spacing: .08em; color: #5e7490;
      padding: 1rem 1.25rem .25rem;
    }
    /* Topbar */
    #topbar {
      position: fixed; top: 0; left: var(--sidebar-width); right: 0;
      height: var(--topbar-height);
      background: #fff; border-bottom: 1px solid #e2e8f0;
      z-index: 999; display: flex; align-items: center;
      padding: 0 1.5rem; gap: 1rem;
    }
    /* Main content */
    #main-content {
      margin-left: var(--sidebar-width);
      padding-top: calc(var(--topbar-height) + 1.5rem);
      padding-left: 1.5rem; padding-right: 1.5rem;
      padding-bottom: 2rem;
      min-height: 100vh;
    }
    /* Responsive */
    @media (max-width: 991.98px) {
      #sidebar { transform: translateX(-100%); }
      #sidebar.show { transform: none; }
      #topbar { left: 0; }
      #main-content { margin-left: 0; }
    }
    /* Cards */
    .stat-card { border: none; border-radius: .75rem; }
    /* Tables */
    .table-hover tbody tr:hover { background: #f0f4ff; }
    /* Badges */
    .badge-status { font-size: .78rem; }
  </style>
</head>
<body>

<!-- Sidebar -->
<nav id="sidebar">
  <a href="<?= $base ?>/modules/dashboard.php" class="sidebar-brand">
    <i class="fas fa-industry me-2"></i>NTN ERP
  </a>

  <div class="nav-section">Tổng quan</div>
  <a href="<?= $base ?>/modules/dashboard.php"
     class="nav-link <?= isActiveMenu('dashboard') ?>">
    <i class="fas fa-tachometer-alt fa-fw"></i> Dashboard
  </a>

  <div class="nav-section">Kho hàng</div>
  <a href="<?= $base ?>/modules/nvl/danh_muc.php"
     class="nav-link <?= isActiveMenu('nvl') ?>">
    <i class="fas fa-boxes fa-fw"></i> Nguyên vật liệu
  </a>
  <a href="<?= $base ?>/modules/nvl/nhap_kho.php"
     class="nav-link <?= isActiveMenu('nhap_kho') ?>">
    <i class="fas fa-truck-loading fa-fw"></i> Nhập kho NVL
  </a>
  <a href="<?= $base ?>/modules/thanh_pham/san_pham.php"
     class="nav-link <?= isActiveMenu('san_pham') ?>">
    <i class="fas fa-cube fa-fw"></i> Sản phẩm
  </a>
  <a href="<?= $base ?>/modules/thanh_pham/xuat_kho.php"
     class="nav-link <?= isActiveMenu('xuat_kho') ?>">
    <i class="fas fa-dolly fa-fw"></i> Xuất kho thành phẩm
  </a>

  <div class="nav-section">Sản xuất</div>
  <a href="<?= $base ?>/modules/gia_cong/lenh.php"
     class="nav-link <?= isActiveMenu('lenh_gc') ?>">
    <i class="fas fa-cogs fa-fw"></i> Lệnh gia công
  </a>
  <a href="<?= $base ?>/modules/gia_cong/tien_do.php"
     class="nav-link <?= isActiveMenu('tien_do') ?>">
    <i class="fas fa-tasks fa-fw"></i> Tiến độ gia công
  </a>

  <div class="nav-section">Kinh doanh</div>
  <a href="<?= $base ?>/modules/khach_hang/index.php"
     class="nav-link <?= isActiveMenu('khach_hang') ?>">
    <i class="fas fa-users fa-fw"></i> Khách hàng
  </a>
  <a href="<?= $base ?>/modules/nha_cung_cap/index.php"
     class="nav-link <?= isActiveMenu('nha_cung_cap') ?>">
    <i class="fas fa-handshake fa-fw"></i> Nhà cung cấp
  </a>
  <a href="<?= $base ?>/modules/giao_hang/index.php"
     class="nav-link <?= isActiveMenu('giao_hang') ?>">
    <i class="fas fa-shipping-fast fa-fw"></i> Giao hàng
  </a>
  <a href="<?= $base ?>/modules/hoa_don/index.php"
     class="nav-link <?= isActiveMenu('hoa_don') ?>">
    <i class="fas fa-file-invoice-dollar fa-fw"></i> Hoá đơn
  </a>

  <div class="nav-section">Nhân sự</div>
  <a href="<?= $base ?>/modules/nhan_su/nhan_vien.php"
     class="nav-link <?= isActiveMenu('nhan_vien') ?>">
    <i class="fas fa-id-badge fa-fw"></i> Nhân viên
  </a>
  <a href="<?= $base ?>/modules/cham_cong/index.php"
     class="nav-link <?= isActiveMenu('cham_cong') ?>">
    <i class="fas fa-calendar-check fa-fw"></i> Chấm công
  </a>
  <a href="<?= $base ?>/modules/luong/index.php"
     class="nav-link <?= isActiveMenu('luong') ?>">
    <i class="fas fa-money-bill-wave fa-fw"></i> Bảng lương
  </a>
</nav>

<!-- Topbar -->
<div id="topbar">
  <button class="btn btn-sm btn-outline-secondary d-lg-none" id="sidebarToggle">
    <i class="fas fa-bars"></i>
  </button>
  <span class="fw-semibold text-muted small ms-1"><?= htmlspecialchars($pageTitle) ?></span>
  <div class="ms-auto d-flex align-items-center gap-3">
    <span class="d-none d-sm-inline text-muted small">
      <i class="fas fa-user-circle me-1"></i><?= htmlspecialchars($user['full_name']) ?>
    </span>
    <a href="<?= $base ?>/logout.php" class="btn btn-sm btn-outline-danger">
      <i class="fas fa-sign-out-alt me-1"></i>Đăng xuất
    </a>
  </div>
</div>

<!-- Main content wrapper -->
<div id="main-content">
<?php
/**
 * Helper: trả về class "active" nếu menu tương ứng đang được chọn
 */
function isActiveMenu(string $key): string {
    $path = $_SERVER['PHP_SELF'] ?? '';
    $map = [
        'dashboard'   => 'dashboard',
        'nvl'         => '/nvl/danh_muc',
        'nhap_kho'    => '/nvl/nhap_kho',
        'san_pham'    => '/thanh_pham/san_pham',
        'xuat_kho'    => '/thanh_pham/xuat_kho',
        'lenh_gc'     => '/gia_cong/lenh',
        'tien_do'     => '/gia_cong/tien_do',
        'khach_hang'  => '/khach_hang/',
        'nha_cung_cap'=> '/nha_cung_cap/',
        'giao_hang'   => '/giao_hang/',
        'hoa_don'     => '/hoa_don/',
        'nhan_vien'   => '/nhan_su/',
        'cham_cong'   => '/cham_cong/',
        'luong'       => '/luong/',
    ];
    $needle = $map[$key] ?? $key;
    return (strpos($path, $needle) !== false) ? 'active' : '';
}
?>
