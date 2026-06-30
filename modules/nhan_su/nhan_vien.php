<?php
/**
 * Quản lý Nhân viên
 */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
requireLogin();

$pageTitle = 'Nhân viên';
$db = getDB();

$errors = [];
$editItem = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action      = $_POST['action'] ?? '';
    $id          = (int)($_POST['id'] ?? 0);
    $ma_nv       = trim($_POST['ma_nv'] ?? '');
    $ho_ten      = trim($_POST['ho_ten'] ?? '');
    $ngay_sinh   = $_POST['ngay_sinh'] ?: null;
    $gioi_tinh   = $_POST['gioi_tinh'] ?: null;
    $so_cmnd     = trim($_POST['so_cmnd'] ?? '');
    $dia_chi     = trim($_POST['dia_chi'] ?? '');
    $dien_thoai  = trim($_POST['dien_thoai'] ?? '');
    $email       = trim($_POST['email'] ?? '');
    $chuc_vu     = trim($_POST['chuc_vu'] ?? '');
    $phong_ban   = trim($_POST['phong_ban'] ?? '');
    $luong_cb    = (float)($_POST['luong_co_ban'] ?? 0);
    $he_so_luong = (float)($_POST['he_so_luong'] ?? 1.0);
    $ngay_vl     = $_POST['ngay_vao_lam'] ?: null;
    $trang_thai  = $_POST['trang_thai'] ?? 'dang_lam';
    $ghi_chu     = trim($_POST['ghi_chu'] ?? '');

    if ($ma_nv === '') $errors[] = 'Mã nhân viên không được để trống.';
    if ($ho_ten === '') $errors[] = 'Họ tên không được để trống.';

    if (empty($errors)) {
        try {
            if ($action === 'edit' && $id > 0) {
                $db->prepare(
                    'UPDATE nhan_vien SET ma_nv=?,ho_ten=?,ngay_sinh=?,gioi_tinh=?,so_cmnd=?,dia_chi=?,
                     dien_thoai=?,email=?,chuc_vu=?,phong_ban=?,luong_co_ban=?,he_so_luong=?,
                     ngay_vao_lam=?,trang_thai=?,ghi_chu=? WHERE id=?'
                )->execute([$ma_nv,$ho_ten,$ngay_sinh,$gioi_tinh,$so_cmnd,$dia_chi,
                            $dien_thoai,$email,$chuc_vu,$phong_ban,$luong_cb,$he_so_luong,
                            $ngay_vl,$trang_thai,$ghi_chu,$id]);
                setFlash('success', 'Cập nhật nhân viên thành công.');
            } else {
                $db->prepare(
                    'INSERT INTO nhan_vien (ma_nv,ho_ten,ngay_sinh,gioi_tinh,so_cmnd,dia_chi,
                     dien_thoai,email,chuc_vu,phong_ban,luong_co_ban,he_so_luong,ngay_vao_lam,trang_thai,ghi_chu)
                     VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
                )->execute([$ma_nv,$ho_ten,$ngay_sinh,$gioi_tinh,$so_cmnd,$dia_chi,
                            $dien_thoai,$email,$chuc_vu,$phong_ban,$luong_cb,$he_so_luong,
                            $ngay_vl,$trang_thai,$ghi_chu]);
                setFlash('success', 'Thêm nhân viên thành công.');
            }
            header('Location: nhan_vien.php'); exit;
        } catch (\PDOException $e) {
            $errors[] = $e->getCode() === '23000' ? 'Mã nhân viên đã tồn tại.' : $e->getMessage();
        }
    }
}

if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    try {
        $db->prepare('DELETE FROM nhan_vien WHERE id=?')->execute([(int)$_GET['delete']]);
        setFlash('success', 'Đã xoá nhân viên.');
    } catch (\PDOException $e) {
        setFlash('error', 'Không thể xoá nhân viên.');
    }
    header('Location: nhan_vien.php'); exit;
}

if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $editItem = $db->prepare('SELECT * FROM nhan_vien WHERE id=?');
    $editItem->execute([(int)$_GET['edit']]);
    $editItem = $editItem->fetch();
}

$search   = trim($_GET['q'] ?? '');
$tt_filter = $_GET['tt'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$wp = []; $params = [];
if ($search) { $wp[] = '(ma_nv LIKE ? OR ho_ten LIKE ? OR dien_thoai LIKE ?)'; $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($tt_filter) { $wp[] = 'trang_thai = ?'; $params[] = $tt_filter; }
$where = $wp ? 'WHERE ' . implode(' AND ', $wp) : '';
$cntStmt = $db->prepare("SELECT COUNT(*) FROM nhan_vien $where");
$cntStmt->execute($params);
$total = (int)$cntStmt->fetchColumn();
$pg = paginate($total, $page, $perPage, '');
$dataStmt = $db->prepare("SELECT * FROM nhan_vien $where ORDER BY ma_nv LIMIT {$perPage} OFFSET {$pg['offset']}");
$dataStmt->execute($params);
$items = $dataStmt->fetchAll();

include __DIR__ . '/../../includes/header.php';
echo flashMessage();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h5 class="mb-0 fw-bold"><i class="fas fa-id-badge me-2 text-primary"></i>Quản lý Nhân viên</h5>
  <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#formModal">
    <i class="fas fa-plus me-1"></i>Thêm nhân viên
  </button>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e) echo "<li>".htmlspecialchars($e)."</li>"; ?></ul></div>
<?php endif; ?>

<form class="row g-2 mb-3">
  <div class="col-auto flex-grow-1">
    <input type="text" name="q" class="form-control form-control-sm" placeholder="Tìm mã, họ tên, SĐT..."
           value="<?= htmlspecialchars($search) ?>">
  </div>
  <div class="col-auto">
    <select name="tt" class="form-select form-select-sm">
      <option value="">Tất cả</option>
      <option value="dang_lam" <?= $tt_filter === 'dang_lam' ? 'selected' : '' ?>>Đang làm</option>
      <option value="tam_nghi" <?= $tt_filter === 'tam_nghi' ? 'selected' : '' ?>>Tạm nghỉ</option>
      <option value="nghi_viec" <?= $tt_filter === 'nghi_viec' ? 'selected' : '' ?>>Nghỉ việc</option>
    </select>
  </div>
  <div class="col-auto">
    <button class="btn btn-sm btn-secondary"><i class="fas fa-search me-1"></i>Lọc</button>
    <?php if ($search || $tt_filter): ?><a href="nhan_vien.php" class="btn btn-sm btn-outline-secondary">Xoá lọc</a><?php endif; ?>
  </div>
</form>

<div class="card border-0 shadow-sm">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover mb-0 small">
        <thead class="table-light">
          <tr><th>#</th><th>Mã NV</th><th>Họ tên</th><th>Chức vụ</th><th>Phòng ban</th>
              <th>SĐT</th><th class="text-end">Lương CB</th><th>Ngày vào</th><th>Trạng thái</th><th class="text-center">Thao tác</th></tr>
        </thead>
        <tbody>
          <?php foreach ($items as $i => $row): ?>
          <tr>
            <td><?= $pg['offset'] + $i + 1 ?></td>
            <td class="fw-medium"><?= htmlspecialchars($row['ma_nv']) ?></td>
            <td><?= htmlspecialchars($row['ho_ten']) ?></td>
            <td><?= htmlspecialchars($row['chuc_vu'] ?? '') ?></td>
            <td><?= htmlspecialchars($row['phong_ban'] ?? '') ?></td>
            <td><?= htmlspecialchars($row['dien_thoai'] ?? '') ?></td>
            <td class="text-end"><?= number_format((float)$row['luong_co_ban']) ?> ₫</td>
            <td><?= htmlspecialchars($row['ngay_vao_lam'] ?? '') ?></td>
            <td><?= badgeNhanVien($row['trang_thai']) ?></td>
            <td class="text-center">
              <a href="?edit=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary py-0 px-1"><i class="fas fa-edit"></i></a>
              <a href="../cham_cong/index.php?nv=<?= $row['id'] ?>" class="btn btn-sm btn-outline-warning py-0 px-1" title="Chấm công"><i class="fas fa-calendar-check"></i></a>
              <a href="?delete=<?= $row['id'] ?>" class="btn btn-sm btn-outline-danger py-0 px-1"
                 onclick="return confirm('Xoá nhân viên này?')"><i class="fas fa-trash"></i></a>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (empty($items)): ?>
          <tr><td colspan="10" class="text-center text-muted py-4">Không có dữ liệu</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Modal thêm/sửa -->
<div class="modal fade" id="formModal" tabindex="-1">
  <div class="modal-dialog modal-xl">
    <form method="post" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><?= $editItem ? 'Sửa' : 'Thêm' ?> nhân viên</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="action" value="<?= $editItem ? 'edit' : 'add' ?>">
        <input type="hidden" name="id" value="<?= $editItem['id'] ?? '' ?>">
        <div class="row g-3">
          <div class="col-md-3">
            <label class="form-label">Mã NV <span class="text-danger">*</span></label>
            <input type="text" name="ma_nv" class="form-control" required value="<?= htmlspecialchars($editItem['ma_nv'] ?? '') ?>">
          </div>
          <div class="col-md-5">
            <label class="form-label">Họ tên <span class="text-danger">*</span></label>
            <input type="text" name="ho_ten" class="form-control" required value="<?= htmlspecialchars($editItem['ho_ten'] ?? '') ?>">
          </div>
          <div class="col-md-2">
            <label class="form-label">Ngày sinh</label>
            <input type="date" name="ngay_sinh" class="form-control" value="<?= htmlspecialchars($editItem['ngay_sinh'] ?? '') ?>">
          </div>
          <div class="col-md-2">
            <label class="form-label">Giới tính</label>
            <select name="gioi_tinh" class="form-select">
              <option value="">--</option>
              <option value="nam" <?= ($editItem['gioi_tinh'] ?? '') === 'nam' ? 'selected' : '' ?>>Nam</option>
              <option value="nu" <?= ($editItem['gioi_tinh'] ?? '') === 'nu' ? 'selected' : '' ?>>Nữ</option>
              <option value="khac" <?= ($editItem['gioi_tinh'] ?? '') === 'khac' ? 'selected' : '' ?>>Khác</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">CMND/CCCD</label>
            <input type="text" name="so_cmnd" class="form-control" value="<?= htmlspecialchars($editItem['so_cmnd'] ?? '') ?>">
          </div>
          <div class="col-md-3">
            <label class="form-label">Điện thoại</label>
            <input type="text" name="dien_thoai" class="form-control" value="<?= htmlspecialchars($editItem['dien_thoai'] ?? '') ?>">
          </div>
          <div class="col-md-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($editItem['email'] ?? '') ?>">
          </div>
          <div class="col-md-3">
            <label class="form-label">Ngày vào làm</label>
            <input type="date" name="ngay_vao_lam" class="form-control" value="<?= htmlspecialchars($editItem['ngay_vao_lam'] ?? '') ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label">Chức vụ</label>
            <input type="text" name="chuc_vu" class="form-control" value="<?= htmlspecialchars($editItem['chuc_vu'] ?? '') ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label">Phòng ban</label>
            <input type="text" name="phong_ban" class="form-control" value="<?= htmlspecialchars($editItem['phong_ban'] ?? '') ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label">Địa chỉ</label>
            <input type="text" name="dia_chi" class="form-control" value="<?= htmlspecialchars($editItem['dia_chi'] ?? '') ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label">Lương cơ bản (₫)</label>
            <input type="number" name="luong_co_ban" class="form-control" min="0" value="<?= htmlspecialchars($editItem['luong_co_ban'] ?? '0') ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label">Hệ số lương</label>
            <input type="number" name="he_so_luong" class="form-control" min="0.1" step="0.01" value="<?= htmlspecialchars($editItem['he_so_luong'] ?? '1.00') ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label">Trạng thái</label>
            <select name="trang_thai" class="form-select">
              <?php foreach (['dang_lam'=>'Đang làm','tam_nghi'=>'Tạm nghỉ','nghi_viec'=>'Nghỉ việc'] as $v=>$l): ?>
              <option value="<?= $v ?>" <?= ($editItem['trang_thai'] ?? 'dang_lam') === $v ? 'selected' : '' ?>><?= $l ?></option>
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
