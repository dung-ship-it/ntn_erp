<?php
/**
 * Xuất kho thành phẩm
 */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
requireLogin();

$pageTitle = 'Xuất kho thành phẩm';
$db = getDB();
$user = currentUser();

// Tạo phiếu xuất
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
    $ngay_xuat  = $_POST['ngay_xuat'] ?? date('Y-m-d');
    $don_hang_id = (int)($_POST['don_hang_id'] ?? 0) ?: null;
    $ghi_chu    = trim($_POST['ghi_chu'] ?? '');
    $sp_ids     = $_POST['sp_id'] ?? [];
    $so_luongs  = $_POST['so_luong'] ?? [];
    $errors     = [];

    if (empty($sp_ids)) $errors[] = 'Vui lòng thêm ít nhất 1 sản phẩm.';

    if (empty($errors)) {
        try {
            $db->beginTransaction();
            $so_phieu = genCode('XT', $db, 'phieu_xuat_tp', 'so_phieu');
            $stmt = $db->prepare(
                'INSERT INTO phieu_xuat_tp (so_phieu, ngay_xuat, don_hang_id, ghi_chu, nguoi_tao)
                 VALUES (?,?,?,?,?)'
            );
            $stmt->execute([$so_phieu, $ngay_xuat, $don_hang_id, $ghi_chu, $user['id']]);
            $phieu_id = $db->lastInsertId();

            $stmtDt  = $db->prepare('INSERT INTO chi_tiet_xuat_tp (phieu_xuat_id, san_pham_id, so_luong, ghi_chu) VALUES (?,?,?,?)');
            $stmtUpd = $db->prepare('UPDATE san_pham SET ton_kho = ton_kho - ? WHERE id=?');
            foreach ($sp_ids as $k => $vid) {
                $sl = (float)($so_luongs[$k] ?? 0);
                $gcdt = trim($_POST['ghi_chu_dt'][$k] ?? '');
                $stmtDt->execute([$phieu_id, (int)$vid, $sl, $gcdt]);
                $stmtUpd->execute([$sl, (int)$vid]);
            }
            $db->commit();
            setFlash('success', "Tạo phiếu xuất <strong>{$so_phieu}</strong> thành công.");
            header('Location: xuat_kho.php'); exit;
        } catch (\Exception $e) {
            $db->rollBack();
            $errors[] = 'Lỗi: ' . $e->getMessage();
        }
    }
}

// Xóa phiếu xuất
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    try {
        $db->beginTransaction();
        $dts = $db->prepare('SELECT san_pham_id, so_luong FROM chi_tiet_xuat_tp WHERE phieu_xuat_id=?');
        $dts->execute([$delId]);
        $stmtUpd = $db->prepare('UPDATE san_pham SET ton_kho = ton_kho + ? WHERE id=?');
        foreach ($dts->fetchAll() as $dt) {
            $stmtUpd->execute([$dt['so_luong'], $dt['san_pham_id']]);
        }
        $db->prepare('DELETE FROM phieu_xuat_tp WHERE id=?')->execute([$delId]);
        $db->commit();
        setFlash('success', 'Đã xoá phiếu xuất.');
    } catch (\Exception $e) {
        $db->rollBack();
        setFlash('error', 'Không thể xoá phiếu xuất.');
    }
    header('Location: xuat_kho.php'); exit;
}

$sp_list   = $db->query('SELECT id, ma_sp, ten_sp, don_vi, ton_kho FROM san_pham ORDER BY ma_sp')->fetchAll();
$don_hang_list = $db->query("SELECT id, so_don FROM don_hang WHERE trang_thai != 'huy' ORDER BY so_don")->fetchAll();

$search  = trim($_GET['q'] ?? '');
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$where = $search ? 'WHERE p.so_phieu LIKE ?' : '';
$params = $search ? ["%$search%"] : [];
$cntStmt = $db->prepare("SELECT COUNT(*) FROM phieu_xuat_tp p $where");
$cntStmt->execute($params);
$total = (int)$cntStmt->fetchColumn();
$pg = paginate($total, $page, $perPage, '');
$dataStmt = $db->prepare(
    "SELECT p.*, d.so_don, u.full_name AS ten_ngt
     FROM phieu_xuat_tp p
     LEFT JOIN don_hang d ON d.id=p.don_hang_id
     LEFT JOIN users u ON u.id=p.nguoi_tao
     $where ORDER BY p.created_at DESC
     LIMIT {$perPage} OFFSET {$pg['offset']}"
);
$dataStmt->execute($params);
$phieu_list = $dataStmt->fetchAll();

$viewPhieu = null; $viewChiTiet = [];
if (isset($_GET['view']) && is_numeric($_GET['view'])) {
    $viewPhieu = $db->prepare('SELECT p.*, d.so_don FROM phieu_xuat_tp p LEFT JOIN don_hang d ON d.id=p.don_hang_id WHERE p.id=?');
    $viewPhieu->execute([(int)$_GET['view']]);
    $viewPhieu = $viewPhieu->fetch();
    if ($viewPhieu) {
        $viewChiTiet = $db->prepare(
            'SELECT ct.*, s.ma_sp, s.ten_sp, s.don_vi FROM chi_tiet_xuat_tp ct LEFT JOIN san_pham s ON s.id=ct.san_pham_id WHERE ct.phieu_xuat_id=?'
        );
        $viewChiTiet->execute([(int)$_GET['view']]);
        $viewChiTiet = $viewChiTiet->fetchAll();
    }
}

include __DIR__ . '/../../includes/header.php';
echo flashMessage();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h5 class="mb-0 fw-bold"><i class="fas fa-dolly me-2 text-primary"></i>Xuất kho Thành phẩm</h5>
  <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#formModal">
    <i class="fas fa-plus me-1"></i>Tạo phiếu xuất
  </button>
</div>

<?php if (!empty($errors ?? [])): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e) echo "<li>".htmlspecialchars($e)."</li>"; ?></ul></div>
<?php endif; ?>

<form class="row g-2 mb-3">
  <div class="col-auto flex-grow-1">
    <input type="text" name="q" class="form-control form-control-sm" placeholder="Tìm theo số phiếu..."
           value="<?= htmlspecialchars($search) ?>">
  </div>
  <div class="col-auto">
    <button class="btn btn-sm btn-secondary"><i class="fas fa-search me-1"></i>Tìm</button>
    <?php if ($search): ?><a href="xuat_kho.php" class="btn btn-sm btn-outline-secondary">Xoá lọc</a><?php endif; ?>
  </div>
</form>

<div class="card border-0 shadow-sm">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover mb-0 small">
        <thead class="table-light">
          <tr><th>#</th><th>Số phiếu</th><th>Ngày xuất</th><th>Đơn hàng</th><th>Người tạo</th><th>Ghi chú</th><th class="text-center">Thao tác</th></tr>
        </thead>
        <tbody>
          <?php foreach ($phieu_list as $i => $row): ?>
          <tr>
            <td><?= $pg['offset'] + $i + 1 ?></td>
            <td class="fw-medium"><?= htmlspecialchars($row['so_phieu']) ?></td>
            <td><?= htmlspecialchars($row['ngay_xuat']) ?></td>
            <td><?= htmlspecialchars($row['so_don'] ?? '—') ?></td>
            <td><?= htmlspecialchars($row['ten_ngt'] ?? '') ?></td>
            <td><?= htmlspecialchars($row['ghi_chu'] ?? '') ?></td>
            <td class="text-center">
              <a href="?view=<?= $row['id'] ?>" class="btn btn-sm btn-outline-info py-0 px-1"><i class="fas fa-eye"></i></a>
              <a href="?delete=<?= $row['id'] ?>" class="btn btn-sm btn-outline-danger py-0 px-1"
                 onclick="return confirm('Xoá phiếu xuất này? Tồn kho sẽ được hoàn lại.')"><i class="fas fa-trash"></i></a>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (empty($phieu_list)): ?>
          <tr><td colspan="7" class="text-center text-muted py-4">Không có dữ liệu</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Modal tạo phiếu xuất -->
<div class="modal fade" id="formModal" tabindex="-1" data-bs-backdrop="static">
  <div class="modal-dialog modal-xl">
    <form method="post" class="modal-content">
      <input type="hidden" name="action" value="create">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Tạo phiếu xuất thành phẩm</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="row g-3 mb-3">
          <div class="col-md-4">
            <label class="form-label">Ngày xuất <span class="text-danger">*</span></label>
            <input type="date" name="ngay_xuat" class="form-control" value="<?= date('Y-m-d') ?>" required>
          </div>
          <div class="col-md-4">
            <label class="form-label">Đơn hàng liên quan</label>
            <select name="don_hang_id" class="form-select">
              <option value="">-- Chọn đơn hàng --</option>
              <?php foreach ($don_hang_list as $dh): ?>
              <option value="<?= $dh['id'] ?>"><?= htmlspecialchars($dh['so_don']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">Ghi chú</label>
            <input type="text" name="ghi_chu" class="form-control" placeholder="Ghi chú phiếu xuất">
          </div>
        </div>
        <div class="d-flex justify-content-between mb-2">
          <strong>Danh sách sản phẩm xuất</strong>
          <button type="button" class="btn btn-sm btn-success" id="btnAddRowSP"><i class="fas fa-plus me-1"></i>Thêm dòng</button>
        </div>
        <table class="table table-bordered small">
          <thead class="table-light">
            <tr><th style="width:50%">Sản phẩm</th><th>Số lượng</th><th>ĐVT</th><th>Tồn kho</th><th></th></tr>
          </thead>
          <tbody id="spBody">
            <tr class="sp-row">
              <td>
                <select name="sp_id[]" class="form-select form-select-sm sp-select" required>
                  <option value="">-- Chọn SP --</option>
                  <?php foreach ($sp_list as $sp): ?>
                  <option value="<?= $sp['id'] ?>" data-dv="<?= htmlspecialchars($sp['don_vi']) ?>" data-ton="<?= $sp['ton_kho'] ?>">
                    <?= htmlspecialchars($sp['ma_sp'] . ' - ' . $sp['ten_sp']) ?>
                  </option>
                  <?php endforeach; ?>
                </select>
              </td>
              <td><input type="number" name="so_luong[]" class="form-control form-control-sm" min="0.001" step="0.001" required></td>
              <td><input type="text" name="don_vi_xt[]" class="form-control form-control-sm" readonly></td>
              <td><input type="text" name="ton_kho_xt[]" class="form-control form-control-sm" readonly></td>
              <td class="text-center">
                <button type="button" class="btn btn-sm btn-outline-danger py-0 px-1 btn-remove-row"><i class="fas fa-times"></i></button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Lưu phiếu</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal xem -->
<?php if ($viewPhieu): ?>
<div class="modal fade show" id="viewModal" tabindex="-1" style="display:block" aria-modal="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Phiếu xuất: <?= htmlspecialchars($viewPhieu['so_phieu']) ?></h5>
        <a href="xuat_kho.php" class="btn-close"></a>
      </div>
      <div class="modal-body">
        <div class="row mb-3">
          <div class="col-6"><strong>Ngày xuất:</strong> <?= htmlspecialchars($viewPhieu['ngay_xuat']) ?></div>
          <div class="col-6"><strong>Đơn hàng:</strong> <?= htmlspecialchars($viewPhieu['so_don'] ?? '—') ?></div>
          <div class="col-12 mt-2"><strong>Ghi chú:</strong> <?= htmlspecialchars($viewPhieu['ghi_chu'] ?? '') ?></div>
        </div>
        <table class="table table-bordered small">
          <thead class="table-light">
            <tr><th>#</th><th>Mã SP</th><th>Tên SP</th><th>ĐVT</th><th class="text-end">Số lượng</th></tr>
          </thead>
          <tbody>
            <?php foreach ($viewChiTiet as $i => $ct): ?>
            <tr>
              <td><?= $i+1 ?></td>
              <td><?= htmlspecialchars($ct['ma_sp']) ?></td>
              <td><?= htmlspecialchars($ct['ten_sp']) ?></td>
              <td><?= htmlspecialchars($ct['don_vi']) ?></td>
              <td class="text-end"><?= number_format((float)$ct['so_luong'], 3) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="modal-footer"><a href="xuat_kho.php" class="btn btn-secondary">Đóng</a></div>
    </div>
  </div>
</div>
<div class="modal-backdrop fade show"></div>
<?php endif; ?>

<script>
document.getElementById('spBody').addEventListener('change', e => {
  const row = e.target.closest('.sp-row');
  if (!row) return;
  if (e.target.classList.contains('sp-select')) {
    const opt = e.target.selectedOptions[0];
    row.querySelector('[name="don_vi_xt[]"]').value = opt.dataset.dv || '';
    row.querySelector('[name="ton_kho_xt[]"]').value = opt.dataset.ton || '';
  }
});
document.getElementById('btnAddRowSP').addEventListener('click', () => {
  const tbody = document.getElementById('spBody');
  const clone = tbody.querySelector('.sp-row').cloneNode(true);
  clone.querySelectorAll('input').forEach(i => i.value = '');
  clone.querySelector('select').value = '';
  tbody.appendChild(clone);
});
document.getElementById('spBody').addEventListener('click', e => {
  if (e.target.closest('.btn-remove-row')) {
    const rows = document.querySelectorAll('.sp-row');
    if (rows.length > 1) e.target.closest('.sp-row').remove();
  }
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
