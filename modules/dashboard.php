<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
requireLogin();

$pageTitle = 'Dashboard';
$db = getDB();

// Thống kê tổng quan
$stats = [];

// Đơn hàng
$stmt = $db->query("SELECT COUNT(*) AS total, SUM(tong_tien) AS doanh_thu FROM don_hang WHERE trang_thai != 'huy'");
$stats['don_hang'] = $stmt->fetch();

// Đơn hàng đang xử lý
$stmt = $db->query("SELECT COUNT(*) AS total FROM don_hang WHERE trang_thai = 'dang_xu_ly'");
$stats['don_hang_dang_xu_ly'] = $stmt->fetch()['total'];

// Lệnh gia công đang sản xuất
$stmt = $db->query("SELECT COUNT(*) AS total FROM lenh_gia_cong WHERE trang_thai = 'dang_sx'");
$stats['lenh_dang_sx'] = $stmt->fetch()['total'];

// Hoá đơn chưa thanh toán
$stmt = $db->query("SELECT COUNT(*) AS total, SUM(tong_tien - tien_da_tt) AS con_lai
                    FROM hoa_don WHERE trang_thai_tt != 'da_tt_het'");
$stats['hd_chua_tt'] = $stmt->fetch();

// Nhân viên đang làm việc
$stmt = $db->query("SELECT COUNT(*) AS total FROM nhan_vien WHERE trang_thai = 'dang_lam'");
$stats['nhan_vien'] = $stmt->fetch()['total'];

// Giao hàng chờ/đang giao
$stmt = $db->query("SELECT COUNT(*) AS total FROM giao_hang WHERE trang_thai IN ('cho_giao','dang_giao')");
$stats['giao_hang'] = $stmt->fetch()['total'];

// Đơn hàng gần đây
$don_hang_gan_day = $db->query(
    "SELECT d.so_don, d.ngay_dat, k.ten_kh, d.trang_thai, d.tong_tien
     FROM don_hang d
     LEFT JOIN khach_hang k ON k.id = d.khach_hang_id
     ORDER BY d.created_at DESC LIMIT 8"
)->fetchAll();

// Lệnh gia công cần chú ý
$lenh_can_chu_y = $db->query(
    "SELECT l.so_lenh, s.ten_sp, l.so_luong_yc, l.so_luong_ht,
            l.ngay_ket_thuc_du_kien, l.trang_thai
     FROM lenh_gia_cong l
     LEFT JOIN san_pham s ON s.id = l.san_pham_id
     WHERE l.trang_thai IN ('moi','dang_sx')
     ORDER BY l.ngay_ket_thuc_du_kien ASC LIMIT 6"
)->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<!-- Stat cards -->
<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3">
    <div class="card stat-card bg-primary text-white p-3">
      <div class="d-flex justify-content-between align-items-center">
        <div>
          <div class="small opacity-75">Đơn hàng</div>
          <div class="fs-4 fw-bold"><?= (int)($stats['don_hang']['total'] ?? 0) ?></div>
          <div class="small opacity-75">
            <?= number_format((float)($stats['don_hang']['doanh_thu'] ?? 0)) ?> ₫
          </div>
        </div>
        <i class="fas fa-clipboard-list fa-2x opacity-50"></i>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card stat-card bg-warning text-dark p-3">
      <div class="d-flex justify-content-between align-items-center">
        <div>
          <div class="small opacity-75">Đang sản xuất</div>
          <div class="fs-4 fw-bold"><?= (int)$stats['lenh_dang_sx'] ?></div>
          <div class="small opacity-75">lệnh gia công</div>
        </div>
        <i class="fas fa-cogs fa-2x opacity-50"></i>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card stat-card bg-danger text-white p-3">
      <div class="d-flex justify-content-between align-items-center">
        <div>
          <div class="small opacity-75">Công nợ chưa thu</div>
          <div class="fs-4 fw-bold"><?= (int)($stats['hd_chua_tt']['total'] ?? 0) ?></div>
          <div class="small opacity-75">
            <?= number_format((float)($stats['hd_chua_tt']['con_lai'] ?? 0)) ?> ₫
          </div>
        </div>
        <i class="fas fa-file-invoice-dollar fa-2x opacity-50"></i>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card stat-card bg-success text-white p-3">
      <div class="d-flex justify-content-between align-items-center">
        <div>
          <div class="small opacity-75">Nhân viên</div>
          <div class="fs-4 fw-bold"><?= (int)$stats['nhan_vien'] ?></div>
          <div class="small opacity-75">đang làm việc</div>
        </div>
        <i class="fas fa-users fa-2x opacity-50"></i>
      </div>
    </div>
  </div>
</div>

<div class="row g-3">
  <!-- Đơn hàng gần đây -->
  <div class="col-12 col-xl-7">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <h6 class="mb-0 fw-semibold"><i class="fas fa-clipboard-list me-2 text-primary"></i>Đơn hàng gần đây</h6>
        <a href="<?= getBasePath() ?>/modules/giao_hang/index.php" class="btn btn-sm btn-outline-primary">Xem tất cả</a>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover mb-0 small">
            <thead class="table-light">
              <tr>
                <th>Số đơn</th>
                <th>Ngày đặt</th>
                <th>Khách hàng</th>
                <th>Trạng thái</th>
                <th class="text-end">Tổng tiền</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($don_hang_gan_day as $dh): ?>
              <tr>
                <td class="fw-medium"><?= htmlspecialchars($dh['so_don']) ?></td>
                <td><?= htmlspecialchars($dh['ngay_dat']) ?></td>
                <td><?= htmlspecialchars($dh['ten_kh'] ?? '—') ?></td>
                <td><?= trangThaiDonHang($dh['trang_thai']) ?></td>
                <td class="text-end"><?= number_format((float)$dh['tong_tien']) ?> ₫</td>
              </tr>
              <?php endforeach; ?>
              <?php if (empty($don_hang_gan_day)): ?>
              <tr><td colspan="5" class="text-center text-muted py-3">Chưa có đơn hàng</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <!-- Lệnh gia công -->
  <div class="col-12 col-xl-5">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <h6 class="mb-0 fw-semibold"><i class="fas fa-cogs me-2 text-warning"></i>Lệnh gia công cần theo dõi</h6>
        <a href="<?= getBasePath() ?>/modules/gia_cong/lenh.php" class="btn btn-sm btn-outline-warning">Xem tất cả</a>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover mb-0 small">
            <thead class="table-light">
              <tr>
                <th>Số lệnh</th>
                <th>Sản phẩm</th>
                <th>Tiến độ</th>
                <th>Trạng thái</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($lenh_can_chu_y as $l): ?>
              <?php
                $pct = $l['so_luong_yc'] > 0
                    ? round($l['so_luong_ht'] / $l['so_luong_yc'] * 100)
                    : 0;
              ?>
              <tr>
                <td class="fw-medium"><?= htmlspecialchars($l['so_lenh']) ?></td>
                <td><?= htmlspecialchars($l['ten_sp'] ?? '—') ?></td>
                <td>
                  <div class="progress" style="height:6px;min-width:60px">
                    <div class="progress-bar bg-<?= $pct >= 100 ? 'success' : ($pct >= 50 ? 'warning' : 'danger') ?>"
                         style="width:<?= $pct ?>%"></div>
                  </div>
                  <span class="text-muted"><?= $pct ?>%</span>
                </td>
                <td><?= trangThaiLenhGC($l['trang_thai']) ?></td>
              </tr>
              <?php endforeach; ?>
              <?php if (empty($lenh_can_chu_y)): ?>
              <tr><td colspan="4" class="text-center text-muted py-3">Không có lệnh gia công</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<?php
function trangThaiDonHang(string $tt): string {
    $map = [
        'moi'        => ['primary', 'Mới'],
        'dang_xu_ly' => ['warning', 'Đang xử lý'],
        'hoan_thanh' => ['success', 'Hoàn thành'],
        'huy'        => ['secondary', 'Đã huỷ'],
    ];
    [$cls, $label] = $map[$tt] ?? ['secondary', $tt];
    return "<span class=\"badge bg-{$cls} badge-status\">{$label}</span>";
}

function trangThaiLenhGC(string $tt): string {
    $map = [
        'moi'        => ['primary', 'Mới'],
        'dang_sx'    => ['warning', 'Đang SX'],
        'hoan_thanh' => ['success', 'Hoàn thành'],
        'tam_dung'   => ['secondary', 'Tạm dừng'],
        'huy'        => ['danger', 'Đã huỷ'],
    ];
    [$cls, $label] = $map[$tt] ?? ['secondary', $tt];
    return "<span class=\"badge bg-{$cls} badge-status\">{$label}</span>";
}

include __DIR__ . '/../includes/footer.php';
?>
