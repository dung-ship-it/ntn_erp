<?php
/**
 * Quản lý Hoá đơn
 */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
requireLogin();

$pageTitle = 'Hoá đơn';
$db = getDB();
$user = currentUser();

$errors = [];
$editItem = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['add','edit'])) {
    $action    = $_POST['action'];
    $id        = (int)($_POST['id'] ?? 0);
    $ngay_hd   = $_POST['ngay_hd'] ?? date('Y-m-d');
    $kh_id     = (int)($_POST['khach_hang_id'] ?? 0) ?: null;
    $dh_id     = (int)($_POST['don_hang_id'] ?? 0) ?: null;
    $han_tt    = $_POST['han_thanh_toan'] ?: null;
    $trang_thai_tt = $_POST['trang_thai_tt'] ?? 'chua_tt';
    $tien_da_tt    = (float)($_POST['tien_da_tt'] ?? 0);
    $ghi_chu   = trim($_POST['ghi_chu'] ?? '');
    $sp_ids    = $_POST['sp_id'] ?? [];
    $so_luongs = $_POST['so_luong'] ?? [];
    $don_gias  = $_POST['don_gia'] ?? [];

    if (empty($errors)) {
        try {
            $db->beginTransaction();
            $tong_tien = 0;
            foreach ($sp_ids as $k => $vid) {
                $tong_tien += (float)($so_luongs[$k] ?? 0) * (float)($don_gias[$k] ?? 0);
            }
            if ($action === 'edit' && $id > 0) {
                $db->prepare(
                    'UPDATE hoa_don SET ngay_hd=?,khach_hang_id=?,don_hang_id=?,tong_tien=?,tien_da_tt=?,
                     trang_thai_tt=?,han_thanh_toan=?,ghi_chu=? WHERE id=?'
                )->execute([$ngay_hd,$kh_id,$dh_id,$tong_tien,$tien_da_tt,$trang_thai_tt,$han_tt,$ghi_chu,$id]);
                $db->prepare('DELETE FROM chi_tiet_hoa_don WHERE hoa_don_id=?')->execute([$id]);
                setFlash('success', 'Cập nhật hoá đơn thành công.');
            } else {
                $so_hd = genCode('HD', $db, 'hoa_don', 'so_hd');
                $db->prepare(
                    'INSERT INTO hoa_don (so_hd,ngay_hd,khach_hang_id,don_hang_id,tong_tien,tien_da_tt,trang_thai_tt,han_thanh_toan,ghi_chu,nguoi_tao)
                     VALUES (?,?,?,?,?,?,?,?,?,?)'
                )->execute([$so_hd,$ngay_hd,$kh_id,$dh_id,$tong_tien,$tien_da_tt,$trang_thai_tt,$han_tt,$ghi_chu,$user['id']]);
                $id = $db->lastInsertId();
                setFlash('success', "Tạo hoá đơn <strong>{$so_hd}</strong> thành công.");
            }
            $stmtDt = $db->prepare('INSERT INTO chi_tiet_hoa_don (hoa_don_id,san_pham_id,so_luong,don_gia,thanh_tien) VALUES (?,?,?,?,?)');
            foreach ($sp_ids as $k => $vid) {
                if ($vid) {
                    $sl = (float)($so_luongs[$k] ?? 0);
                    $dg = (float)($don_gias[$k] ?? 0);
                    $stmtDt->execute([$id,(int)$vid,$sl,$dg,$sl*$dg]);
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
    $db->prepare('DELETE FROM hoa_don WHERE id=?')->execute([(int)$_GET['delete']]);
    setFlash('success', 'Đã xoá hoá đơn.');
    header('Location: index.php'); exit;
}

if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $editItem = $db->prepare('SELECT * FROM hoa_don WHERE id=?');
    $editItem->execute([(int)$_GET['edit']]);
    $editItem = $editItem->fetch();
    if ($editItem) {
        $editChiTiet = $db->prepare('SELECT * FROM chi_tiet_hoa_don WHERE hoa_don_id=?');
        $editChiTiet->execute([$editItem['id']]);
        $editChiTiet = $editChiTiet->fetchAll();
    }
}

// Lists
$kh_list = $db->query('SELECT id, ma_kh, ten_kh FROM khach_hang ORDER BY ten_kh')->fetchAll();
$dh_list = $db->query("SELECT id, so_don FROM don_hang WHERE trang_thai != 'huy' ORDER BY so_don DESC")->fetchAll();
$sp_list = $db->query('SELECT id, ma_sp, ten_sp, don_vi, don_gia_ban FROM san_pham ORDER BY ma_sp')->fetchAll();

$search   = trim($_GET['q'] ?? '');
$tt_filter = $_GET['tt'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$wp = []; $params = [];
if ($search) { $wp[] = '(h.so_hd LIKE ? OR k.ten_kh LIKE ?)'; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($tt_filter) { $wp[] = 'h.trang_thai_tt = ?'; $params[] = $tt_filter; }
$where = $wp ? 'WHERE ' . implode(' AND ', $wp) : '';
$cntStmt = $db->prepare("SELECT COUNT(*) FROM hoa_don h LEFT JOIN khach_hang k ON k.id=h.khach_hang_id $where");
$cntStmt->execute($params);
$total = (int)$cntStmt->fetchColumn();
$pg = paginate($total, $page, $perPage, '');
$dataStmt = $db->prepare(
    "SELECT h.*, k.ten_kh, d.so_don
     FROM hoa_don h
     LEFT JOIN khach_hang k ON k.id=h.khach_hang_id
     LEFT JOIN don_hang d ON d.id=h.don_hang_id
     $where ORDER BY h.created_at DESC
     LIMIT {$perPage} OFFSET {$pg['offset']}"
);
$dataStmt->execute($params);
$items = $dataStmt->fetchAll();

$viewHD = null; $viewChiTiet = [];
if (isset($_GET['view']) && is_numeric($_GET['view'])) {
    $viewHD = $db->prepare(
        'SELECT h.*, k.ten_kh, k.dia_chi, d.so_don FROM hoa_don h
         LEFT JOIN khach_hang k ON k.id=h.khach_hang_id
         LEFT JOIN don_hang d ON d.id=h.don_hang_id
         WHERE h.id=?'
    );
    $viewHD->execute([(int)$_GET['view']]);
    $viewHD = $viewHD->fetch();
    if ($viewHD) {
        $viewChiTiet = $db->prepare(
            'SELECT ct.*, s.ma_sp, s.ten_sp, s.don_vi FROM chi_tiet_hoa_don ct LEFT JOIN san_pham s ON s.id=ct.san_pham_id WHERE ct.hoa_don_id=?'
        );
        $viewChiTiet->execute([(int)$_GET['view']]);
        $viewChiTiet = $viewChiTiet->fetchAll();
    }
}

include __DIR__ . '/../../includes/header.php';
echo flashMessage();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h5 class="mb-0 fw-bold"><i class="fas fa-file-invoice-dollar me-2 text-primary"></i>Hoá đơn</h5>
  <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#formModal">
    <i class="fas fa-plus me-1"></i>Tạo hoá đơn
  </button>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e) echo "<li>".htmlspecialchars($e)."</li>"; ?></ul></div>
<?php endif; ?>

<form class="row g-2 mb-3">
  <div class="col-auto flex-grow-1">
    <input type="text" name="q" class="form-control form-control-sm" placeholder="Tìm số HD, khách hàng..."
           value="<?= htmlspecialchars($search) ?>">
  </div>
  <div class="col-auto">
    <select name="tt" class="form-select form-select-sm">
      <option value="">Tất cả thanh toán</option>
      <option value="chua_tt" <?= $tt_filter === 'chua_tt' ? 'selected' : '' ?>>Chưa TT</option>
      <option value="da_tt_mot_phan" <?= $tt_filter === 'da_tt_mot_phan' ? 'selected' : '' ?>>TT một phần</option>
      <option value="da_tt_het" <?= $tt_filter === 'da_tt_het' ? 'selected' : '' ?>>Đã TT</option>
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
          <tr><th>#</th><th>Số HD</th><th>Ngày HD</th><th>Khách hàng</th><th>Đơn hàng</th>
              <th class="text-end">Tổng tiền</th><th class="text-end">Đã TT</th><th class="text-end">Còn lại</th>
              <th>Hạn TT</th><th>TT thanh toán</th><th class="text-center">Thao tác</th></tr>
        </thead>
        <tbody>
          <?php foreach ($items as $i => $row): ?>
          <tr>
            <td><?= $pg['offset'] + $i + 1 ?></td>
            <td class="fw-medium"><?= htmlspecialchars($row['so_hd']) ?></td>
            <td><?= htmlspecialchars($row['ngay_hd']) ?></td>
            <td><?= htmlspecialchars($row['ten_kh'] ?? '—') ?></td>
            <td><?= htmlspecialchars($row['so_don'] ?? '—') ?></td>
            <td class="text-end"><?= number_format((float)$row['tong_tien']) ?> ₫</td>
            <td class="text-end"><?= number_format((float)$row['tien_da_tt']) ?> ₫</td>
            <td class="text-end"><?= number_format(max(0, (float)$row['tong_tien'] - (float)$row['tien_da_tt'])) ?> ₫</td>
            <td><?= htmlspecialchars($row['han_thanh_toan'] ?? '—') ?></td>
            <td><?= badgeHoaDon($row['trang_thai_tt']) ?></td>
            <td class="text-center">
              <a href="?view=<?= $row['id'] ?>" class="btn btn-sm btn-outline-info py-0 px-1"><i class="fas fa-eye"></i></a>
              <a href="?edit=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary py-0 px-1"><i class="fas fa-edit"></i></a>
              <a href="?delete=<?= $row['id'] ?>" class="btn btn-sm btn-outline-danger py-0 px-1"
                 onclick="return confirm('Xoá hoá đơn này?')"><i class="fas fa-trash"></i></a>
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

<!-- Modal tạo/sửa -->
<div class="modal fade" id="formModal" tabindex="-1" data-bs-backdrop="static">
  <div class="modal-dialog modal-xl">
    <form method="post" class="modal-content">
      <input type="hidden" name="action" value="<?= $editItem ? 'edit' : 'add' ?>">
      <input type="hidden" name="id" value="<?= $editItem['id'] ?? '' ?>">
      <div class="modal-header">
        <h5 class="modal-title"><?= $editItem ? 'Sửa' : 'Tạo' ?> hoá đơn</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="row g-3 mb-3">
          <div class="col-md-3">
            <label class="form-label">Ngày HD</label>
            <input type="date" name="ngay_hd" class="form-control" value="<?= htmlspecialchars($editItem['ngay_hd'] ?? date('Y-m-d')) ?>">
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
            <label class="form-label">Đơn hàng liên quan</label>
            <select name="don_hang_id" class="form-select">
              <option value="">-- Chọn ĐH --</option>
              <?php foreach ($dh_list as $dh): ?>
              <option value="<?= $dh['id'] ?>" <?= ($editItem['don_hang_id'] ?? 0) == $dh['id'] ? 'selected' : '' ?>><?= htmlspecialchars($dh['so_don']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Hạn thanh toán</label>
            <input type="date" name="han_thanh_toan" class="form-control" value="<?= htmlspecialchars($editItem['han_thanh_toan'] ?? '') ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label">Tiền đã thanh toán (₫)</label>
            <input type="number" name="tien_da_tt" class="form-control" min="0"
                   value="<?= htmlspecialchars($editItem['tien_da_tt'] ?? '0') ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label">Trạng thái thanh toán</label>
            <select name="trang_thai_tt" class="form-select">
              <?php foreach (['chua_tt'=>'Chưa TT','da_tt_mot_phan'=>'TT một phần','da_tt_het'=>'Đã TT'] as $v=>$l): ?>
              <option value="<?= $v ?>" <?= ($editItem['trang_thai_tt'] ?? 'chua_tt') === $v ? 'selected' : '' ?>><?= $l ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">Ghi chú</label>
            <input type="text" name="ghi_chu" class="form-control" value="<?= htmlspecialchars($editItem['ghi_chu'] ?? '') ?>">
          </div>
        </div>

        <div class="d-flex justify-content-between mb-2">
          <strong>Chi tiết hoá đơn</strong>
          <button type="button" class="btn btn-sm btn-success" id="btnAddHD"><i class="fas fa-plus me-1"></i>Thêm dòng</button>
        </div>
        <table class="table table-bordered small">
          <thead class="table-light">
            <tr><th style="width:45%">Sản phẩm</th><th>Số lượng</th><th>ĐVT</th><th>Đơn giá</th><th>Thành tiền</th><th></th></tr>
          </thead>
          <tbody id="hdBody">
            <?php
            $editCTHD = isset($editChiTiet) ? $editChiTiet : [null];
            foreach ($editCTHD as $ct):
            ?>
            <tr class="hd-row">
              <td>
                <select name="sp_id[]" class="form-select form-select-sm hd-sp-select">
                  <option value="">-- Chọn SP --</option>
                  <?php foreach ($sp_list as $sp): ?>
                  <option value="<?= $sp['id'] ?>" data-dv="<?= htmlspecialchars($sp['don_vi']) ?>" data-dg="<?= $sp['don_gia_ban'] ?>"
                          <?= ($ct && $ct['san_pham_id'] == $sp['id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($sp['ma_sp'] . ' - ' . $sp['ten_sp']) ?>
                  </option>
                  <?php endforeach; ?>
                </select>
              </td>
              <td><input type="number" name="so_luong[]" class="form-control form-control-sm hd-sl" min="0" step="0.001" value="<?= htmlspecialchars($ct['so_luong'] ?? '') ?>"></td>
              <td><input type="text" name="dv_hd[]" class="form-control form-control-sm" readonly></td>
              <td><input type="number" name="don_gia[]" class="form-control form-control-sm hd-dg" min="0" value="<?= htmlspecialchars($ct['don_gia'] ?? '') ?>"></td>
              <td><input type="text" name="tt_hd[]" class="form-control form-control-sm hd-tt" readonly value="<?= $ct ? number_format((float)$ct['thanh_tien']) : '' ?>"></td>
              <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger py-0 px-1 btn-remove-row"><i class="fas fa-times"></i></button></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot><tr><td colspan="4" class="text-end fw-bold">Tổng cộng:</td><td><input type="text" id="hdTong" class="form-control form-control-sm fw-bold" readonly></td><td></td></tr></tfoot>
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
<?php if ($viewHD): ?>
<div class="modal fade show" id="viewModal" tabindex="-1" style="display:block" aria-modal="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Hoá đơn: <?= htmlspecialchars($viewHD['so_hd']) ?></h5>
        <a href="index.php" class="btn-close"></a>
      </div>
      <div class="modal-body">
        <div class="row mb-3 small">
          <div class="col-4"><strong>Ngày HD:</strong> <?= htmlspecialchars($viewHD['ngay_hd']) ?></div>
          <div class="col-4"><strong>Khách hàng:</strong> <?= htmlspecialchars($viewHD['ten_kh'] ?? '—') ?></div>
          <div class="col-4"><strong>Đơn hàng:</strong> <?= htmlspecialchars($viewHD['so_don'] ?? '—') ?></div>
          <div class="col-4 mt-2"><strong>Hạn TT:</strong> <?= htmlspecialchars($viewHD['han_thanh_toan'] ?? '—') ?></div>
          <div class="col-4 mt-2"><strong>Trạng thái:</strong> <?= badgeHoaDon($viewHD['trang_thai_tt']) ?></div>
          <div class="col-4 mt-2"><strong>Đã TT:</strong> <?= number_format((float)$viewHD['tien_da_tt']) ?> ₫</div>
        </div>
        <table class="table table-bordered small">
          <thead class="table-light"><tr><th>#</th><th>SP</th><th>ĐVT</th><th class="text-end">SL</th><th class="text-end">Đơn giá</th><th class="text-end">Thành tiền</th></tr></thead>
          <tbody>
            <?php foreach ($viewChiTiet as $i => $ct): ?>
            <tr>
              <td><?= $i+1 ?></td><td><?= htmlspecialchars($ct['ten_sp']) ?></td><td><?= htmlspecialchars($ct['don_vi']) ?></td>
              <td class="text-end"><?= number_format((float)$ct['so_luong'],3) ?></td>
              <td class="text-end"><?= number_format((float)$ct['don_gia']) ?> ₫</td>
              <td class="text-end"><?= number_format((float)$ct['thanh_tien']) ?> ₫</td>
            </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot><tr><td colspan="5" class="text-end fw-bold">Tổng cộng:</td><td class="text-end fw-bold"><?= number_format((float)$viewHD['tong_tien']) ?> ₫</td></tr></tfoot>
        </table>
        <div class="text-end text-danger fw-bold">Còn lại: <?= number_format(max(0, (float)$viewHD['tong_tien'] - (float)$viewHD['tien_da_tt'])) ?> ₫</div>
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
function calcHDRow(row) {
  const sl = parseFloat(row.querySelector('.hd-sl').value) || 0;
  const dg = parseFloat(row.querySelector('.hd-dg').value) || 0;
  row.querySelector('.hd-tt').value = (sl * dg).toLocaleString('vi-VN');
  calcHDTotal();
}
function calcHDTotal() {
  let sum = 0;
  document.querySelectorAll('.hd-row').forEach(r => {
    sum += (parseFloat(r.querySelector('.hd-sl').value)||0) * (parseFloat(r.querySelector('.hd-dg').value)||0);
  });
  document.getElementById('hdTong').value = sum.toLocaleString('vi-VN') + ' ₫';
}
document.getElementById('hdBody').addEventListener('change', e => {
  const row = e.target.closest('.hd-row');
  if (!row) return;
  if (e.target.classList.contains('hd-sp-select')) {
    const opt = e.target.selectedOptions[0];
    row.querySelector('[name="dv_hd[]"]').value = opt.dataset.dv || '';
    row.querySelector('.hd-dg').value = opt.dataset.dg || 0;
  }
  calcHDRow(row);
});
document.getElementById('hdBody').addEventListener('input', e => {
  const row = e.target.closest('.hd-row');
  if (row) calcHDRow(row);
});
document.getElementById('btnAddHD').addEventListener('click', () => {
  const tbody = document.getElementById('hdBody');
  const clone = tbody.querySelector('.hd-row').cloneNode(true);
  clone.querySelectorAll('input').forEach(i => i.value = '');
  clone.querySelector('select').value = '';
  tbody.appendChild(clone);
});
document.getElementById('hdBody').addEventListener('click', e => {
  if (e.target.closest('.btn-remove-row')) {
    if (document.querySelectorAll('.hd-row').length > 1) {
      e.target.closest('.hd-row').remove();
      calcHDTotal();
    }
  }
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
