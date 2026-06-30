<?php
/**
 * Bảng lương
 */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
requireLogin();

$pageTitle = 'Bảng lương';
$db = getDB();
$user = currentUser();

// Lọc tháng/năm
$thang = (int)($_GET['thang'] ?? date('m'));
$nam   = (int)($_GET['nam'] ?? date('Y'));

// Tạo bảng lương tự động từ chấm công
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'generate') {
    $thang_gen = (int)$_POST['thang'];
    $nam_gen   = (int)$_POST['nam'];
    try {
        // Lấy dữ liệu chấm công và nhân viên
        $stmt = $db->prepare(
            "SELECT n.id, n.ma_nv, n.ho_ten, n.luong_co_ban, n.he_so_luong,
                    SUM(CASE WHEN c.loai_ngay='lam_viec' THEN 1 WHEN c.loai_ngay='nua_ngay' THEN 0.5 ELSE 0 END) AS ngay_cong,
                    SUM(COALESCE(c.so_gio_lam,0)) AS tong_gio
             FROM nhan_vien n
             LEFT JOIN cham_cong c ON c.nhan_vien_id=n.id AND c.thang=? AND c.nam=?
             WHERE n.trang_thai = 'dang_lam'
             GROUP BY n.id"
        );
        $stmt->execute([$thang_gen, $nam_gen]);
        $nvList = $stmt->fetchAll();

        $insertStmt = $db->prepare(
            'INSERT INTO bang_luong (nhan_vien_id,thang,nam,so_ngay_cong,so_gio_lam_them,luong_co_ban,
             phu_cap,thuong,khau_tru,luong_lam_them,luong_thuc_linh,trang_thai,nguoi_tao)
             VALUES (?,?,?,?,0,?,0,0,0,0,?,\'nhap\',?)
             ON DUPLICATE KEY UPDATE so_ngay_cong=VALUES(so_ngay_cong), luong_co_ban=VALUES(luong_co_ban),
             luong_thuc_linh=VALUES(luong_thuc_linh)'
        );

        $count = 0;
        foreach ($nvList as $nv) {
            $ngay_cong   = (float)$nv['ngay_cong'];
            $luong_cb    = (float)$nv['luong_co_ban'];
            $he_so       = (float)$nv['he_so_luong'];
            // Tính: lương thực lĩnh = lương cơ bản * hệ số * (ngày công / 26)
            $luong_tl = $luong_cb * $he_so * ($ngay_cong / 26);
            $insertStmt->execute([$nv['id'], $thang_gen, $nam_gen, $ngay_cong, $luong_cb, $luong_tl, $user['id']]);
            $count++;
        }
        setFlash('success', "Đã tạo/cập nhật bảng lương tháng {$thang_gen}/{$nam_gen} cho {$count} nhân viên.");
    } catch (\Exception $e) {
        setFlash('error', 'Lỗi khi tạo bảng lương: ' . $e->getMessage());
    }
    header("Location: index.php?thang={$thang_gen}&nam={$nam_gen}");
    exit;
}

// Lưu bảng lương đã chỉnh sửa
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    $ids       = $_POST['id'] ?? [];
    $phu_caps  = $_POST['phu_cap'] ?? [];
    $thuongs   = $_POST['thuong'] ?? [];
    $khau_trus = $_POST['khau_tru'] ?? [];
    $trang_thais = $_POST['trang_thai'] ?? [];
    $ghi_chus  = $_POST['ghi_chu'] ?? [];

    try {
        $updStmt = $db->prepare(
            'UPDATE bang_luong SET phu_cap=?,thuong=?,khau_tru=?,trang_thai=?,ghi_chu=?,
             luong_thuc_linh=(luong_co_ban*(SELECT he_so_luong FROM nhan_vien WHERE id=bang_luong.nhan_vien_id)*(so_ngay_cong/26))+phu_cap+thuong+luong_lam_them-khau_tru
             WHERE id=?'
        );
        // Simpler approach: recalculate manually
        $getStmt = $db->prepare('SELECT luong_co_ban, so_ngay_cong, luong_lam_them, nhan_vien_id FROM bang_luong WHERE id=?');
        $nvHsStmt = $db->prepare('SELECT he_so_luong FROM nhan_vien WHERE id=?');
        foreach ($ids as $k => $bid) {
            $bid = (int)$bid;
            if (!$bid) continue;
            $getStmt->execute([$bid]);
            $bl = $getStmt->fetch();
            if (!$bl) continue;
            $nvHsStmt->execute([$bl['nhan_vien_id']]);
            $hs = (float)$nvHsStmt->fetchColumn();
            $pc   = (float)($phu_caps[$k] ?? 0);
            $th   = (float)($thuongs[$k] ?? 0);
            $ktr  = (float)($khau_trus[$k] ?? 0);
            $tt   = $_POST['trang_thai'][$k] ?? 'nhap';
            $gc   = trim($_POST['ghi_chu'][$k] ?? '');
            $base = (float)$bl['luong_co_ban'] * $hs * ((float)$bl['so_ngay_cong'] / 26);
            $ltl  = $base + $pc + $th + (float)$bl['luong_lam_them'] - $ktr;
            $db->prepare(
                'UPDATE bang_luong SET phu_cap=?,thuong=?,khau_tru=?,luong_thuc_linh=?,trang_thai=?,ghi_chu=? WHERE id=?'
            )->execute([$pc,$th,$ktr,max(0,$ltl),$tt,$gc,$bid]);
        }
        setFlash('success', 'Đã lưu bảng lương.');
    } catch (\Exception $e) {
        setFlash('error', 'Lỗi khi lưu: ' . $e->getMessage());
    }
    header("Location: index.php?thang={$thang}&nam={$nam}");
    exit;
}

// Lấy dữ liệu bảng lương
$blStmt = $db->prepare(
    "SELECT b.*, n.ma_nv, n.ho_ten, n.chuc_vu, n.phong_ban
     FROM bang_luong b JOIN nhan_vien n ON n.id=b.nhan_vien_id
     WHERE b.thang=? AND b.nam=?
     ORDER BY n.ho_ten"
);
$blStmt->execute([$thang, $nam]);
$bangLuong = $blStmt->fetchAll();

$tongLuong = array_sum(array_column($bangLuong, 'luong_thuc_linh'));

include __DIR__ . '/../../includes/header.php';
echo flashMessage();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h5 class="mb-0 fw-bold"><i class="fas fa-money-bill-wave me-2 text-primary"></i>Bảng lương</h5>
  <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#genModal">
    <i class="fas fa-magic me-1"></i>Tạo bảng lương
  </button>
</div>

<!-- Bộ lọc -->
<form class="row g-2 mb-3 align-items-end">
  <div class="col-auto">
    <label class="form-label small mb-1">Tháng</label>
    <select name="thang" class="form-select form-select-sm">
      <?php for ($m = 1; $m <= 12; $m++): ?>
      <option value="<?= $m ?>" <?= $m === $thang ? 'selected' : '' ?>>Tháng <?= $m ?></option>
      <?php endfor; ?>
    </select>
  </div>
  <div class="col-auto">
    <label class="form-label small mb-1">Năm</label>
    <select name="nam" class="form-select form-select-sm">
      <?php for ($y = date('Y'); $y >= date('Y') - 3; $y--): ?>
      <option value="<?= $y ?>" <?= $y === $nam ? 'selected' : '' ?>><?= $y ?></option>
      <?php endfor; ?>
    </select>
  </div>
  <div class="col-auto">
    <button class="btn btn-sm btn-secondary"><i class="fas fa-filter me-1"></i>Xem</button>
  </div>
</form>

<?php if (!empty($bangLuong)): ?>
<form method="post">
  <input type="hidden" name="action" value="save">
  <div class="d-flex justify-content-between mb-2">
    <div class="text-muted small">Tháng <?= $thang ?>/<?= $nam ?> – <strong><?= count($bangLuong) ?> nhân viên</strong>
      – Tổng lương: <strong class="text-success"><?= number_format($tongLuong) ?> ₫</strong>
    </div>
    <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-save me-1"></i>Lưu thay đổi</button>
  </div>
  <div class="card border-0 shadow-sm">
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover mb-0 small">
          <thead class="table-light">
            <tr>
              <th>#</th><th>Mã NV</th><th>Họ tên</th><th>Phòng ban</th>
              <th class="text-end">Ngày công</th>
              <th class="text-end">Lương CB</th>
              <th style="width:120px">Phụ cấp</th>
              <th style="width:120px">Thưởng</th>
              <th style="width:120px">Khấu trừ</th>
              <th class="text-end">Thực lĩnh</th>
              <th>TT</th>
              <th class="text-center">Ghi chú</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($bangLuong as $i => $bl): ?>
            <input type="hidden" name="id[]" value="<?= $bl['id'] ?>">
            <tr>
              <td><?= $i + 1 ?></td>
              <td><?= htmlspecialchars($bl['ma_nv']) ?></td>
              <td><?= htmlspecialchars($bl['ho_ten']) ?></td>
              <td><?= htmlspecialchars($bl['phong_ban'] ?? '') ?></td>
              <td class="text-end"><?= number_format((float)$bl['so_ngay_cong'], 1) ?></td>
              <td class="text-end"><?= number_format((float)$bl['luong_co_ban']) ?> ₫</td>
              <td><input type="number" name="phu_cap[]" class="form-control form-control-sm" min="0" value="<?= $bl['phu_cap'] ?>"></td>
              <td><input type="number" name="thuong[]" class="form-control form-control-sm" min="0" value="<?= $bl['thuong'] ?>"></td>
              <td><input type="number" name="khau_tru[]" class="form-control form-control-sm" min="0" value="<?= $bl['khau_tru'] ?>"></td>
              <td class="text-end fw-bold text-success"><?= number_format((float)$bl['luong_thuc_linh']) ?> ₫</td>
              <td>
                <select name="trang_thai[]" class="form-select form-select-sm">
                  <?php foreach (['nhap'=>'Nháp','da_duyet'=>'Đã duyệt','da_thanh_toan'=>'Đã TT'] as $v=>$l): ?>
                  <option value="<?= $v ?>" <?= $bl['trang_thai'] === $v ? 'selected' : '' ?>><?= $l ?></option>
                  <?php endforeach; ?>
                </select>
              </td>
              <td><input type="text" name="ghi_chu[]" class="form-control form-control-sm" value="<?= htmlspecialchars($bl['ghi_chu'] ?? '') ?>"></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr class="fw-bold table-light">
              <td colspan="9" class="text-end">Tổng lương thực lĩnh:</td>
              <td class="text-end text-success"><?= number_format($tongLuong) ?> ₫</td>
              <td colspan="2"></td>
            </tr>
          </tfoot>
        </table>
      </div>
    </div>
  </div>
</form>
<?php else: ?>
<div class="alert alert-info">
  <i class="fas fa-info-circle me-2"></i>Chưa có bảng lương cho tháng <?= $thang ?>/<?= $nam ?>.
  Nhấn <strong>Tạo bảng lương</strong> để tự động tạo từ dữ liệu chấm công.
</div>
<?php endif; ?>

<!-- Modal tạo bảng lương -->
<div class="modal fade" id="genModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="post" class="modal-content">
      <input type="hidden" name="action" value="generate">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-magic me-2"></i>Tạo bảng lương tự động</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <p class="text-muted small">Hệ thống sẽ tự động tính lương dựa trên dữ liệu chấm công.</p>
        <div class="row g-3">
          <div class="col-6">
            <label class="form-label">Tháng</label>
            <select name="thang" class="form-select">
              <?php for ($m = 1; $m <= 12; $m++): ?>
              <option value="<?= $m ?>" <?= $m === $thang ? 'selected' : '' ?>>Tháng <?= $m ?></option>
              <?php endfor; ?>
            </select>
          </div>
          <div class="col-6">
            <label class="form-label">Năm</label>
            <select name="nam" class="form-select">
              <?php for ($y = date('Y'); $y >= date('Y') - 2; $y--): ?>
              <option value="<?= $y ?>" <?= $y === $nam ? 'selected' : '' ?>><?= $y ?></option>
              <?php endfor; ?>
            </select>
          </div>
        </div>
        <div class="alert alert-warning mt-3 small">
          <i class="fas fa-exclamation-triangle me-1"></i>
          Nếu bảng lương đã tồn tại, hệ thống sẽ cập nhật số ngày công và lương cơ bản.
          Các điều chỉnh thủ công (phụ cấp, thưởng, khấu trừ) sẽ không bị ảnh hưởng.
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
        <button type="submit" class="btn btn-success"><i class="fas fa-magic me-1"></i>Tạo bảng lương</button>
      </div>
    </form>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
