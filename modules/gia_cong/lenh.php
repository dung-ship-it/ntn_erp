<?php
/**
 * Lệnh gia công
 */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
requireLogin();

$pageTitle = 'Lệnh gia công';
$db = getDB();
$user = currentUser();

// Xử lý thêm/sửa
$errors = [];
$editItem = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action   = $_POST['action'] ?? '';
    $id       = (int)($_POST['id'] ?? 0);
    $don_hang_id = (int)($_POST['don_hang_id'] ?? 0) ?: null;
    $sp_id    = (int)($_POST['san_pham_id'] ?? 0);
    $sl_yc    = (float)($_POST['so_luong_yc'] ?? 0);
    $ngay_tao = $_POST['ngay_tao'] ?? date('Y-m-d');
    $ngay_bd  = $_POST['ngay_bat_dau'] ?: null;
    $ngay_ht  = $_POST['ngay_ket_thuc_du_kien'] ?: null;
    $trang_thai = $_POST['trang_thai'] ?? 'moi';
    $ghi_chu  = trim($_POST['ghi_chu'] ?? '');

    if ($sp_id <= 0) $errors[] = 'Vui lòng chọn sản phẩm.';
    if ($sl_yc <= 0) $errors[] = 'Số lượng yêu cầu phải > 0.';

    if (empty($errors)) {
        try {
            if ($action === 'edit' && $id > 0) {
                $db->prepare(
                    'UPDATE lenh_gia_cong SET don_hang_id=?,san_pham_id=?,so_luong_yc=?,ngay_tao=?,
                     ngay_bat_dau=?,ngay_ket_thuc_du_kien=?,trang_thai=?,ghi_chu=? WHERE id=?'
                )->execute([$don_hang_id, $sp_id, $sl_yc, $ngay_tao, $ngay_bd, $ngay_ht, $trang_thai, $ghi_chu, $id]);
                setFlash('success', 'Cập nhật lệnh gia công thành công.');
            } else {
                $so_lenh = genCode('LGC', $db, 'lenh_gia_cong', 'so_lenh');
                $db->prepare(
                    'INSERT INTO lenh_gia_cong (so_lenh,ngay_tao,don_hang_id,san_pham_id,so_luong_yc,
                     ngay_bat_dau,ngay_ket_thuc_du_kien,trang_thai,ghi_chu,nguoi_tao)
                     VALUES (?,?,?,?,?,?,?,?,?,?)'
                )->execute([$so_lenh, $ngay_tao, $don_hang_id, $sp_id, $sl_yc, $ngay_bd, $ngay_ht, $trang_thai, $ghi_chu, $user['id']]);
                setFlash('success', "Tạo lệnh gia công <strong>{$so_lenh}</strong> thành công.");
            }
            header('Location: lenh.php'); exit;
        } catch (\Exception $e) {
            $errors[] = $e->getMessage();
        }
    }
}

if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    try {
        $db->prepare('DELETE FROM lenh_gia_cong WHERE id=?')->execute([(int)$_GET['delete']]);
        setFlash('success', 'Đã xoá lệnh gia công.');
    } catch (\PDOException $e) {
        setFlash('error', 'Không thể xoá lệnh đang có tiến độ.');
    }
    header('Location: lenh.php'); exit;
}

if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $editItem = $db->prepare('SELECT * FROM lenh_gia_cong WHERE id=?');
    $editItem->execute([(int)$_GET['edit']]);
    $editItem = $editItem->fetch();
}

$sp_list = $db->query('SELECT id, ma_sp, ten_sp FROM san_pham ORDER BY ma_sp')->fetchAll();
$don_hang_list = $db->query("SELECT id, so_don FROM don_hang WHERE trang_thai != 'huy' ORDER BY so_don DESC")->fetchAll();

$search  = trim($_GET['q'] ?? '');
$trang_thai_filter = $_GET['tt'] ?? '';
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$where_parts = [];
$params = [];
if ($search) { $where_parts[] = '(l.so_lenh LIKE ? OR s.ten_sp LIKE ?)'; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($trang_thai_filter) { $where_parts[] = 'l.trang_thai = ?'; $params[] = $trang_thai_filter; }
$where = $where_parts ? 'WHERE ' . implode(' AND ', $where_parts) : '';

$cntStmt = $db->prepare("SELECT COUNT(*) FROM lenh_gia_cong l LEFT JOIN san_pham s ON s.id=l.san_pham_id $where");
$cntStmt->execute($params);
$total = (int)$cntStmt->fetchColumn();
$pg = paginate($total, $page, $perPage, '');
$dataStmt = $db->prepare(
    "SELECT l.*, s.ten_sp, s.don_vi, d.so_don
     FROM lenh_gia_cong l
     LEFT JOIN san_pham s ON s.id=l.san_pham_id
     LEFT JOIN don_hang d ON d.id=l.don_hang_id
     $where ORDER BY l.created_at DESC
     LIMIT {$perPage} OFFSET {$pg['offset']}"
);
$dataStmt->execute($params);
$items = $dataStmt->fetchAll();

include __DIR__ . '/../../includes/header.php';
echo flashMessage();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h5 class="mb-0 fw-bold"><i class="fas fa-cogs me-2 text-primary"></i>Lệnh gia công</h5>
  <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#formModal">
    <i class="fas fa-plus me-1"></i>Tạo lệnh
  </button>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e) echo "<li>".htmlspecialchars($e)."</li>"; ?></ul></div>
<?php endif; ?>

<form class="row g-2 mb-3">
  <div class="col-auto flex-grow-1">
    <input type="text" name="q" class="form-control form-control-sm" placeholder="Tìm số lệnh, sản phẩm..."
           value="<?= htmlspecialchars($search) ?>">
  </div>
  <div class="col-auto">
    <select name="tt" class="form-select form-select-sm">
      <option value="">Tất cả trạng thái</option>
      <option value="moi" <?= $trang_thai_filter === 'moi' ? 'selected' : '' ?>>Mới</option>
      <option value="dang_sx" <?= $trang_thai_filter === 'dang_sx' ? 'selected' : '' ?>>Đang SX</option>
      <option value="hoan_thanh" <?= $trang_thai_filter === 'hoan_thanh' ? 'selected' : '' ?>>Hoàn thành</option>
      <option value="tam_dung" <?= $trang_thai_filter === 'tam_dung' ? 'selected' : '' ?>>Tạm dừng</option>
      <option value="huy" <?= $trang_thai_filter === 'huy' ? 'selected' : '' ?>>Đã huỷ</option>
    </select>
  </div>
  <div class="col-auto">
    <button class="btn btn-sm btn-secondary"><i class="fas fa-search me-1"></i>Lọc</button>
    <?php if ($search || $trang_thai_filter): ?><a href="lenh.php" class="btn btn-sm btn-outline-secondary">Xoá lọc</a><?php endif; ?>
  </div>
</form>

<div class="card border-0 shadow-sm">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover mb-0 small">
        <thead class="table-light">
          <tr><th>#</th><th>Số lệnh</th><th>Ngày tạo</th><th>Sản phẩm</th><th>Đơn hàng</th>
              <th class="text-end">SL yêu cầu</th><th class="text-end">SL hoàn thành</th>
              <th>Tiến độ</th><th>Trạng thái</th><th>Hạn</th><th class="text-center">Thao tác</th></tr>
        </thead>
        <tbody>
          <?php foreach ($items as $i => $row): ?>
          <?php
            $pct = $row['so_luong_yc'] > 0 ? round($row['so_luong_ht'] / $row['so_luong_yc'] * 100) : 0;
            $barCls = $pct >= 100 ? 'success' : ($pct >= 60 ? 'warning' : 'danger');
          ?>
          <tr>
            <td><?= $pg['offset'] + $i + 1 ?></td>
            <td class="fw-medium"><?= htmlspecialchars($row['so_lenh']) ?></td>
            <td><?= htmlspecialchars($row['ngay_tao']) ?></td>
            <td><?= htmlspecialchars($row['ten_sp'] ?? '—') ?></td>
            <td><?= htmlspecialchars($row['so_don'] ?? '—') ?></td>
            <td class="text-end"><?= number_format((float)$row['so_luong_yc'], 3) ?> <?= htmlspecialchars($row['don_vi'] ?? '') ?></td>
            <td class="text-end"><?= number_format((float)$row['so_luong_ht'], 3) ?></td>
            <td style="min-width:80px">
              <div class="progress" style="height:6px">
                <div class="progress-bar bg-<?= $barCls ?>" style="width:<?= $pct ?>%"></div>
              </div>
              <small class="text-muted"><?= $pct ?>%</small>
            </td>
            <td><?= badgeLenhGC($row['trang_thai']) ?></td>
            <td><?= htmlspecialchars($row['ngay_ket_thuc_du_kien'] ?? '—') ?></td>
            <td class="text-center">
              <a href="?edit=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary py-0 px-1"><i class="fas fa-edit"></i></a>
              <a href="tien_do.php?lenh=<?= $row['id'] ?>" class="btn btn-sm btn-outline-warning py-0 px-1" title="Cập nhật tiến độ"><i class="fas fa-tasks"></i></a>
              <a href="?delete=<?= $row['id'] ?>" class="btn btn-sm btn-outline-danger py-0 px-1"
                 onclick="return confirm('Xoá lệnh gia công này?')"><i class="fas fa-trash"></i></a>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (empty($items)): ?>
          <tr><td colspan="11" class="text-center text-muted py-4">Không có dữ liệu</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Modal tạo/sửa lệnh -->
<div class="modal fade" id="formModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <form method="post" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><?= $editItem ? 'Sửa' : 'Tạo' ?> lệnh gia công</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="action" value="<?= $editItem ? 'edit' : 'add' ?>">
        <input type="hidden" name="id" value="<?= $editItem['id'] ?? '' ?>">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Sản phẩm <span class="text-danger">*</span></label>
            <select name="san_pham_id" class="form-select" required>
              <option value="">-- Chọn sản phẩm --</option>
              <?php foreach ($sp_list as $sp): ?>
              <option value="<?= $sp['id'] ?>" <?= ($editItem['san_pham_id'] ?? 0) == $sp['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($sp['ma_sp'] . ' - ' . $sp['ten_sp']) ?>
              </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Đơn hàng liên quan</label>
            <select name="don_hang_id" class="form-select">
              <option value="">-- Chọn đơn hàng --</option>
              <?php foreach ($don_hang_list as $dh): ?>
              <option value="<?= $dh['id'] ?>" <?= ($editItem['don_hang_id'] ?? 0) == $dh['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($dh['so_don']) ?>
              </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">Ngày tạo <span class="text-danger">*</span></label>
            <input type="date" name="ngay_tao" class="form-control" required
                   value="<?= htmlspecialchars($editItem['ngay_tao'] ?? date('Y-m-d')) ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label">Ngày bắt đầu</label>
            <input type="date" name="ngay_bat_dau" class="form-control"
                   value="<?= htmlspecialchars($editItem['ngay_bat_dau'] ?? '') ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label">Hạn hoàn thành</label>
            <input type="date" name="ngay_ket_thuc_du_kien" class="form-control"
                   value="<?= htmlspecialchars($editItem['ngay_ket_thuc_du_kien'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Số lượng yêu cầu <span class="text-danger">*</span></label>
            <input type="number" name="so_luong_yc" class="form-control" min="0.001" step="0.001" required
                   value="<?= htmlspecialchars($editItem['so_luong_yc'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Trạng thái</label>
            <select name="trang_thai" class="form-select">
              <?php foreach (['moi'=>'Mới','dang_sx'=>'Đang SX','hoan_thanh'=>'Hoàn thành','tam_dung'=>'Tạm dừng','huy'=>'Đã huỷ'] as $val=>$lbl): ?>
              <option value="<?= $val ?>" <?= ($editItem['trang_thai'] ?? 'moi') === $val ? 'selected' : '' ?>><?= $lbl ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-12">
            <label class="form-label">Ghi chú</label>
            <textarea name="ghi_chu" class="form-control" rows="2"><?= htmlspecialchars($editItem['ghi_chu'] ?? '') ?></textarea>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
        <button type="submit" class="btn btn-primary">Lưu</button>
      </div>
    </form>
  </div>
</div>

<?php if ($editItem || !empty($errors)): ?>
<script>document.addEventListener('DOMContentLoaded', () => { new bootstrap.Modal(document.getElementById('formModal')).show(); });</script>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
