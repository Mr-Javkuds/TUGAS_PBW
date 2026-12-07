<?php
session_start();
include 'koneksi.php';

$theme = $_COOKIE['site-theme'] ?? 'light';
if (!in_array($theme, ['dark', 'light'], true)) {
  $theme = 'light';
}

$registerMessage = null;
$registerSucceeded = false;
$name = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $submittedName = $_POST['username'] ?? null;
  $password = $_POST['password'] ?? null;
  $confirmPassword = $_POST['confirm_password'] ?? null;

  if (
    !is_string($submittedName) ||
    !is_string($password) ||
    !is_string($confirmPassword)
  ) {
    $registerMessage = 'Data registrasi tidak valid.';
  } else {
    $name = trim($submittedName);

    if ($name === '' || $password === '') {
      $registerMessage = 'Username dan password wajib diisi.';
    } elseif ($password !== $confirmPassword) {
      $registerMessage = 'Konfirmasi password tidak cocok.';
    } else {
      $checkUser = $conn->prepare('SELECT id FROM user WHERE nama = ? LIMIT 1');
      $checkUser->bind_param('s', $name);
      $checkUser->execute();
      $existingUser = $checkUser->get_result();

      if ($existingUser->num_rows > 0) {
        $registerMessage = 'Username sudah digunakan.';
      } else {
        $hashedPassword = md5($password);
        $role = 'user';
        $insertUser = $conn->prepare('INSERT INTO user (nama, role, password) VALUES (?, ?, ?)');
        $insertUser->bind_param('sss', $name, $role, $hashedPassword);
        $insertUser->execute();

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $conn->insert_id;
        $_SESSION['username'] = $name;
        $registerSucceeded = true;
        $registerMessage = 'Registrasi berhasil.';
      }

      $checkUser->close();
    }
  }
}

if ($registerSucceeded) {
  header('Location: admin.php');
  exit;
}
?>
<!doctype html>
<html lang="id" data-bs-theme="<?= htmlspecialchars($theme, ENT_QUOTES, 'UTF-8') ?>">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta name="description" content="Buat akun Yasin Muhammad Yusuf." />
  <title>Daftar – Yasin Muhammad Yusuf</title>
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
    <section class="login-card" aria-labelledby="register-title">
      <a class="navbar-brand fw-bold d-inline-flex align-items-center gap-2 mb-4" href="index.html">
        <img src="img/logo.png" width="34" height="34" alt="" />Yasin<span class="brand-dot">.</span>
      </a>
      <h1 id="register-title" class="h2 fw-semibold mb-2">Buat akun</h1>
      <p class="login-description mb-4">Daftar untuk melanjutkan.</p>

      <?php if ($registerMessage !== null): ?>
        <div class="alert <?= $registerSucceeded ? 'alert-success' : 'alert-danger' ?>" role="alert">
          <?= htmlspecialchars($registerMessage, ENT_QUOTES, 'UTF-8') ?>
        </div>
      <?php endif; ?>

      <form action="register.php" method="post">
        <div class="mb-3">
          <label class="form-label" for="username">Username</label>
          <input class="form-control form-control-lg" type="text" id="username" name="username"
            placeholder="Masukkan username" autocomplete="username" required
            value="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>" />
        </div>
        <div class="mb-3">
          <label class="form-label" for="password">Password</label>
          <input class="form-control form-control-lg" type="password" id="password" name="password"
            autocomplete="new-password" required />
        </div>
        <div class="mb-4">
          <label class="form-label" for="confirm_password">Konfirmasi password</label>
          <input class="form-control form-control-lg" type="password" id="confirm_password" name="confirm_password"
            autocomplete="new-password" required />
        </div>
        <button class="btn btn-primary btn-lg w-100" type="submit">Daftar</button>
      </form>

      <p class="text-center mt-4 mb-0">
        <a class="login-back-link" href="login.php">Sudah punya akun? Masuk</a>
      </p>
    </section>
  </main>
</body>

</html>