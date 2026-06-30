<?php
/**
 * Danh mục Sản phẩm (Thành phẩm)
 */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
requireLogin();

$pageTitle = 'Sản phẩm';
$db = getDB();

$errors = [];
$editItem = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action      = $_POST['action'] ?? '';
    $id          = (int)($_POST['id'] ?? 0);
    $ma_sp       = trim($_POST['ma_sp'] ?? '');
    $ten_sp      = trim($_POST['ten_sp'] ?? '');
    $don_vi      = trim($_POST['don_vi'] ?? 'cái');
    $don_gia_ban = (float)($_POST['don_gia_ban'] ?? 0);
    $mo_ta       = trim($_POST['mo_ta'] ?? '');

    if ($ma_sp === '') $errors[] = 'Mã sản phẩm không được để trống.';
    if ($ten_sp === '') $errors[] = 'Tên sản phẩm không được để trống.';

    if (empty($errors)) {
        try {
            if ($action === 'edit' && $id > 0) {
                $db->prepare('UPDATE san_pham SET ma_sp=?,ten_sp=?,don_vi=?,don_gia_ban=?,mo_ta=? WHERE id=?')
                   ->execute([$ma_sp, $ten_sp, $don_vi, $don_gia_ban, $mo_ta, $id]);
                setFlash('success', 'Cập nhật sản phẩm thành công.');
            } else {
                $db->prepare('INSERT INTO san_pham (ma_sp,ten_sp,don_vi,don_gia_ban,mo_ta) VALUES (?,?,?,?,?)')
                   ->execute([$ma_sp, $ten_sp, $don_vi, $don_gia_ban, $mo_ta]);
                setFlash('success', 'Thêm sản phẩm thành công.');
            }
            header('Location: san_pham.php'); exit;
        } catch (\PDOException $e) {
            $errors[] = $e->getCode() === '23000' ? 'Mã sản phẩm đã tồn tại.' : $e->getMessage();
        }
    }
}

if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    try {
        $db->prepare('DELETE FROM san_pham WHERE id=?')->execute([(int)$_GET['delete']]);
        setFlash('success', 'Đã xoá sản phẩm.');
    } catch (\PDOException $e) {
        setFlash('error', 'Không thể xoá: sản phẩm đang được sử dụng.');
    }
    header('Location: san_pham.php'); exit;
}

if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $editItem = $db->prepare('SELECT * FROM san_pham WHERE id=?');
    $editItem->execute([(int)$_GET['edit']]);
    $editItem = $editItem->fetch();
}

$search  = trim($_GET['q'] ?? '');
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$where = $search ? 'WHERE ma_sp LIKE ? OR ten_sp LIKE ?' : '';
$params = $search ? ["%$search%", "%$search%"] : [];
$cntStmt = $db->prepare("SELECT COUNT(*) FROM san_pham $where");
$cntStmt->execute($params);
$total = (int)$cntStmt->fetchColumn();
$pg = paginate($total, $page, $perPage, '');
$dataStmt = $db->prepare("SELECT * FROM san_pham $where ORDER BY ma_sp LIMIT {$perPage} OFFSET {$pg['offset']}");
$dataStmt->execute($params);
$items = $dataStmt->fetchAll();

include __DIR__ . '/../../includes/header.php';
echo flashMessage();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h5 class="mb-0 fw-bold"><i class="fas fa-cube me-2 text-primary"></i>Danh mục Sản phẩm</h5>
  <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#formModal">
    <i class="fas fa-plus me-1"></i>Thêm sản phẩm
  </button>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e) echo "<li>".htmlspecialchars($e)."</li>"; ?></ul></div>
<?php endif; ?>

<form class="row g-2 mb-3">
  <div class="col-auto flex-grow-1">
    <input type="text" name="q" class="form-control form-control-sm"
           placeholder="Tìm theo mã, tên sản phẩm..." value="<?= htmlspecialchars($search) ?>">
  </div>
  <div class="col-auto">
    <button class="btn btn-sm btn-secondary"><i class="fas fa-search me-1"></i>Tìm</button>
    <?php if ($search): ?><a href="san_pham.php" class="btn btn-sm btn-outline-secondary">Xoá lọc</a><?php endif; ?>
  </div>
</form>

<div class="card border-0 shadow-sm">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover mb-0 small">
        <thead class="table-light">
          <tr><th>#</th><th>Mã SP</th><th>Tên sản phẩm</th><th>ĐVT</th>
              <th class="text-end">Tồn kho</th><th class="text-end">Giá bán</th>
              <th>Mô tả</th><th class="text-center">Thao tác</th></tr>
        </thead>
        <tbody>
          <?php foreach ($items as $i => $row): ?>
          <tr>
            <td><?= $pg['offset'] + $i + 1 ?></td>
            <td class="fw-medium"><?= htmlspecialchars($row['ma_sp']) ?></td>
            <td><?= htmlspecialchars($row['ten_sp']) ?></td>
            <td><?= htmlspecialchars($row['don_vi']) ?></td>
            <td class="text-end"><?= number_format((float)$row['ton_kho'], 3) ?></td>
            <td class="text-end"><?= number_format((float)$row['don_gia_ban']) ?> ₫</td>
            <td><?= htmlspecialchars($row['mo_ta'] ?? '') ?></td>
            <td class="text-center">
              <a href="?edit=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary py-0 px-1"><i class="fas fa-edit"></i></a>
              <a href="?delete=<?= $row['id'] ?>" class="btn btn-sm btn-outline-danger py-0 px-1"
                 onclick="return confirm('Xoá sản phẩm này?')"><i class="fas fa-trash"></i></a>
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

<?php if ($pg['total_pages'] > 1): ?>
<nav class="mt-3"><ul class="pagination pagination-sm justify-content-end mb-0">
  <?php for ($p = 1; $p <= $pg['total_pages']; $p++): ?>
  <li class="page-item <?= $p === $pg['current'] ? 'active' : '' ?>">
    <a class="page-link" href="?q=<?= urlencode($search) ?>&page=<?= $p ?>"><?= $p ?></a>
  </li>
  <?php endfor; ?>
</ul></nav>
<?php endif; ?>

<!-- Modal -->
<div class="modal fade" id="formModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="post" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><?= $editItem ? 'Sửa' : 'Thêm' ?> sản phẩm</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="action" value="<?= $editItem ? 'edit' : 'add' ?>">
        <input type="hidden" name="id" value="<?= $editItem['id'] ?? '' ?>">
        <div class="mb-3">
          <label class="form-label">Mã SP <span class="text-danger">*</span></label>
          <input type="text" name="ma_sp" class="form-control" required
                 value="<?= htmlspecialchars($editItem['ma_sp'] ?? '') ?>">
        </div>
        <div class="mb-3">
          <label class="form-label">Tên sản phẩm <span class="text-danger">*</span></label>
          <input type="text" name="ten_sp" class="form-control" required
                 value="<?= htmlspecialchars($editItem['ten_sp'] ?? '') ?>">
        </div>
        <div class="row g-2">
          <div class="col-6">
            <label class="form-label">Đơn vị tính</label>
            <input type="text" name="don_vi" class="form-control"
                   value="<?= htmlspecialchars($editItem['don_vi'] ?? 'cái') ?>">
          </div>
          <div class="col-6">
            <label class="form-label">Giá bán (₫)</label>
            <input type="number" name="don_gia_ban" class="form-control" min="0"
                   value="<?= htmlspecialchars($editItem['don_gia_ban'] ?? '0') ?>">
          </div>
        </div>
        <div class="mt-3">
          <label class="form-label">Mô tả</label>
          <textarea name="mo_ta" class="form-control" rows="2"><?= htmlspecialchars($editItem['mo_ta'] ?? '') ?></textarea>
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
