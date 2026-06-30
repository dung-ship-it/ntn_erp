<?php
/**
 * Danh mục Nguyên vật liệu
 */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
requireLogin();

$pageTitle = 'Nguyên vật liệu';
$db = getDB();

// Xử lý form thêm/sửa
$errors = [];
$editItem = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action   = $_POST['action'] ?? '';
    $id       = (int)($_POST['id'] ?? 0);
    $ma_nvl   = trim($_POST['ma_nvl'] ?? '');
    $ten_nvl  = trim($_POST['ten_nvl'] ?? '');
    $don_vi   = trim($_POST['don_vi'] ?? 'kg');
    $don_gia  = (float)($_POST['don_gia'] ?? 0);
    $mo_ta    = trim($_POST['mo_ta'] ?? '');

    if ($ma_nvl === '') $errors[] = 'Mã NVL không được để trống.';
    if ($ten_nvl === '') $errors[] = 'Tên NVL không được để trống.';

    if (empty($errors)) {
        try {
            if ($action === 'edit' && $id > 0) {
                $stmt = $db->prepare(
                    'UPDATE nguyen_vat_lieu SET ma_nvl=?, ten_nvl=?, don_vi=?, don_gia=?, mo_ta=? WHERE id=?'
                );
                $stmt->execute([$ma_nvl, $ten_nvl, $don_vi, $don_gia, $mo_ta, $id]);
                setFlash('success', 'Cập nhật nguyên vật liệu thành công.');
            } else {
                $stmt = $db->prepare(
                    'INSERT INTO nguyen_vat_lieu (ma_nvl, ten_nvl, don_vi, don_gia, mo_ta) VALUES (?,?,?,?,?)'
                );
                $stmt->execute([$ma_nvl, $ten_nvl, $don_vi, $don_gia, $mo_ta]);
                setFlash('success', 'Thêm nguyên vật liệu thành công.');
            }
            header('Location: danh_muc.php');
            exit;
        } catch (\PDOException $e) {
            if ($e->getCode() === '23000') {
                $errors[] = 'Mã NVL đã tồn tại.';
            } else {
                $errors[] = 'Lỗi hệ thống: ' . $e->getMessage();
            }
        }
    }
}

// Xử lý xóa
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    try {
        $db->prepare('DELETE FROM nguyen_vat_lieu WHERE id=?')->execute([$delId]);
        setFlash('success', 'Đã xoá nguyên vật liệu.');
    } catch (\PDOException $e) {
        setFlash('error', 'Không thể xoá: NVL đang được sử dụng.');
    }
    header('Location: danh_muc.php');
    exit;
}

// Load item để sửa
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $editItem = $db->prepare('SELECT * FROM nguyen_vat_lieu WHERE id=?');
    $editItem->execute([(int)$_GET['edit']]);
    $editItem = $editItem->fetch();
}

// Tìm kiếm & phân trang
$search  = trim($_GET['q'] ?? '');
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;

$where = $search ? 'WHERE ma_nvl LIKE ? OR ten_nvl LIKE ?' : '';
$params = $search ? ["%$search%", "%$search%"] : [];

$total = (int)$db->prepare("SELECT COUNT(*) FROM nguyen_vat_lieu $where")->execute($params) ? 0 : 0;
$cntStmt = $db->prepare("SELECT COUNT(*) FROM nguyen_vat_lieu $where");
$cntStmt->execute($params);
$total = (int)$cntStmt->fetchColumn();

$pg = paginate($total, $page, $perPage, '');
$dataStmt = $db->prepare("SELECT * FROM nguyen_vat_lieu $where ORDER BY ma_nvl LIMIT {$perPage} OFFSET {$pg['offset']}");
$dataStmt->execute($params);
$items = $dataStmt->fetchAll();

include __DIR__ . '/../../includes/header.php';
echo flashMessage();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h5 class="mb-0 fw-bold"><i class="fas fa-boxes me-2 text-primary"></i>Danh mục Nguyên vật liệu</h5>
  <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#formModal">
    <i class="fas fa-plus me-1"></i>Thêm NVL
  </button>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e) echo "<li>".htmlspecialchars($e)."</li>"; ?></ul></div>
<?php endif; ?>

<!-- Tìm kiếm -->
<form class="row g-2 mb-3">
  <div class="col-auto flex-grow-1">
    <input type="text" name="q" class="form-control form-control-sm" placeholder="Tìm theo mã, tên NVL..."
           value="<?= htmlspecialchars($search) ?>">
  </div>
  <div class="col-auto">
    <button class="btn btn-sm btn-secondary"><i class="fas fa-search me-1"></i>Tìm</button>
    <?php if ($search): ?><a href="danh_muc.php" class="btn btn-sm btn-outline-secondary">Xoá lọc</a><?php endif; ?>
  </div>
</form>

<div class="card border-0 shadow-sm">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover mb-0 small">
        <thead class="table-light">
          <tr>
            <th>#</th><th>Mã NVL</th><th>Tên NVL</th><th>ĐVT</th>
            <th class="text-end">Tồn kho</th><th class="text-end">Đơn giá</th>
            <th>Mô tả</th><th class="text-center">Thao tác</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($items as $i => $row): ?>
          <tr>
            <td><?= $pg['offset'] + $i + 1 ?></td>
            <td class="fw-medium"><?= htmlspecialchars($row['ma_nvl']) ?></td>
            <td><?= htmlspecialchars($row['ten_nvl']) ?></td>
            <td><?= htmlspecialchars($row['don_vi']) ?></td>
            <td class="text-end"><?= number_format((float)$row['ton_kho'], 3) ?></td>
            <td class="text-end"><?= number_format((float)$row['don_gia']) ?> ₫</td>
            <td><?= htmlspecialchars($row['mo_ta'] ?? '') ?></td>
            <td class="text-center">
              <a href="?edit=<?= $row['id'] ?>" class="btn btn-xs btn-outline-primary btn-sm py-0 px-1" title="Sửa">
                <i class="fas fa-edit"></i>
              </a>
              <a href="?delete=<?= $row['id'] ?>" class="btn btn-xs btn-outline-danger btn-sm py-0 px-1"
                 title="Xoá" onclick="return confirm('Xoá NVL này?')">
                <i class="fas fa-trash"></i>
              </a>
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

<!-- Phân trang -->
<?php if ($pg['total_pages'] > 1): ?>
<nav class="mt-3">
  <ul class="pagination pagination-sm justify-content-end mb-0">
    <?php for ($p = 1; $p <= $pg['total_pages']; $p++): ?>
    <li class="page-item <?= $p === $pg['current'] ? 'active' : '' ?>">
      <a class="page-link" href="?q=<?= urlencode($search) ?>&page=<?= $p ?>"><?= $p ?></a>
    </li>
    <?php endfor; ?>
  </ul>
</nav>
<?php endif; ?>

<!-- Modal thêm/sửa -->
<div class="modal fade" id="formModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="post" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><?= $editItem ? 'Sửa' : 'Thêm' ?> Nguyên vật liệu</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="action" value="<?= $editItem ? 'edit' : 'add' ?>">
        <input type="hidden" name="id" value="<?= $editItem['id'] ?? '' ?>">
        <div class="mb-3">
          <label class="form-label">Mã NVL <span class="text-danger">*</span></label>
          <input type="text" name="ma_nvl" class="form-control" required
                 value="<?= htmlspecialchars($editItem['ma_nvl'] ?? ($_POST['ma_nvl'] ?? '')) ?>">
        </div>
        <div class="mb-3">
          <label class="form-label">Tên NVL <span class="text-danger">*</span></label>
          <input type="text" name="ten_nvl" class="form-control" required
                 value="<?= htmlspecialchars($editItem['ten_nvl'] ?? ($_POST['ten_nvl'] ?? '')) ?>">
        </div>
        <div class="row g-2">
          <div class="col-6">
            <label class="form-label">Đơn vị tính</label>
            <input type="text" name="don_vi" class="form-control"
                   value="<?= htmlspecialchars($editItem['don_vi'] ?? ($_POST['don_vi'] ?? 'kg')) ?>">
          </div>
          <div class="col-6">
            <label class="form-label">Đơn giá (₫)</label>
            <input type="number" name="don_gia" class="form-control" min="0" step="1"
                   value="<?= htmlspecialchars($editItem['don_gia'] ?? ($_POST['don_gia'] ?? '0')) ?>">
          </div>
        </div>
        <div class="mt-3">
          <label class="form-label">Mô tả</label>
          <textarea name="mo_ta" class="form-control" rows="2"><?= htmlspecialchars($editItem['mo_ta'] ?? ($_POST['mo_ta'] ?? '')) ?></textarea>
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
<script>
  document.addEventListener('DOMContentLoaded', () => {
    new bootstrap.Modal(document.getElementById('formModal')).show();
  });
</script>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
