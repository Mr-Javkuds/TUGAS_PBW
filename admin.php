<?php
session_start();

if (!isset($_SESSION['user_id'], $_SESSION['username'])) {
  header('Location: login.php');
  exit;
}

include 'koneksi.php';

function escapeArticleValue($value)
{
  return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

if (!isset($_SESSION['article_csrf_token'])) {
  $_SESSION['article_csrf_token'] = bin2hex(random_bytes(32));
}

$message = null;
$messageType = 'danger';
$formData = [
  'id' => '',
  'judul' => '',
  'tanggal' => date('Y-m-d'),
  'text' => '',
  'gmbr' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $token = $_POST['csrf_token'] ?? null;
  $action = $_POST['action'] ?? null;

  if (
    !is_string($token) ||
    !hash_equals($_SESSION['article_csrf_token'], $token) ||
    !is_string($action)
  ) {
    $message = 'Permintaan tidak valid. Muat ulang halaman lalu coba lagi.';
  } elseif ($action === 'delete') {
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

    if (!$id || $id < 1) {
      $message = 'Artikel yang dipilih tidak valid.';
    } else {
      $statement = $conn->prepare('DELETE FROM article WHERE id = ?');
      $statement->bind_param('i', $id);
      $statement->execute();
      $statement->close();

      $_SESSION['article_flash'] = 'Artikel berhasil dihapus.';
      header('Location: admin.php');
      exit;
    }
  } elseif ($action === 'save') {
    $rawId = $_POST['id'] ?? '';
    $judul = $_POST['judul'] ?? null;
    $tanggal = $_POST['tanggal'] ?? null;
    $text = $_POST['text'] ?? null;
    $gmbr = $_POST['gmbr'] ?? null;

    if (
      !is_string($rawId) ||
      !is_string($judul) ||
      !is_string($tanggal) ||
      !is_string($text) ||
      !is_string($gmbr)
    ) {
      $message = 'Data artikel tidak valid.';
    } else {
      $formData = [
        'id' => $rawId,
        'judul' => trim($judul),
        'tanggal' => $tanggal,
        'text' => trim($text),
        'gmbr' => trim($gmbr),
      ];

      $id = $rawId === '' ? null : filter_var($rawId, FILTER_VALIDATE_INT);
      $validDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) === 1;
      if ($validDate) {
        [$year, $month, $day] = array_map('intval', explode('-', $tanggal));
        $validDate = checkdate($month, $day, $year);
      }

      if ($rawId !== '' && (!$id || $id < 1)) {
        $message = 'Artikel yang dipilih tidak valid.';
      } elseif ($formData['judul'] === '' || $formData['text'] === '' || !$validDate) {
        $message = 'Judul, tanggal yang valid, dan isi artikel wajib diisi.';
      } elseif (
        mb_strlen($formData['judul'], 'UTF-8') > 50 ||
        mb_strlen($formData['text'], 'UTF-8') > 50 ||
        mb_strlen($formData['gmbr'], 'UTF-8') > 50
      ) {
        $message = 'Judul, isi, dan lokasi gambar maksimal 50 karakter.';
      } else {
        if ($id === null) {
          $statement = $conn->prepare('INSERT INTO article (judul, tanggal, `text`, gmbr) VALUES (?, ?, ?, ?)');
          $statement->bind_param('ssss', $formData['judul'], $formData['tanggal'], $formData['text'], $formData['gmbr']);
          $statement->execute();
          $statement->close();
          $_SESSION['article_flash'] = 'Artikel berhasil ditambahkan.';
        } else {
          $statement = $conn->prepare('UPDATE article SET judul = ?, tanggal = ?, `text` = ?, gmbr = ? WHERE id = ?');
          $statement->bind_param('ssssi', $formData['judul'], $formData['tanggal'], $formData['text'], $formData['gmbr'], $id);
          $statement->execute();
          $statement->close();
          $_SESSION['article_flash'] = 'Artikel berhasil diperbarui.';
        }

        header('Location: admin.php');
        exit;
      }
    }
  } else {
    $message = 'Aksi tidak dikenali.';
  }
}

if (isset($_SESSION['article_flash'])) {
  $message = $_SESSION['article_flash'];
  $messageType = 'success';
  unset($_SESSION['article_flash']);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['edit'])) {
  $editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);

  if (!$editId || $editId < 1) {
    $message = 'Artikel yang dipilih tidak valid.';
  } else {
    $statement = $conn->prepare('SELECT id, judul, tanggal, `text`, gmbr FROM article WHERE id = ?');
    $statement->bind_param('i', $editId);
    $statement->execute();
    $result = $statement->get_result();
    $articleToEdit = $result->fetch_assoc();
    $statement->close();

    if ($articleToEdit === null) {
      $message = 'Artikel tidak ditemukan.';
    } else {
      $formData = $articleToEdit;
    }
  }
}

$articles = $conn->query('SELECT id, judul, tanggal, `text`, gmbr FROM article ORDER BY tanggal DESC, id DESC');
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin – Kelola Artikel</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
  <main class="container py-5">
    <header class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
      <div>
        <h1 class="h2 mb-1">Halaman Admin</h1>
        <p class="text-body-secondary mb-0">Selamat datang, <?= escapeArticleValue($_SESSION['username']) ?>.</p>
      </div>
      <form action="logout.php" method="post">
        <button class="btn btn-outline-danger" type="submit">Logout</button>
      </form>
    </header>

    <?php if ($message !== null): ?>
      <div class="alert alert-<?= escapeArticleValue($messageType) ?>" role="alert">
        <?= escapeArticleValue($message) ?>
      </div>
    <?php endif; ?>

    <section class="card mb-4" aria-labelledby="form-title">
      <div class="card-body">
        <h2 id="form-title" class="h4"><?= $formData['id'] !== '' ? 'Ubah artikel' : 'Tambah artikel' ?></h2>
        <form action="admin.php" method="post">
          <input type="hidden" name="csrf_token" value="<?= escapeArticleValue($_SESSION['article_csrf_token']) ?>">
          <input type="hidden" name="action" value="save">
          <input type="hidden" name="id" value="<?= escapeArticleValue($formData['id']) ?>">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label" for="judul">Judul</label>
              <input class="form-control" type="text" id="judul" name="judul" maxlength="50" required
                value="<?= escapeArticleValue($formData['judul']) ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label" for="tanggal">Tanggal</label>
              <input class="form-control" type="date" id="tanggal" name="tanggal" required
                value="<?= escapeArticleValue($formData['tanggal']) ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label" for="text">Isi artikel (maksimal 50 karakter)</label>
              <textarea class="form-control" id="text" name="text" maxlength="50" rows="3" required><?= escapeArticleValue($formData['text']) ?></textarea>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="gmbr">Lokasi gambar (opsional, maksimal 50 karakter)</label>
              <input class="form-control" type="text" id="gmbr" name="gmbr" maxlength="50"
                value="<?= escapeArticleValue($formData['gmbr']) ?>">
            </div>
          </div>
          <div class="mt-3 d-flex gap-2">
            <button class="btn btn-primary" type="submit"><?= $formData['id'] !== '' ? 'Simpan perubahan' : 'Tambah artikel' ?></button>
            <?php if ($formData['id'] !== ''): ?>
              <a class="btn btn-outline-secondary" href="admin.php">Batal</a>
            <?php endif; ?>
          </div>
        </form>
      </div>
    </section>

    <section aria-labelledby="articles-title">
      <h2 id="articles-title" class="h4 mb-3">Daftar artikel</h2>
      <div class="table-responsive">
        <table class="table table-striped table-bordered align-middle">
          <thead class="table-light">
            <tr>
              <th scope="col">Judul</th>
              <th scope="col">Tanggal</th>
              <th scope="col">Isi</th>
              <th scope="col">Gambar</th>
              <th scope="col">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($articles->num_rows === 0): ?>
              <tr><td class="text-center text-body-secondary" colspan="5">Belum ada artikel.</td></tr>
            <?php else: ?>
              <?php while ($article = $articles->fetch_assoc()): ?>
                <tr>
                  <td><?= escapeArticleValue($article['judul']) ?></td>
                  <td><?= escapeArticleValue($article['tanggal']) ?></td>
                  <td><?= escapeArticleValue($article['text']) ?></td>
                  <td><?= escapeArticleValue($article['gmbr']) ?></td>
                  <td>
                    <div class="d-flex gap-2">
                      <a class="btn btn-sm btn-outline-primary" href="admin.php?edit=<?= (int) $article['id'] ?>">Ubah</a>
                      <form action="admin.php" method="post" onsubmit="return confirm('Hapus artikel ini?');">
                        <input type="hidden" name="csrf_token" value="<?= escapeArticleValue($_SESSION['article_csrf_token']) ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $article['id'] ?>">
                        <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  </main>
</body>
</html>
