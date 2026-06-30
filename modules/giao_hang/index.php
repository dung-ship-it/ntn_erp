<?php
/**
 * Quản lý Giao hàng
 */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
requireLogin();

$pageTitle = 'Giao hàng';
$db = getDB();
$user = currentUser();

$errors = [];
$editItem = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['add','edit'])) {
    $action      = $_POST['action'];
    $id          = (int)($_POST['id'] ?? 0);
    $ngay_giao   = $_POST['ngay_giao'] ?? date('Y-m-d');
    $kh_id       = (int)($_POST['khach_hang_id'] ?? 0) ?: null;
    $dh_id       = (int)($_POST['don_hang_id'] ?? 0) ?: null;
    $dia_chi     = trim($_POST['dia_chi_giao'] ?? '');
    $nguoi_giao  = trim($_POST['nguoi_giao'] ?? '');
    $phuong_tien = trim($_POST['phuong_tien'] ?? '');
    $trang_thai  = $_POST['trang_thai'] ?? 'cho_giao';
    $ghi_chu     = trim($_POST['ghi_chu'] ?? '');
    $sp_ids      = $_POST['sp_id'] ?? [];
    $so_luongs   = $_POST['so_luong'] ?? [];

    if (empty($errors)) {
        try {
            $db->beginTransaction();
            if ($action === 'edit' && $id > 0) {
                $db->prepare(
                    'UPDATE giao_hang SET ngay_giao=?,khach_hang_id=?,don_hang_id=?,dia_chi_giao=?,
                     nguoi_giao=?,phuong_tien=?,trang_thai=?,ghi_chu=? WHERE id=?'
                )->execute([$ngay_giao,$kh_id,$dh_id,$dia_chi,$nguoi_giao,$phuong_tien,$trang_thai,$ghi_chu,$id]);
                $db->prepare('DELETE FROM chi_tiet_giao_hang WHERE giao_hang_id=?')->execute([$id]);
                setFlash('success', 'Cập nhật phiếu giao hàng thành công.');
            } else {
                $so_phieu = genCode('GH', $db, 'giao_hang', 'so_phieu');
                $db->prepare(
                    'INSERT INTO giao_hang (so_phieu,ngay_giao,khach_hang_id,don_hang_id,dia_chi_giao,nguoi_giao,phuong_tien,trang_thai,ghi_chu,nguoi_tao)
                     VALUES (?,?,?,?,?,?,?,?,?,?)'
                )->execute([$so_phieu,$ngay_giao,$kh_id,$dh_id,$dia_chi,$nguoi_giao,$phuong_tien,$trang_thai,$ghi_chu,$user['id']]);
                $id = $db->lastInsertId();
                setFlash('success', "Tạo phiếu giao hàng <strong>{$so_phieu}</strong> thành công.");
            }
            $stmtDt = $db->prepare('INSERT INTO chi_tiet_giao_hang (giao_hang_id, san_pham_id, so_luong) VALUES (?,?,?)');
            foreach ($sp_ids as $k => $vid) {
                if ($vid && ($so_luongs[$k] ?? 0) > 0) {
                    $stmtDt->execute([$id, (int)$vid, (float)$so_luongs[$k]]);
                }
            }
            $db->commit();
            header('Location: index.php'); exit;
        } catch (\Exception $e) {
            $db->rollBack();
            $errors[] = $e->getMessage();
        }
    }
}

if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $db->prepare('DELETE FROM giao_hang WHERE id=?')->execute([(int)$_GET['delete']]);
    setFlash('success', 'Đã xoá phiếu giao hàng.');
    header('Location: index.php'); exit;
}

if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $editItem = $db->prepare('SELECT * FROM giao_hang WHERE id=?');
    $editItem->execute([(int)$_GET['edit']]);
    $editItem = $editItem->fetch();
    if ($editItem) {
        $editChiTiet = $db->prepare('SELECT * FROM chi_tiet_giao_hang WHERE giao_hang_id=?');
        $editChiTiet->execute([$editItem['id']]);
        $editChiTiet = $editChiTiet->fetchAll();
    }
}

// Lists
$kh_list = $db->query('SELECT id, ma_kh, ten_kh FROM khach_hang ORDER BY ten_kh')->fetchAll();
$dh_list = $db->query("SELECT id, so_don FROM don_hang WHERE trang_thai != 'huy' ORDER BY so_don DESC")->fetchAll();
$sp_list = $db->query('SELECT id, ma_sp, ten_sp, don_vi FROM san_pham ORDER BY ma_sp')->fetchAll();

$search = trim($_GET['q'] ?? '');
$tt_filter = $_GET['tt'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$wp = []; $params = [];
if ($search) { $wp[] = '(g.so_phieu LIKE ? OR k.ten_kh LIKE ?)'; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($tt_filter) { $wp[] = 'g.trang_thai = ?'; $params[] = $tt_filter; }
$where = $wp ? 'WHERE ' . implode(' AND ', $wp) : '';
$cntStmt = $db->prepare("SELECT COUNT(*) FROM giao_hang g LEFT JOIN khach_hang k ON k.id=g.khach_hang_id $where");
$cntStmt->execute($params);
$total = (int)$cntStmt->fetchColumn();
$pg = paginate($total, $page, $perPage, '');
$dataStmt = $db->prepare(
    "SELECT g.*, k.ten_kh, d.so_don
     FROM giao_hang g
     LEFT JOIN khach_hang k ON k.id=g.khach_hang_id
     LEFT JOIN don_hang d ON d.id=g.don_hang_id
     $where ORDER BY g.created_at DESC
     LIMIT {$perPage} OFFSET {$pg['offset']}"
);
$dataStmt->execute($params);
$items = $dataStmt->fetchAll();

$viewPhieu = null; $viewChiTiet = [];
if (isset($_GET['view']) && is_numeric($_GET['view'])) {
    $viewPhieu = $db->prepare(
        'SELECT g.*, k.ten_kh, d.so_don FROM giao_hang g
         LEFT JOIN khach_hang k ON k.id=g.khach_hang_id
         LEFT JOIN don_hang d ON d.id=g.don_hang_id
         WHERE g.id=?'
    );
    $viewPhieu->execute([(int)$_GET['view']]);
    $viewPhieu = $viewPhieu->fetch();
    if ($viewPhieu) {
        $viewChiTiet = $db->prepare(
            'SELECT ct.*, s.ma_sp, s.ten_sp, s.don_vi FROM chi_tiet_giao_hang ct LEFT JOIN san_pham s ON s.id=ct.san_pham_id WHERE ct.giao_hang_id=?'
        );
        $viewChiTiet->execute([(int)$_GET['view']]);
        $viewChiTiet = $viewChiTiet->fetchAll();
    }
}

include __DIR__ . '/../../includes/header.php';
echo flashMessage();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h5 class="mb-0 fw-bold"><i class="fas fa-shipping-fast me-2 text-primary"></i>Giao hàng</h5>
  <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#formModal">
    <i class="fas fa-plus me-1"></i>Tạo phiếu giao
  </button>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e) echo "<li>".htmlspecialchars($e)."</li>"; ?></ul></div>
<?php endif; ?>

<form class="row g-2 mb-3">
  <div class="col-auto flex-grow-1">
    <input type="text" name="q" class="form-control form-control-sm" placeholder="Tìm số phiếu, khách hàng..."
           value="<?= htmlspecialchars($search) ?>">
  </div>
  <div class="col-auto">
    <select name="tt" class="form-select form-select-sm">
      <option value="">Tất cả trạng thái</option>
      <option value="cho_giao" <?= $tt_filter === 'cho_giao' ? 'selected' : '' ?>>Chờ giao</option>
      <option value="dang_giao" <?= $tt_filter === 'dang_giao' ? 'selected' : '' ?>>Đang giao</option>
      <option value="da_giao" <?= $tt_filter === 'da_giao' ? 'selected' : '' ?>>Đã giao</option>
      <option value="that_bai" <?= $tt_filter === 'that_bai' ? 'selected' : '' ?>>Thất bại</option>
    </select>
  </div>
  <div class="col-auto">
    <button class="btn btn-sm btn-secondary"><i class="fas fa-search me-1"></i>Lọc</button>
    <?php if ($search || $tt_filter): ?><a href="index.php" class="btn btn-sm btn-outline-secondary">Xoá lọc</a><?php endif; ?>
  </div>
</form>

<div class="card border-0 shadow-sm">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover mb-0 small">
        <thead class="table-light">
          <tr><th>#</th><th>Số phiếu</th><th>Ngày giao</th><th>Khách hàng</th><th>Đơn hàng</th>
              <th>Địa chỉ giao</th><th>Người giao</th><th>Trạng thái</th><th class="text-center">Thao tác</th></tr>
        </thead>
        <tbody>
          <?php foreach ($items as $i => $row): ?>
          <tr>
            <td><?= $pg['offset'] + $i + 1 ?></td>
            <td class="fw-medium"><?= htmlspecialchars($row['so_phieu']) ?></td>
            <td><?= htmlspecialchars($row['ngay_giao']) ?></td>
            <td><?= htmlspecialchars($row['ten_kh'] ?? '—') ?></td>
            <td><?= htmlspecialchars($row['so_don'] ?? '—') ?></td>
            <td><?= htmlspecialchars($row['dia_chi_giao'] ?? '') ?></td>
            <td><?= htmlspecialchars($row['nguoi_giao'] ?? '') ?></td>
            <td><?= badgeGiaoHang($row['trang_thai']) ?></td>
            <td class="text-center">
              <a href="?view=<?= $row['id'] ?>" class="btn btn-sm btn-outline-info py-0 px-1"><i class="fas fa-eye"></i></a>
              <a href="?edit=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary py-0 px-1"><i class="fas fa-edit"></i></a>
              <a href="?delete=<?= $row['id'] ?>" class="btn btn-sm btn-outline-danger py-0 px-1"
                 onclick="return confirm('Xoá phiếu giao hàng này?')"><i class="fas fa-trash"></i></a>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (empty($items)): ?>
          <tr><td colspan="9" class="text-center text-muted py-4">Không có dữ liệu</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Modal tạo/sửa -->
<div class="modal fade" id="formModal" tabindex="-1" data-bs-backdrop="static">
  <div class="modal-dialog modal-xl">
    <form method="post" class="modal-content">
      <input type="hidden" name="action" value="<?= $editItem ? 'edit' : 'add' ?>">
      <input type="hidden" name="id" value="<?= $editItem['id'] ?? '' ?>">
      <div class="modal-header">
        <h5 class="modal-title"><?= $editItem ? 'Sửa' : 'Tạo' ?> phiếu giao hàng</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="row g-3 mb-3">
          <div class="col-md-3">
            <label class="form-label">Ngày giao</label>
            <input type="date" name="ngay_giao" class="form-control" value="<?= htmlspecialchars($editItem['ngay_giao'] ?? date('Y-m-d')) ?>">
          </div>
          <div class="col-md-3">
            <label class="form-label">Khách hàng</label>
            <select name="khach_hang_id" class="form-select">
              <option value="">-- Chọn KH --</option>
              <?php foreach ($kh_list as $kh): ?>
              <option value="<?= $kh['id'] ?>" <?= ($editItem['khach_hang_id'] ?? 0) == $kh['id'] ? 'selected' : '' ?>><?= htmlspecialchars($kh['ten_kh']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Đơn hàng</label>
            <select name="don_hang_id" class="form-select">
              <option value="">-- Chọn ĐH --</option>
              <?php foreach ($dh_list as $dh): ?>
              <option value="<?= $dh['id'] ?>" <?= ($editItem['don_hang_id'] ?? 0) == $dh['id'] ? 'selected' : '' ?>><?= htmlspecialchars($dh['so_don']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Trạng thái</label>
            <select name="trang_thai" class="form-select">
              <?php foreach (['cho_giao'=>'Chờ giao','dang_giao'=>'Đang giao','da_giao'=>'Đã giao','that_bai'=>'Thất bại'] as $v=>$l): ?>
              <option value="<?= $v ?>" <?= ($editItem['trang_thai'] ?? 'cho_giao') === $v ? 'selected' : '' ?>><?= $l ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">Người giao</label>
            <input type="text" name="nguoi_giao" class="form-control" value="<?= htmlspecialchars($editItem['nguoi_giao'] ?? '') ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label">Phương tiện</label>
            <input type="text" name="phuong_tien" class="form-control" value="<?= htmlspecialchars($editItem['phuong_tien'] ?? '') ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label">Địa chỉ giao</label>
            <input type="text" name="dia_chi_giao" class="form-control" value="<?= htmlspecialchars($editItem['dia_chi_giao'] ?? '') ?>">
          </div>
          <div class="col-12">
            <label class="form-label">Ghi chú</label>
            <textarea name="ghi_chu" class="form-control" rows="1"><?= htmlspecialchars($editItem['ghi_chu'] ?? '') ?></textarea>
          </div>
        </div>
        <div class="d-flex justify-content-between mb-2">
          <strong>Danh sách hàng giao</strong>
          <button type="button" class="btn btn-sm btn-success" id="btnAddGH"><i class="fas fa-plus me-1"></i>Thêm dòng</button>
        </div>
        <table class="table table-bordered small">
          <thead class="table-light">
            <tr><th style="width:60%">Sản phẩm</th><th>Số lượng</th><th>ĐVT</th><th></th></tr>
          </thead>
          <tbody id="ghBody">
            <?php
            $editCTGH = isset($editChiTiet) ? $editChiTiet : [null];
            foreach ($editCTGH as $idx => $ct):
            ?>
            <tr class="gh-row">
              <td>
                <select name="sp_id[]" class="form-select form-select-sm">
                  <option value="">-- Chọn SP --</option>
                  <?php foreach ($sp_list as $sp): ?>
                  <option value="<?= $sp['id'] ?>" data-dv="<?= htmlspecialchars($sp['don_vi']) ?>"
                          <?= ($ct && $ct['san_pham_id'] == $sp['id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($sp['ma_sp'] . ' - ' . $sp['ten_sp']) ?>
                  </option>
                  <?php endforeach; ?>
                </select>
              </td>
              <td><input type="number" name="so_luong[]" class="form-control form-control-sm" min="0" step="0.001"
                         value="<?= htmlspecialchars($ct['so_luong'] ?? '') ?>"></td>
              <td><input type="text" name="dv_gh[]" class="form-control form-control-sm" readonly
                         value="<?= htmlspecialchars($ct ? ($sp_list[array_search($ct['san_pham_id'], array_column($sp_list,'id'))]['don_vi'] ?? '') : '') ?>"></td>
              <td class="text-center">
                <button type="button" class="btn btn-sm btn-outline-danger py-0 px-1 btn-remove-row"><i class="fas fa-times"></i></button>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Lưu</button>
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
        <h5 class="modal-title">Phiếu giao: <?= htmlspecialchars($viewPhieu['so_phieu']) ?></h5>
        <a href="index.php" class="btn-close"></a>
      </div>
      <div class="modal-body">
        <div class="row mb-3 small">
          <div class="col-4"><strong>Ngày giao:</strong> <?= htmlspecialchars($viewPhieu['ngay_giao']) ?></div>
          <div class="col-4"><strong>Khách hàng:</strong> <?= htmlspecialchars($viewPhieu['ten_kh'] ?? '—') ?></div>
          <div class="col-4"><strong>Trạng thái:</strong> <?= badgeGiaoHang($viewPhieu['trang_thai']) ?></div>
          <div class="col-4 mt-2"><strong>Người giao:</strong> <?= htmlspecialchars($viewPhieu['nguoi_giao'] ?? '—') ?></div>
          <div class="col-4 mt-2"><strong>Phương tiện:</strong> <?= htmlspecialchars($viewPhieu['phuong_tien'] ?? '—') ?></div>
          <div class="col-4 mt-2"><strong>Đơn hàng:</strong> <?= htmlspecialchars($viewPhieu['so_don'] ?? '—') ?></div>
          <div class="col-12 mt-2"><strong>Địa chỉ:</strong> <?= htmlspecialchars($viewPhieu['dia_chi_giao'] ?? '') ?></div>
        </div>
        <table class="table table-bordered small">
          <thead class="table-light"><tr><th>#</th><th>Mã SP</th><th>Tên SP</th><th>ĐVT</th><th class="text-end">Số lượng</th></tr></thead>
          <tbody>
            <?php foreach ($viewChiTiet as $i => $ct): ?>
            <tr>
              <td><?= $i+1 ?></td><td><?= htmlspecialchars($ct['ma_sp']) ?></td>
              <td><?= htmlspecialchars($ct['ten_sp']) ?></td><td><?= htmlspecialchars($ct['don_vi']) ?></td>
              <td class="text-end"><?= number_format((float)$ct['so_luong'], 3) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="modal-footer"><a href="index.php" class="btn btn-secondary">Đóng</a></div>
    </div>
  </div>
</div>
<div class="modal-backdrop fade show"></div>
<?php endif; ?>

<?php if ($editItem || !empty($errors)): ?>
<script>document.addEventListener('DOMContentLoaded', () => { new bootstrap.Modal(document.getElementById('formModal')).show(); });</script>
<?php endif; ?>

<script>
document.getElementById('ghBody').addEventListener('change', e => {
  const row = e.target.closest('.gh-row');
  if (row && e.target.matches('select')) {
    row.querySelector('[name="dv_gh[]"]').value = e.target.selectedOptions[0]?.dataset.dv || '';
  }
});
document.getElementById('btnAddGH').addEventListener('click', () => {
  const tbody = document.getElementById('ghBody');
  const clone = tbody.querySelector('.gh-row').cloneNode(true);
  clone.querySelectorAll('input').forEach(i => i.value = '');
  clone.querySelector('select').value = '';
  tbody.appendChild(clone);
});
document.getElementById('ghBody').addEventListener('click', e => {
  if (e.target.closest('.btn-remove-row')) {
    const rows = document.querySelectorAll('.gh-row');
    if (rows.length > 1) e.target.closest('.gh-row').remove();
  }
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
