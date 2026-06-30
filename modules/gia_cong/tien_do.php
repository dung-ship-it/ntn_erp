<?php
/**
 * Tiến độ gia công
 */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
requireLogin();

$pageTitle = 'Tiến độ gia công';
$db = getDB();
$user = currentUser();

// Lọc theo lệnh cụ thể (từ trang lệnh gia công)
$lenh_id_filter = isset($_GET['lenh']) && is_numeric($_GET['lenh']) ? (int)$_GET['lenh'] : 0;

// Thêm cập nhật tiến độ
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lenh_id = (int)($_POST['lenh_id'] ?? 0);
    $ngay    = $_POST['ngay_cap_nhat'] ?? date('Y-m-d');
    $sl_ht   = (float)($_POST['so_luong_hoan_thanh'] ?? 0);
    $ghi_chu = trim($_POST['ghi_chu'] ?? '');

    if ($lenh_id <= 0) $errors[] = 'Vui lòng chọn lệnh gia công.';
    if ($sl_ht <= 0)   $errors[] = 'Số lượng hoàn thành phải > 0.';

    if (empty($errors)) {
        try {
            $db->beginTransaction();
            $db->prepare(
                'INSERT INTO tien_do_gia_cong (lenh_id, ngay_cap_nhat, so_luong_hoan_thanh, ghi_chu, nguoi_cap_nhat)
                 VALUES (?,?,?,?,?)'
            )->execute([$lenh_id, $ngay, $sl_ht, $ghi_chu, $user['id']]);

            // Cập nhật tổng SL hoàn thành trên lệnh
            $totalHt = $db->prepare('SELECT SUM(so_luong_hoan_thanh) FROM tien_do_gia_cong WHERE lenh_id=?');
            $totalHt->execute([$lenh_id]);
            $sumHt = (float)$totalHt->fetchColumn();

            // Lấy SL yêu cầu
            $slYc = (float)$db->prepare('SELECT so_luong_yc FROM lenh_gia_cong WHERE id=?')
                              ->execute([$lenh_id]) ? 0 : 0;
            $lenhRow = $db->prepare('SELECT so_luong_yc FROM lenh_gia_cong WHERE id=?');
            $lenhRow->execute([$lenh_id]);
            $slYcVal = (float)$lenhRow->fetchColumn();

            $newTT = $sumHt >= $slYcVal ? 'hoan_thanh' : 'dang_sx';
            $db->prepare('UPDATE lenh_gia_cong SET so_luong_ht=?, trang_thai=? WHERE id=?')
               ->execute([$sumHt, $newTT, $lenh_id]);
            $db->commit();
            setFlash('success', 'Cập nhật tiến độ thành công.');
            header('Location: tien_do.php' . ($lenh_id_filter ? "?lenh={$lenh_id_filter}" : ''));
            exit;
        } catch (\Exception $e) {
            $db->rollBack();
            $errors[] = $e->getMessage();
        }
    }
}

// Xóa bản ghi tiến độ
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    try {
        $db->beginTransaction();
        $row = $db->prepare('SELECT lenh_id, so_luong_hoan_thanh FROM tien_do_gia_cong WHERE id=?');
        $row->execute([$delId]);
        $tdRow = $row->fetch();
        $db->prepare('DELETE FROM tien_do_gia_cong WHERE id=?')->execute([$delId]);
        if ($tdRow) {
            $newSum = $db->prepare('SELECT COALESCE(SUM(so_luong_hoan_thanh),0) FROM tien_do_gia_cong WHERE lenh_id=?');
            $newSum->execute([$tdRow['lenh_id']]);
            $sumHt = (float)$newSum->fetchColumn();
            $slYcQ = $db->prepare('SELECT so_luong_yc FROM lenh_gia_cong WHERE id=?');
            $slYcQ->execute([$tdRow['lenh_id']]);
            $slYcVal = (float)$slYcQ->fetchColumn();
            $newTT = $sumHt <= 0 ? 'moi' : ($sumHt >= $slYcVal ? 'hoan_thanh' : 'dang_sx');
            $db->prepare('UPDATE lenh_gia_cong SET so_luong_ht=?, trang_thai=? WHERE id=?')
               ->execute([$sumHt, $newTT, $tdRow['lenh_id']]);
        }
        $db->commit();
        setFlash('success', 'Đã xoá bản ghi tiến độ.');
    } catch (\Exception $e) {
        $db->rollBack();
        setFlash('error', 'Lỗi khi xoá tiến độ.');
    }
    header('Location: tien_do.php' . ($lenh_id_filter ? "?lenh={$lenh_id_filter}" : ''));
    exit;
}

// Danh sách lệnh gia công đang hoạt động
$lenh_list = $db->query(
    "SELECT l.id, l.so_lenh, s.ten_sp, l.so_luong_yc, l.so_luong_ht
     FROM lenh_gia_cong l LEFT JOIN san_pham s ON s.id=l.san_pham_id
     WHERE l.trang_thai IN ('moi','dang_sx') ORDER BY l.so_lenh"
)->fetchAll();

// Danh sách tiến độ
$where = $lenh_id_filter ? 'WHERE t.lenh_id = ?' : '';
$params = $lenh_id_filter ? [$lenh_id_filter] : [];
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 25;
$cntStmt = $db->prepare("SELECT COUNT(*) FROM tien_do_gia_cong t $where");
$cntStmt->execute($params);
$total = (int)$cntStmt->fetchColumn();
$pg = paginate($total, $page, $perPage, '');
$dataStmt = $db->prepare(
    "SELECT t.*, l.so_lenh, s.ten_sp, u.full_name AS ten_nguoi
     FROM tien_do_gia_cong t
     LEFT JOIN lenh_gia_cong l ON l.id=t.lenh_id
     LEFT JOIN san_pham s ON s.id=l.san_pham_id
     LEFT JOIN users u ON u.id=t.nguoi_cap_nhat
     $where ORDER BY t.ngay_cap_nhat DESC, t.created_at DESC
     LIMIT {$perPage} OFFSET {$pg['offset']}"
);
$dataStmt->execute($params);
$items = $dataStmt->fetchAll();

// Lệnh đang lọc
$selectedLenh = null;
if ($lenh_id_filter) {
    $stmtSel = $db->prepare('SELECT l.*, s.ten_sp, s.don_vi FROM lenh_gia_cong l LEFT JOIN san_pham s ON s.id=l.san_pham_id WHERE l.id=?');
    $stmtSel->execute([$lenh_id_filter]);
    $selectedLenh = $stmtSel->fetch();
}

include __DIR__ . '/../../includes/header.php';
echo flashMessage();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h5 class="mb-0 fw-bold"><i class="fas fa-tasks me-2 text-primary"></i>Tiến độ gia công</h5>
  <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#formModal">
    <i class="fas fa-plus me-1"></i>Thêm cập nhật
  </button>
</div>

<?php if ($selectedLenh): ?>
<div class="card border-0 shadow-sm mb-3 border-start border-4 border-warning">
  <div class="card-body py-2">
    <div class="row">
      <div class="col-md-4">
        <small class="text-muted">Lệnh:</small>
        <strong><?= htmlspecialchars($selectedLenh['so_lenh']) ?></strong>
      </div>
      <div class="col-md-4">
        <small class="text-muted">Sản phẩm:</small>
        <strong><?= htmlspecialchars($selectedLenh['ten_sp'] ?? '') ?></strong>
      </div>
      <div class="col-md-4">
        <small class="text-muted">Tiến độ:</small>
        <?php
          $pct = $selectedLenh['so_luong_yc'] > 0
              ? round($selectedLenh['so_luong_ht'] / $selectedLenh['so_luong_yc'] * 100) : 0;
        ?>
        <strong><?= number_format((float)$selectedLenh['so_luong_ht'], 3) ?>
          / <?= number_format((float)$selectedLenh['so_luong_yc'], 3) ?>
          <?= htmlspecialchars($selectedLenh['don_vi'] ?? '') ?> (<?= $pct ?>%)</strong>
        <div class="progress mt-1" style="height:6px">
          <div class="progress-bar bg-<?= $pct >= 100 ? 'success' : ($pct >= 60 ? 'warning' : 'danger') ?>"
               style="width:<?= $pct ?>%"></div>
        </div>
      </div>
    </div>
  </div>
</div>
<a href="tien_do.php" class="btn btn-sm btn-outline-secondary mb-3"><i class="fas fa-arrow-left me-1"></i>Tất cả tiến độ</a>
<?php endif; ?>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e) echo "<li>".htmlspecialchars($e)."</li>"; ?></ul></div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover mb-0 small">
        <thead class="table-light">
          <tr><th>#</th><th>Số lệnh</th><th>Sản phẩm</th><th>Ngày cập nhật</th>
              <th class="text-end">SL hoàn thành</th><th>Ghi chú</th><th>Người cập nhật</th><th class="text-center">Xoá</th></tr>
        </thead>
        <tbody>
          <?php foreach ($items as $i => $row): ?>
          <tr>
            <td><?= $pg['offset'] + $i + 1 ?></td>
            <td><a href="?lenh=<?= $row['lenh_id'] ?>"><?= htmlspecialchars($row['so_lenh']) ?></a></td>
            <td><?= htmlspecialchars($row['ten_sp'] ?? '—') ?></td>
            <td><?= htmlspecialchars($row['ngay_cap_nhat']) ?></td>
            <td class="text-end"><?= number_format((float)$row['so_luong_hoan_thanh'], 3) ?></td>
            <td><?= htmlspecialchars($row['ghi_chu'] ?? '') ?></td>
            <td><?= htmlspecialchars($row['ten_nguoi'] ?? '') ?></td>
            <td class="text-center">
              <a href="?delete=<?= $row['id'] ?>&lenh=<?= $lenh_id_filter ?>"
                 class="btn btn-sm btn-outline-danger py-0 px-1"
                 onclick="return confirm('Xoá bản ghi tiến độ này?')"><i class="fas fa-trash"></i></a>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (empty($items)): ?>
          <tr><td colspan="8" class="text-center text-muted py-4">Không có dữ liệu</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Modal thêm tiến độ -->
<div class="modal fade" id="formModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="post" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Cập nhật tiến độ gia công</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label">Lệnh gia công <span class="text-danger">*</span></label>
          <select name="lenh_id" class="form-select" required>
            <option value="">-- Chọn lệnh --</option>
            <?php foreach ($lenh_list as $l): ?>
            <option value="<?= $l['id'] ?>" <?= $lenh_id_filter === $l['id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($l['so_lenh'] . ' | ' . $l['ten_sp'] . ' (' . number_format((float)$l['so_luong_ht'],1) . '/' . number_format((float)$l['so_luong_yc'],1) . ')') ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Ngày cập nhật <span class="text-danger">*</span></label>
          <input type="date" name="ngay_cap_nhat" class="form-control" value="<?= date('Y-m-d') ?>" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Số lượng hoàn thành <span class="text-danger">*</span></label>
          <input type="number" name="so_luong_hoan_thanh" class="form-control" min="0.001" step="0.001" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Ghi chú</label>
          <textarea name="ghi_chu" class="form-control" rows="2"></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
        <button type="submit" class="btn btn-primary">Lưu</button>
      </div>
    </form>
  </div>
</div>

<?php if (!empty($errors)): ?>
<script>document.addEventListener('DOMContentLoaded', () => { new bootstrap.Modal(document.getElementById('formModal')).show(); });</script>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
