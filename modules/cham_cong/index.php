<?php
/**
 * Chấm công
 */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
requireLogin();

$pageTitle = 'Chấm công';
$db = getDB();
$user = currentUser();

// Lọc theo nhân viên cụ thể
$nv_id_filter = isset($_GET['nv']) && is_numeric($_GET['nv']) ? (int)$_GET['nv'] : 0;

// Xử lý thêm/sửa
$errors = [];
$editItem = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action    = $_POST['action'] ?? '';
    $id        = (int)($_POST['id'] ?? 0);
    $nv_id     = (int)($_POST['nhan_vien_id'] ?? 0);
    $ngay      = $_POST['ngay'] ?? date('Y-m-d');
    $gio_vao   = $_POST['gio_vao'] ?: null;
    $gio_ra    = $_POST['gio_ra'] ?: null;
    $loai_ngay = $_POST['loai_ngay'] ?? 'lam_viec';
    $ghi_chu   = trim($_POST['ghi_chu'] ?? '');

    if ($nv_id <= 0) $errors[] = 'Vui lòng chọn nhân viên.';
    if (!$ngay) $errors[] = 'Vui lòng chọn ngày.';

    // Tính số giờ làm
    $so_gio = null;
    if ($gio_vao && $gio_ra) {
        $vao = strtotime($gio_vao);
        $ra  = strtotime($gio_ra);
        if ($ra > $vao) {
            $so_gio = round(($ra - $vao) / 3600, 2);
        }
    }
    $thang = (int)date('m', strtotime($ngay));
    $nam   = (int)date('Y', strtotime($ngay));

    if (empty($errors)) {
        try {
            if ($action === 'edit' && $id > 0) {
                $db->prepare(
                    'UPDATE cham_cong SET nhan_vien_id=?,thang=?,nam=?,ngay=?,gio_vao=?,gio_ra=?,
                     so_gio_lam=?,loai_ngay=?,ghi_chu=? WHERE id=?'
                )->execute([$nv_id,$thang,$nam,$ngay,$gio_vao,$gio_ra,$so_gio,$loai_ngay,$ghi_chu,$id]);
                setFlash('success', 'Cập nhật chấm công thành công.');
            } else {
                $db->prepare(
                    'INSERT INTO cham_cong (nhan_vien_id,thang,nam,ngay,gio_vao,gio_ra,so_gio_lam,loai_ngay,ghi_chu)
                     VALUES (?,?,?,?,?,?,?,?,?)'
                )->execute([$nv_id,$thang,$nam,$ngay,$gio_vao,$gio_ra,$so_gio,$loai_ngay,$ghi_chu]);
                setFlash('success', 'Chấm công thành công.');
            }
            header('Location: index.php' . ($nv_id_filter ? "?nv={$nv_id_filter}" : ''));
            exit;
        } catch (\PDOException $e) {
            if ($e->getCode() === '23000') {
                $errors[] = 'Nhân viên này đã được chấm công trong ngày ' . $ngay . '.';
            } else {
                $errors[] = $e->getMessage();
            }
        }
    }
}

// Xóa
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $db->prepare('DELETE FROM cham_cong WHERE id=?')->execute([(int)$_GET['delete']]);
    setFlash('success', 'Đã xoá bản ghi chấm công.');
    header('Location: index.php' . ($nv_id_filter ? "?nv={$nv_id_filter}" : ''));
    exit;
}

if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $editItem = $db->prepare('SELECT * FROM cham_cong WHERE id=?');
    $editItem->execute([(int)$_GET['edit']]);
    $editItem = $editItem->fetch();
}

$nv_list = $db->query("SELECT id, ma_nv, ho_ten FROM nhan_vien WHERE trang_thai != 'nghi_viec' ORDER BY ho_ten")->fetchAll();

// Lọc theo tháng/năm
$thang_filter = (int)($_GET['thang'] ?? date('m'));
$nam_filter   = (int)($_GET['nam'] ?? date('Y'));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 30;

$wp = ['c.thang = ?', 'c.nam = ?'];
$params = [$thang_filter, $nam_filter];
if ($nv_id_filter) { $wp[] = 'c.nhan_vien_id = ?'; $params[] = $nv_id_filter; }
$where = 'WHERE ' . implode(' AND ', $wp);

$cntStmt = $db->prepare("SELECT COUNT(*) FROM cham_cong c $where");
$cntStmt->execute($params);
$total = (int)$cntStmt->fetchColumn();
$pg = paginate($total, $page, $perPage, '');
$dataStmt = $db->prepare(
    "SELECT c.*, n.ma_nv, n.ho_ten
     FROM cham_cong c LEFT JOIN nhan_vien n ON n.id=c.nhan_vien_id
     $where ORDER BY c.ngay DESC, n.ho_ten
     LIMIT {$perPage} OFFSET {$pg['offset']}"
);
$dataStmt->execute($params);
$items = $dataStmt->fetchAll();

// Tổng hợp theo tháng
$tongHopStmt = $db->prepare(
    "SELECT n.id, n.ma_nv, n.ho_ten,
            SUM(CASE WHEN c.loai_ngay = 'lam_viec' THEN 1 WHEN c.loai_ngay = 'nua_ngay' THEN 0.5 ELSE 0 END) AS ngay_cong,
            SUM(COALESCE(c.so_gio_lam,0)) AS tong_gio,
            COUNT(CASE WHEN c.loai_ngay='nghi_phep' THEN 1 END) AS nghi_phep,
            COUNT(CASE WHEN c.loai_ngay='nghi_khong_phep' THEN 1 END) AS nghi_kp
     FROM nhan_vien n
     LEFT JOIN cham_cong c ON c.nhan_vien_id=n.id AND c.thang=? AND c.nam=?
     WHERE n.trang_thai != 'nghi_viec'
     GROUP BY n.id ORDER BY n.ho_ten"
);
$tongHopStmt->execute([$thang_filter, $nam_filter]);
$tongHop = $tongHopStmt->fetchAll();

$selectedNV = null;
if ($nv_id_filter) {
    $stmtNV = $db->prepare('SELECT * FROM nhan_vien WHERE id=?');
    $stmtNV->execute([$nv_id_filter]);
    $selectedNV = $stmtNV->fetch();
}

include __DIR__ . '/../../includes/header.php';
echo flashMessage();

$loai_map = ['lam_viec'=>'Làm việc','nghi_phep'=>'Nghỉ phép','nghi_le'=>'Nghỉ lễ','nghi_khong_phep'=>'Nghỉ KP','nua_ngay'=>'Nửa ngày'];
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h5 class="mb-0 fw-bold"><i class="fas fa-calendar-check me-2 text-primary"></i>Chấm công</h5>
  <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#formModal">
    <i class="fas fa-plus me-1"></i>Chấm công
  </button>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e) echo "<li>".htmlspecialchars($e)."</li>"; ?></ul></div>
<?php endif; ?>

<!-- Bộ lọc -->
<form class="row g-2 mb-3 align-items-end">
  <?php if ($nv_id_filter): ?>
  <input type="hidden" name="nv" value="<?= $nv_id_filter ?>">
  <?php endif; ?>
  <div class="col-auto">
    <label class="form-label small mb-1">Tháng</label>
    <select name="thang" class="form-select form-select-sm">
      <?php for ($m = 1; $m <= 12; $m++): ?>
      <option value="<?= $m ?>" <?= $m === $thang_filter ? 'selected' : '' ?>>Tháng <?= $m ?></option>
      <?php endfor; ?>
    </select>
  </div>
  <div class="col-auto">
    <label class="form-label small mb-1">Năm</label>
    <select name="nam" class="form-select form-select-sm">
      <?php for ($y = date('Y'); $y >= date('Y') - 3; $y--): ?>
      <option value="<?= $y ?>" <?= $y === $nam_filter ? 'selected' : '' ?>><?= $y ?></option>
      <?php endfor; ?>
    </select>
  </div>
  <div class="col-auto">
    <button class="btn btn-sm btn-secondary"><i class="fas fa-filter me-1"></i>Lọc</button>
    <?php if ($nv_id_filter): ?><a href="index.php" class="btn btn-sm btn-outline-secondary">Tất cả NV</a><?php endif; ?>
  </div>
</form>

<!-- Tổng hợp chấm công tháng -->
<div class="card border-0 shadow-sm mb-3">
  <div class="card-header bg-white py-2">
    <strong>Tổng hợp chấm công – Tháng <?= $thang_filter ?>/<?= $nam_filter ?></strong>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover mb-0 small">
        <thead class="table-light">
          <tr><th>Mã NV</th><th>Họ tên</th><th class="text-end">Ngày công</th>
              <th class="text-end">Tổng giờ</th><th class="text-end">Nghỉ phép</th>
              <th class="text-end">Nghỉ KP</th><th class="text-center">Chi tiết</th></tr>
        </thead>
        <tbody>
          <?php foreach ($tongHop as $row): ?>
          <tr <?= $nv_id_filter && $nv_id_filter === (int)$row['id'] ? 'class="table-warning"' : '' ?>>
            <td><?= htmlspecialchars($row['ma_nv']) ?></td>
            <td><?= htmlspecialchars($row['ho_ten']) ?></td>
            <td class="text-end"><?= number_format((float)$row['ngay_cong'], 1) ?></td>
            <td class="text-end"><?= number_format((float)$row['tong_gio'], 1) ?></td>
            <td class="text-end"><?= (int)$row['nghi_phep'] ?></td>
            <td class="text-end"><?= (int)$row['nghi_kp'] ?></td>
            <td class="text-center">
              <a href="?thang=<?= $thang_filter ?>&nam=<?= $nam_filter ?>&nv=<?= $row['id'] ?>"
                 class="btn btn-sm btn-outline-info py-0 px-1">Chi tiết</a>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Danh sách bản ghi chấm công -->
<div class="card border-0 shadow-sm">
  <div class="card-header bg-white py-2 d-flex justify-content-between">
    <strong>Chi tiết chấm công <?= $nv_id_filter ? '– ' . htmlspecialchars($selectedNV['ho_ten'] ?? '') : '' ?></strong>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover mb-0 small">
        <thead class="table-light">
          <tr><th>#</th><th>Nhân viên</th><th>Ngày</th><th>Giờ vào</th><th>Giờ ra</th>
              <th>Số giờ</th><th>Loại ngày</th><th>Ghi chú</th><th class="text-center">Thao tác</th></tr>
        </thead>
        <tbody>
          <?php foreach ($items as $i => $row): ?>
          <tr>
            <td><?= $pg['offset'] + $i + 1 ?></td>
            <td><?= htmlspecialchars($row['ma_nv'] . ' - ' . $row['ho_ten']) ?></td>
            <td><?= htmlspecialchars($row['ngay']) ?></td>
            <td><?= htmlspecialchars($row['gio_vao'] ?? '') ?></td>
            <td><?= htmlspecialchars($row['gio_ra'] ?? '') ?></td>
            <td><?= $row['so_gio_lam'] !== null ? number_format((float)$row['so_gio_lam'], 1) : '—' ?></td>
            <td><?= htmlspecialchars($loai_map[$row['loai_ngay']] ?? $row['loai_ngay']) ?></td>
            <td><?= htmlspecialchars($row['ghi_chu'] ?? '') ?></td>
            <td class="text-center">
              <a href="?edit=<?= $row['id'] ?>&thang=<?= $thang_filter ?>&nam=<?= $nam_filter ?><?= $nv_id_filter ? '&nv='.$nv_id_filter : '' ?>"
                 class="btn btn-sm btn-outline-primary py-0 px-1"><i class="fas fa-edit"></i></a>
              <a href="?delete=<?= $row['id'] ?>&thang=<?= $thang_filter ?>&nam=<?= $nam_filter ?><?= $nv_id_filter ? '&nv='.$nv_id_filter : '' ?>"
                 class="btn btn-sm btn-outline-danger py-0 px-1"
                 onclick="return confirm('Xoá bản ghi này?')"><i class="fas fa-trash"></i></a>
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

<!-- Modal chấm công -->
<div class="modal fade" id="formModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="post" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><?= $editItem ? 'Sửa' : 'Thêm' ?> chấm công</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="action" value="<?= $editItem ? 'edit' : 'add' ?>">
        <input type="hidden" name="id" value="<?= $editItem['id'] ?? '' ?>">
        <div class="mb-3">
          <label class="form-label">Nhân viên <span class="text-danger">*</span></label>
          <select name="nhan_vien_id" class="form-select" required>
            <option value="">-- Chọn NV --</option>
            <?php foreach ($nv_list as $nv): ?>
            <option value="<?= $nv['id'] ?>"
              <?= ($editItem['nhan_vien_id'] ?? $nv_id_filter) == $nv['id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($nv['ma_nv'] . ' - ' . $nv['ho_ten']) ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Ngày <span class="text-danger">*</span></label>
          <input type="date" name="ngay" class="form-control" required value="<?= htmlspecialchars($editItem['ngay'] ?? date('Y-m-d')) ?>">
        </div>
        <div class="row g-2 mb-3">
          <div class="col-6">
            <label class="form-label">Giờ vào</label>
            <input type="time" name="gio_vao" class="form-control" value="<?= htmlspecialchars($editItem['gio_vao'] ?? '') ?>">
          </div>
          <div class="col-6">
            <label class="form-label">Giờ ra</label>
            <input type="time" name="gio_ra" class="form-control" value="<?= htmlspecialchars($editItem['gio_ra'] ?? '') ?>">
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label">Loại ngày</label>
          <select name="loai_ngay" class="form-select">
            <?php foreach ($loai_map as $v => $l): ?>
            <option value="<?= $v ?>" <?= ($editItem['loai_ngay'] ?? 'lam_viec') === $v ? 'selected' : '' ?>><?= $l ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Ghi chú</label>
          <input type="text" name="ghi_chu" class="form-control" value="<?= htmlspecialchars($editItem['ghi_chu'] ?? '') ?>">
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
