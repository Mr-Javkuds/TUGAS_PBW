<?php
session_start();
include 'koneksi.php';
$theme = $_COOKIE['site-theme'] ?? 'light';
if (!in_array($theme, ['dark', 'light'], true)) {
  $theme = 'light';
}

$loginMessage = null;
$loginSucceeded = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name = $_POST['username'] ?? null;
  $password = $_POST['password'] ?? null;

  if (
    is_string($name) &&
    is_string($password) &&
    trim($name) !== '' &&
    $password !== ''
  ) {
    $name = trim($name);
    $passwordHash = md5($password);
    $statement = $conn->prepare('SELECT id, password FROM user WHERE nama = ? LIMIT 1');
    $statement->bind_param('s', $name);
    $statement->execute();
    $result = $statement->get_result();
    $user = $result->fetch_assoc();

    if ($user !== null && hash_equals($user['password'], $passwordHash)) {
      session_regenerate_id(true);
      $_SESSION['user_id'] = (int) $user['id'];
      $_SESSION['username'] = $name;
      $loginSucceeded = true;
      $loginMessage = 'Login berhasil.';
    } else {
      $loginMessage = 'Username atau password salah.';
    }

    $statement->close();
  } else {
    $loginMessage = 'Username atau password salah.';
  }
}

if ($loginSucceeded) {
  header('Location: admin.php');
  exit;
}
?>
<!doctype html>
<html lang="id" data-bs-theme="<?= htmlspecialchars($theme, ENT_QUOTES, 'UTF-8') ?>">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta name="description" content="Masuk ke akun Yasin Muhammad Yusuf." />
  <title>Login – Yasin Muhammad Yusuf</title>
  <link rel="icon" type="image/png" href="img/logo.png" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" rel="stylesheet" />
  <link rel="preconnect" href="https://api.fontshare.com" />
  <link rel="preconnect" href="https://cdn.fontshare.com" crossorigin />
  <link href="https://api.fontshare.com/v2/css?f[]=switzer@400,500&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="style.css" />
</head>

<body>
  <main class="login-page">
    <section class="login-card" aria-labelledby="login-title">
      <a class="navbar-brand fw-bold d-inline-flex align-items-center gap-2 mb-4" href="index.html">
        <img src="img/logo.png" width="34" height="34" alt="" />Yasin<span class="brand-dot">.</span>
      </a>
      <h1 id="login-title" class="h2 fw-semibold mb-2">Selamat datang</h1>
      <p class="login-description mb-4">Masuk untuk melanjutkan.</p>

      <?php if ($loginMessage !== null): ?>
        <div class="alert <?= $loginSucceeded ? 'alert-success' : 'alert-danger' ?>" role="alert">
          <?= htmlspecialchars($loginMessage, ENT_QUOTES, 'UTF-8') ?>
        </div>
      <?php endif; ?>

      <form action="login.php" method="post">
        <div class="mb-3">
          <label class="form-label" for="username">Username</label>
          <input class="form-control form-control-lg" type="text" id="username" name="username"
            placeholder="Masukkan username" autocomplete="username" required />
        </div>
        <div class="mb-3">
          <label class="form-label" for="password">Password</label>
          <input class="form-control form-control-lg" type="password" id="password" name="password"
            autocomplete="current-password" required />
        </div>
        <div class="form-check mb-4">
          <input class="form-check-input" type="checkbox" id="remember" name="remember" />
          <label class="form-check-label" for="remember">Ingat saya</label>
        </div>
        <button class="btn btn-primary btn-lg w-100" type="submit">Masuk</button>
      </form>

      <p class="text-center mt-4 mb-0">
        <a class="login-back-link" href="index.html"><i class="bi bi-arrow-left me-2" aria-hidden="true"></i>Kembali
          ke beranda</a>
      </p>
      <p class="text-center mt-2 mb-0">
        <a class="login-back-link" href="register.php">Belum punya akun? Daftar</a>
      </p>
    </section>
  </main>
</body>

</html>