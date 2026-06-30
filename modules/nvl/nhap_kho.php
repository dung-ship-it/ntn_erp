<?php
/**
 * Nhập kho Nguyên vật liệu
 */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
requireLogin();

$pageTitle = 'Nhập kho NVL';
$db = getDB();
$user = currentUser();

// Xử lý tạo phiếu nhập
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
    $ngay_nhap     = $_POST['ngay_nhap'] ?? date('Y-m-d');
    $ncc_id        = (int)($_POST['nha_cung_cap_id'] ?? 0) ?: null;
    $ghi_chu       = trim($_POST['ghi_chu'] ?? '');
    $nvl_ids       = $_POST['nvl_id'] ?? [];
    $so_luongs     = $_POST['so_luong'] ?? [];
    $don_gias      = $_POST['don_gia'] ?? [];

    $errors = [];
    if (empty($nvl_ids)) $errors[] = 'Vui lòng thêm ít nhất 1 nguyên vật liệu.';

    if (empty($errors)) {
        try {
            $db->beginTransaction();
            $so_phieu = genCode('PN', $db, 'phieu_nhap_nvl', 'so_phieu');
            $tong_tien = 0;
            foreach ($nvl_ids as $k => $vid) {
                $sl  = (float)($so_luongs[$k] ?? 0);
                $dg  = (float)($don_gias[$k] ?? 0);
                $tong_tien += $sl * $dg;
            }
            $stmt = $db->prepare(
                'INSERT INTO phieu_nhap_nvl (so_phieu, ngay_nhap, nha_cung_cap_id, tong_tien, ghi_chu, nguoi_tao)
                 VALUES (?,?,?,?,?,?)'
            );
            $stmt->execute([$so_phieu, $ngay_nhap, $ncc_id, $tong_tien, $ghi_chu, $user['id']]);
            $phieu_id = $db->lastInsertId();

            $stmtDt = $db->prepare(
                'INSERT INTO chi_tiet_nhap_nvl (phieu_nhap_id, nvl_id, so_luong, don_gia, thanh_tien, ghi_chu)
                 VALUES (?,?,?,?,?,?)'
            );
            $stmtUpd = $db->prepare(
                'UPDATE nguyen_vat_lieu SET ton_kho = ton_kho + ? WHERE id = ?'
            );
            foreach ($nvl_ids as $k => $vid) {
                $sl  = (float)($so_luongs[$k] ?? 0);
                $dg  = (float)($don_gias[$k] ?? 0);
                $tt  = $sl * $dg;
                $gcdt = trim($_POST['ghi_chu_dt'][$k] ?? '');
                $stmtDt->execute([$phieu_id, (int)$vid, $sl, $dg, $tt, $gcdt]);
                $stmtUpd->execute([$sl, (int)$vid]);
            }
            $db->commit();
            setFlash('success', "Đã tạo phiếu nhập <strong>{$so_phieu}</strong> thành công.");
            header('Location: nhap_kho.php');
            exit;
        } catch (\Exception $e) {
            $db->rollBack();
            $errors[] = 'Lỗi: ' . $e->getMessage();
        }
    }
}

// Xóa phiếu nhập
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    try {
        $db->beginTransaction();
        // Hoàn lại tồn kho
        $dts = $db->prepare('SELECT nvl_id, so_luong FROM chi_tiet_nhap_nvl WHERE phieu_nhap_id=?');
        $dts->execute([$delId]);
        $stmtUpd = $db->prepare('UPDATE nguyen_vat_lieu SET ton_kho = ton_kho - ? WHERE id=?');
        foreach ($dts->fetchAll() as $dt) {
            $stmtUpd->execute([$dt['so_luong'], $dt['nvl_id']]);
        }
        $db->prepare('DELETE FROM phieu_nhap_nvl WHERE id=?')->execute([$delId]);
        $db->commit();
        setFlash('success', 'Đã xoá phiếu nhập.');
    } catch (\Exception $e) {
        $db->rollBack();
        setFlash('error', 'Không thể xoá phiếu nhập.');
    }
    header('Location: nhap_kho.php');
    exit;
}

// Danh sách NVL và NCC cho form
$nvl_list = $db->query('SELECT id, ma_nvl, ten_nvl, don_vi, don_gia FROM nguyen_vat_lieu ORDER BY ma_nvl')->fetchAll();
$ncc_list = $db->query('SELECT id, ma_ncc, ten_ncc FROM nha_cung_cap ORDER BY ten_ncc')->fetchAll();

// Danh sách phiếu nhập
$search  = trim($_GET['q'] ?? '');
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$where = $search ? "WHERE p.so_phieu LIKE ? OR n.ten_ncc LIKE ?" : '';
$params = $search ? ["%$search%", "%$search%"] : [];
$cntStmt = $db->prepare("SELECT COUNT(*) FROM phieu_nhap_nvl p LEFT JOIN nha_cung_cap n ON n.id=p.nha_cung_cap_id $where");
$cntStmt->execute($params);
$total = (int)$cntStmt->fetchColumn();
$pg = paginate($total, $page, $perPage, '');
$dataStmt = $db->prepare(
    "SELECT p.*, n.ten_ncc, u.full_name AS ten_nguoi_tao
     FROM phieu_nhap_nvl p
     LEFT JOIN nha_cung_cap n ON n.id=p.nha_cung_cap_id
     LEFT JOIN users u ON u.id=p.nguoi_tao
     $where
     ORDER BY p.created_at DESC
     LIMIT {$perPage} OFFSET {$pg['offset']}"
);
$dataStmt->execute($params);
$phieu_list = $dataStmt->fetchAll();

// Chi tiết phiếu (xem)
$viewPhieu = null;
$viewChiTiet = [];
if (isset($_GET['view']) && is_numeric($_GET['view'])) {
    $viewPhieu = $db->prepare(
        'SELECT p.*, n.ten_ncc FROM phieu_nhap_nvl p LEFT JOIN nha_cung_cap n ON n.id=p.nha_cung_cap_id WHERE p.id=?'
    );
    $viewPhieu->execute([(int)$_GET['view']]);
    $viewPhieu = $viewPhieu->fetch();
    if ($viewPhieu) {
        $viewChiTiet = $db->prepare(
            'SELECT ct.*, m.ma_nvl, m.ten_nvl, m.don_vi
             FROM chi_tiet_nhap_nvl ct
             LEFT JOIN nguyen_vat_lieu m ON m.id=ct.nvl_id
             WHERE ct.phieu_nhap_id=?'
        );
        $viewChiTiet->execute([(int)$_GET['view']]);
        $viewChiTiet = $viewChiTiet->fetchAll();
    }
}

include __DIR__ . '/../../includes/header.php';
echo flashMessage();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h5 class="mb-0 fw-bold"><i class="fas fa-truck-loading me-2 text-primary"></i>Nhập kho Nguyên vật liệu</h5>
  <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#formModal">
    <i class="fas fa-plus me-1"></i>Tạo phiếu nhập
  </button>
</div>

<?php if (!empty($errors ?? [])): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e) echo "<li>".htmlspecialchars($e)."</li>"; ?></ul></div>
<?php endif; ?>

<!-- Tìm kiếm -->
<form class="row g-2 mb-3">
  <div class="col-auto flex-grow-1">
    <input type="text" name="q" class="form-control form-control-sm"
           placeholder="Tìm theo số phiếu, nhà cung cấp..."
           value="<?= htmlspecialchars($search) ?>">
  </div>
  <div class="col-auto">
    <button class="btn btn-sm btn-secondary"><i class="fas fa-search me-1"></i>Tìm</button>
    <?php if ($search): ?><a href="nhap_kho.php" class="btn btn-sm btn-outline-secondary">Xoá lọc</a><?php endif; ?>
  </div>
</form>

<div class="card border-0 shadow-sm">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover mb-0 small">
        <thead class="table-light">
          <tr>
            <th>#</th><th>Số phiếu</th><th>Ngày nhập</th><th>Nhà cung cấp</th>
            <th class="text-end">Tổng tiền</th><th>Người tạo</th><th class="text-center">Thao tác</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($phieu_list as $i => $row): ?>
          <tr>
            <td><?= $pg['offset'] + $i + 1 ?></td>
            <td class="fw-medium"><?= htmlspecialchars($row['so_phieu']) ?></td>
            <td><?= htmlspecialchars($row['ngay_nhap']) ?></td>
            <td><?= htmlspecialchars($row['ten_ncc'] ?? '—') ?></td>
            <td class="text-end"><?= number_format((float)$row['tong_tien']) ?> ₫</td>
            <td><?= htmlspecialchars($row['ten_nguoi_tao'] ?? '') ?></td>
            <td class="text-center">
              <a href="?view=<?= $row['id'] ?>" class="btn btn-sm btn-outline-info py-0 px-1" title="Xem">
                <i class="fas fa-eye"></i>
              </a>
              <a href="?delete=<?= $row['id'] ?>" class="btn btn-sm btn-outline-danger py-0 px-1"
                 title="Xoá" onclick="return confirm('Xoá phiếu nhập này? Tồn kho sẽ bị hoàn lại.')">
                <i class="fas fa-trash"></i>
              </a>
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

<?php if ($pg['total_pages'] > 1): ?>
<nav class="mt-3"><ul class="pagination pagination-sm justify-content-end mb-0">
  <?php for ($p = 1; $p <= $pg['total_pages']; $p++): ?>
  <li class="page-item <?= $p === $pg['current'] ? 'active' : '' ?>">
    <a class="page-link" href="?q=<?= urlencode($search) ?>&page=<?= $p ?>"><?= $p ?></a>
  </li>
  <?php endfor; ?>
</ul></nav>
<?php endif; ?>

<!-- Modal tạo phiếu nhập -->
<div class="modal fade" id="formModal" tabindex="-1" data-bs-backdrop="static">
  <div class="modal-dialog modal-xl">
    <form method="post" class="modal-content" id="formNhap">
      <input type="hidden" name="action" value="create">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Tạo phiếu nhập NVL</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="row g-3 mb-3">
          <div class="col-md-4">
            <label class="form-label">Ngày nhập <span class="text-danger">*</span></label>
            <input type="date" name="ngay_nhap" class="form-control" value="<?= date('Y-m-d') ?>" required>
          </div>
          <div class="col-md-4">
            <label class="form-label">Nhà cung cấp</label>
            <select name="nha_cung_cap_id" class="form-select">
              <option value="">-- Chọn NCC --</option>
              <?php foreach ($ncc_list as $ncc): ?>
              <option value="<?= $ncc['id'] ?>"><?= htmlspecialchars($ncc['ten_ncc']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">Ghi chú</label>
            <input type="text" name="ghi_chu" class="form-control" placeholder="Ghi chú phiếu nhập">
          </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-2">
          <strong>Danh sách NVL nhập</strong>
          <button type="button" class="btn btn-sm btn-success" id="btnAddRow">
            <i class="fas fa-plus me-1"></i>Thêm dòng
          </button>
        </div>

        <div class="table-responsive">
          <table class="table table-bordered small" id="tblNvl">
            <thead class="table-light">
              <tr>
                <th style="width:35%">Nguyên vật liệu</th>
                <th style="width:15%">Số lượng</th>
                <th style="width:15%">ĐVT</th>
                <th style="width:18%">Đơn giá</th>
                <th style="width:12%">Thành tiền</th>
                <th style="width:5%"></th>
              </tr>
            </thead>
            <tbody id="nvlBody">
              <tr class="nvl-row">
                <td>
                  <select name="nvl_id[]" class="form-select form-select-sm nvl-select" required>
                    <option value="">-- Chọn NVL --</option>
                    <?php foreach ($nvl_list as $nvl): ?>
                    <option value="<?= $nvl['id'] ?>"
                            data-dg="<?= $nvl['don_gia'] ?>"
                            data-dv="<?= htmlspecialchars($nvl['don_vi']) ?>">
                      <?= htmlspecialchars($nvl['ma_nvl'] . ' - ' . $nvl['ten_nvl']) ?>
                    </option>
                    <?php endforeach; ?>
                  </select>
                </td>
                <td><input type="number" name="so_luong[]" class="form-control form-control-sm sl-input" min="0.001" step="0.001" required></td>
                <td><input type="text" name="don_vi_hien_thi[]" class="form-control form-control-sm" readonly></td>
                <td><input type="number" name="don_gia[]" class="form-control form-control-sm dg-input" min="0" step="1"></td>
                <td><input type="text" name="thanh_tien[]" class="form-control form-control-sm tt-input" readonly></td>
                <td class="text-center">
                  <button type="button" class="btn btn-sm btn-outline-danger py-0 px-1 btn-remove-row" title="Xoá dòng">
                    <i class="fas fa-times"></i>
                  </button>
                </td>
              </tr>
            </tbody>
            <tfoot>
              <tr>
                <td colspan="4" class="text-end fw-bold">Tổng cộng:</td>
                <td><input type="text" id="tongTien" class="form-control form-control-sm fw-bold" readonly></td>
                <td></td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Lưu phiếu</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal xem chi tiết -->
<?php if ($viewPhieu): ?>
<div class="modal fade show" id="viewModal" tabindex="-1" style="display:block" aria-modal="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Phiếu nhập: <?= htmlspecialchars($viewPhieu['so_phieu']) ?></h5>
        <a href="nhap_kho.php" class="btn-close"></a>
      </div>
      <div class="modal-body">
        <div class="row mb-3">
          <div class="col-6"><strong>Ngày nhập:</strong> <?= htmlspecialchars($viewPhieu['ngay_nhap']) ?></div>
          <div class="col-6"><strong>Nhà cung cấp:</strong> <?= htmlspecialchars($viewPhieu['ten_ncc'] ?? '—') ?></div>
          <div class="col-12 mt-2"><strong>Ghi chú:</strong> <?= htmlspecialchars($viewPhieu['ghi_chu'] ?? '') ?></div>
        </div>
        <table class="table table-bordered small">
          <thead class="table-light">
            <tr><th>#</th><th>Mã NVL</th><th>Tên NVL</th><th>ĐVT</th>
                <th class="text-end">Số lượng</th><th class="text-end">Đơn giá</th><th class="text-end">Thành tiền</th></tr>
          </thead>
          <tbody>
            <?php foreach ($viewChiTiet as $i => $ct): ?>
            <tr>
              <td><?= $i+1 ?></td>
              <td><?= htmlspecialchars($ct['ma_nvl']) ?></td>
              <td><?= htmlspecialchars($ct['ten_nvl']) ?></td>
              <td><?= htmlspecialchars($ct['don_vi']) ?></td>
              <td class="text-end"><?= number_format((float)$ct['so_luong'], 3) ?></td>
              <td class="text-end"><?= number_format((float)$ct['don_gia']) ?> ₫</td>
              <td class="text-end"><?= number_format((float)$ct['thanh_tien']) ?> ₫</td>
            </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr>
              <td colspan="6" class="text-end fw-bold">Tổng cộng:</td>
              <td class="text-end fw-bold"><?= number_format((float)$viewPhieu['tong_tien']) ?> ₫</td>
            </tr>
          </tfoot>
        </table>
      </div>
      <div class="modal-footer">
        <a href="nhap_kho.php" class="btn btn-secondary">Đóng</a>
      </div>
    </div>
  </div>
</div>
<div class="modal-backdrop fade show"></div>
<?php endif; ?>

<?php if (!empty($errors ?? [])): ?>
<script>
  document.addEventListener('DOMContentLoaded', () => {
    new bootstrap.Modal(document.getElementById('formModal')).show();
  });
</script>
<?php endif; ?>

<script>
// Tính toán bảng nhập NVL
function calcRow(row) {
  const sl = parseFloat(row.querySelector('.sl-input').value) || 0;
  const dg = parseFloat(row.querySelector('.dg-input').value) || 0;
  row.querySelector('.tt-input').value = (sl * dg).toLocaleString('vi-VN');
  calcTotal();
}
function calcTotal() {
  let sum = 0;
  document.querySelectorAll('.nvl-row').forEach(r => {
    const sl = parseFloat(r.querySelector('.sl-input').value) || 0;
    const dg = parseFloat(r.querySelector('.dg-input').value) || 0;
    sum += sl * dg;
  });
  document.getElementById('tongTien').value = sum.toLocaleString('vi-VN') + ' ₫';
}
document.getElementById('nvlBody').addEventListener('change', e => {
  const row = e.target.closest('.nvl-row');
  if (!row) return;
  if (e.target.classList.contains('nvl-select')) {
    const opt = e.target.selectedOptions[0];
    row.querySelector('[name="don_vi_hien_thi[]"]').value = opt.dataset.dv || '';
    row.querySelector('.dg-input').value = opt.dataset.dg || 0;
  }
  calcRow(row);
});
document.getElementById('nvlBody').addEventListener('input', e => {
  const row = e.target.closest('.nvl-row');
  if (row) calcRow(row);
});
document.getElementById('btnAddRow').addEventListener('click', () => {
  const tbody = document.getElementById('nvlBody');
  const first = tbody.querySelector('.nvl-row');
  const clone = first.cloneNode(true);
  clone.querySelectorAll('input').forEach(i => i.value = '');
  clone.querySelector('select').value = '';
  tbody.appendChild(clone);
});
document.getElementById('nvlBody').addEventListener('click', e => {
  if (e.target.closest('.btn-remove-row')) {
    const rows = document.querySelectorAll('.nvl-row');
    if (rows.length > 1) {
      e.target.closest('.nvl-row').remove();
      calcTotal();
    }
  }
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
