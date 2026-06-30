<?php
/**
 * Trang đăng nhập
 */
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Nếu đã đăng nhập, chuyển về dashboard
if (!empty($_SESSION['user_id'])) {
    header('Location: modules/dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu.';
    } else {
        $db = getDB();
        $stmt = $db->prepare('SELECT id, username, password, full_name, role FROM users WHERE username = ? AND active = 1');
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['username']  = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['user_role'] = $user['role'];
            header('Location: modules/dashboard.php');
            exit;
        } else {
            $error = 'Tên đăng nhập hoặc mật khẩu không đúng.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Đăng nhập – NTN ERP</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    body { background: #f0f4ff; }
    .login-card {
      max-width: 420px; margin: 100px auto;
      border: none; border-radius: 1rem;
      box-shadow: 0 8px 32px rgba(0,0,0,.12);
    }
    .login-logo { font-size: 2.5rem; color: #0d6efd; }
  </style>
</head>
<body>
<div class="container">
  <div class="card login-card p-4">
    <div class="text-center mb-4">
      <div class="login-logo"><i class="fas fa-industry"></i></div>
      <h4 class="fw-bold mt-2">NTN ERP</h4>
      <p class="text-muted small">Hệ thống quản lý sản xuất</p>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert" data-auto-dismiss>
      <i class="fas fa-exclamation-circle me-1"></i><?= htmlspecialchars($error) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <form method="post" novalidate>
      <div class="mb-3">
        <label class="form-label fw-semibold">Tên đăng nhập</label>
        <div class="input-group">
          <span class="input-group-text"><i class="fas fa-user"></i></span>
          <input type="text" name="username" class="form-control"
                 value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                 placeholder="Nhập tên đăng nhập" autofocus required>
        </div>
      </div>
      <div class="mb-4">
        <label class="form-label fw-semibold">Mật khẩu</label>
        <div class="input-group">
          <span class="input-group-text"><i class="fas fa-lock"></i></span>
          <input type="password" name="password" class="form-control"
                 placeholder="Nhập mật khẩu" required>
        </div>
      </div>
      <button type="submit" class="btn btn-primary w-100">
        <i class="fas fa-sign-in-alt me-2"></i>Đăng nhập
      </button>
    </form>

    <div class="mt-3 text-center text-muted small">
      Tài khoản mặc định: <strong>admin</strong> / <strong>password</strong>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
  document.querySelectorAll('.alert-dismissible[data-auto-dismiss]').forEach(el => {
    setTimeout(() => { bootstrap.Alert.getOrCreateInstance(el)?.close(); }, 4000);
  });
</script>
</body>
</html>
