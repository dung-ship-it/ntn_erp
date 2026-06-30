<?php
/**
 * Quản lý Nhà cung cấp
 */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
requireLogin();

$pageTitle = 'Nhà cung cấp';
$db = getDB();

$errors = [];
$editItem = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action     = $_POST['action'] ?? '';
    $id         = (int)($_POST['id'] ?? 0);
    $ma_ncc     = trim($_POST['ma_ncc'] ?? '');
    $ten_ncc    = trim($_POST['ten_ncc'] ?? '');
    $dia_chi    = trim($_POST['dia_chi'] ?? '');
    $dien_thoai = trim($_POST['dien_thoai'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $nguoi_lh   = trim($_POST['nguoi_lien_he'] ?? '');
    $ghi_chu    = trim($_POST['ghi_chu'] ?? '');

    if ($ma_ncc === '') $errors[] = 'Mã NCC không được để trống.';
    if ($ten_ncc === '') $errors[] = 'Tên NCC không được để trống.';

    if (empty($errors)) {
        try {
            if ($action === 'edit' && $id > 0) {
                $db->prepare('UPDATE nha_cung_cap SET ma_ncc=?,ten_ncc=?,dia_chi=?,dien_thoai=?,email=?,nguoi_lien_he=?,ghi_chu=? WHERE id=?')
                   ->execute([$ma_ncc,$ten_ncc,$dia_chi,$dien_thoai,$email,$nguoi_lh,$ghi_chu,$id]);
                setFlash('success', 'Cập nhật nhà cung cấp thành công.');
            } else {
                $db->prepare('INSERT INTO nha_cung_cap (ma_ncc,ten_ncc,dia_chi,dien_thoai,email,nguoi_lien_he,ghi_chu) VALUES (?,?,?,?,?,?,?)')
                   ->execute([$ma_ncc,$ten_ncc,$dia_chi,$dien_thoai,$email,$nguoi_lh,$ghi_chu]);
                setFlash('success', 'Thêm nhà cung cấp thành công.');
            }
            header('Location: index.php'); exit;
        } catch (\PDOException $e) {
            $errors[] = $e->getCode() === '23000' ? 'Mã NCC đã tồn tại.' : $e->getMessage();
        }
    }
}

if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    try {
        $db->prepare('DELETE FROM nha_cung_cap WHERE id=?')->execute([(int)$_GET['delete']]);
        setFlash('success', 'Đã xoá nhà cung cấp.');
    } catch (\PDOException $e) {
        setFlash('error', 'Không thể xoá: NCC đang được sử dụng.');
    }
    header('Location: index.php'); exit;
}

if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $editItem = $db->prepare('SELECT * FROM nha_cung_cap WHERE id=?');
    $editItem->execute([(int)$_GET['edit']]);
    $editItem = $editItem->fetch();
}

$search = trim($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$where = $search ? 'WHERE ma_ncc LIKE ? OR ten_ncc LIKE ? OR dien_thoai LIKE ?' : '';
$params = $search ? ["%$search%","%$search%","%$search%"] : [];
$cntStmt = $db->prepare("SELECT COUNT(*) FROM nha_cung_cap $where");
$cntStmt->execute($params);
$total = (int)$cntStmt->fetchColumn();
$pg = paginate($total, $page, $perPage, '');
$dataStmt = $db->prepare("SELECT * FROM nha_cung_cap $where ORDER BY ten_ncc LIMIT {$perPage} OFFSET {$pg['offset']}");
$dataStmt->execute($params);
$items = $dataStmt->fetchAll();

include __DIR__ . '/../../includes/header.php';
echo flashMessage();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h5 class="mb-0 fw-bold"><i class="fas fa-handshake me-2 text-primary"></i>Nhà cung cấp</h5>
  <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#formModal">
    <i class="fas fa-plus me-1"></i>Thêm NCC
  </button>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e) echo "<li>".htmlspecialchars($e)."</li>"; ?></ul></div>
<?php endif; ?>

<form class="row g-2 mb-3">
  <div class="col-auto flex-grow-1">
    <input type="text" name="q" class="form-control form-control-sm"
           placeholder="Tìm theo mã, tên, SĐT..." value="<?= htmlspecialchars($search) ?>">
  </div>
  <div class="col-auto">
    <button class="btn btn-sm btn-secondary"><i class="fas fa-search me-1"></i>Tìm</button>
    <?php if ($search): ?><a href="index.php" class="btn btn-sm btn-outline-secondary">Xoá lọc</a><?php endif; ?>
  </div>
</form>

<div class="card border-0 shadow-sm">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover mb-0 small">
        <thead class="table-light">
          <tr><th>#</th><th>Mã NCC</th><th>Tên nhà cung cấp</th><th>SĐT</th><th>Email</th><th>Người LH</th><th>Địa chỉ</th><th class="text-center">Thao tác</th></tr>
        </thead>
        <tbody>
          <?php foreach ($items as $i => $row): ?>
          <tr>
            <td><?= $pg['offset'] + $i + 1 ?></td>
            <td class="fw-medium"><?= htmlspecialchars($row['ma_ncc']) ?></td>
            <td><?= htmlspecialchars($row['ten_ncc']) ?></td>
            <td><?= htmlspecialchars($row['dien_thoai'] ?? '') ?></td>
            <td><?= htmlspecialchars($row['email'] ?? '') ?></td>
            <td><?= htmlspecialchars($row['nguoi_lien_he'] ?? '') ?></td>
            <td><?= htmlspecialchars($row['dia_chi'] ?? '') ?></td>
            <td class="text-center">
              <a href="?edit=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary py-0 px-1"><i class="fas fa-edit"></i></a>
              <a href="?delete=<?= $row['id'] ?>" class="btn btn-sm btn-outline-danger py-0 px-1"
                 onclick="return confirm('Xoá nhà cung cấp này?')"><i class="fas fa-trash"></i></a>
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

<!-- Modal -->
<div class="modal fade" id="formModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <form method="post" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><?= $editItem ? 'Sửa' : 'Thêm' ?> nhà cung cấp</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="action" value="<?= $editItem ? 'edit' : 'add' ?>">
        <input type="hidden" name="id" value="<?= $editItem['id'] ?? '' ?>">
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label">Mã NCC <span class="text-danger">*</span></label>
            <input type="text" name="ma_ncc" class="form-control" required value="<?= htmlspecialchars($editItem['ma_ncc'] ?? '') ?>">
          </div>
          <div class="col-md-8">
            <label class="form-label">Tên nhà cung cấp <span class="text-danger">*</span></label>
            <input type="text" name="ten_ncc" class="form-control" required value="<?= htmlspecialchars($editItem['ten_ncc'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Điện thoại</label>
            <input type="text" name="dien_thoai" class="form-control" value="<?= htmlspecialchars($editItem['dien_thoai'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($editItem['email'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Người liên hệ</label>
            <input type="text" name="nguoi_lien_he" class="form-control" value="<?= htmlspecialchars($editItem['nguoi_lien_he'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Địa chỉ</label>
            <input type="text" name="dia_chi" class="form-control" value="<?= htmlspecialchars($editItem['dia_chi'] ?? '') ?>">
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
