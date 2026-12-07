
<?php
session_start();

if (!isset($_SESSION['user_id'], $_SESSION['username'])) {
  header('Location: login.php');
  exit;
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
  <main class="container py-5">
    <section class="card mx-auto p-4" style="max-width: 32rem">
      <h1 class="h3">Halaman Admin</h1>
      <p>Selamat datang, <?= htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8') ?>.</p>
      <form action="logout.php" method="post">
        <button class="btn btn-danger" type="submit">Logout</button>
      </form>
    </section>
  </main>
</body>
</html>