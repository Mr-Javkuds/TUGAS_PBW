<?php
session_start();

if (!isset($_SESSION['user_id'], $_SESSION['username'])) {
  http_response_code(401);
  exit;
}

// memanggil file koneksi
include 'koneksi.php';

if (!isset($_SESSION['article_csrf_token'])) {
  $_SESSION['article_csrf_token'] = bin2hex(random_bytes(32));
}

function escapeSearchValue($value)
{
  return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// memberi highlight (bg-danger-subtle) pada teks yang mengandung keyword
// teks di-escape dulu, lalu keyword dicari tanpa membedakan huruf besar/kecil (mirip str_ireplace)
function highlightKeyword($value, $keyword)
{
  $escaped = escapeSearchValue($value);
  if ($keyword === '') {
    return $escaped;
  }

  $pattern = '/' . preg_quote(escapeSearchValue($keyword), '/') . '/iu';
  return preg_replace($pattern, '<span class="bg-danger-subtle">$0</span>', $escaped);
}

// mengambil keyword yang dikirim (POST) dari Search Box
$keyword = $_POST['keyword'] ?? '';
$keyword = is_string($keyword) ? trim($keyword) : '';

// query pencarian berdasarkan keyword pada field judul, isi (text), tanggal, dan gambar
$like = '%' . $keyword . '%';
$statement = $conn->prepare(
  'SELECT id, judul, tanggal, `text`, gmbr FROM article
   WHERE judul LIKE ? OR `text` LIKE ? OR tanggal LIKE ? OR gmbr LIKE ?
   ORDER BY tanggal DESC, id DESC'
);
$statement->bind_param('ssss', $like, $like, $like, $like);
$statement->execute();
$articles = $statement->get_result();
$statement->close();
?>
<?php if ($articles->num_rows === 0): ?>
  <tr><td class="text-center text-body-secondary" colspan="5">
    <?= $keyword === '' ? 'Belum ada artikel.' : 'Artikel dengan kata kunci tersebut tidak ditemukan.' ?>
  </td></tr>
<?php else: ?>
  <?php while ($article = $articles->fetch_assoc()): ?>
    <tr>
      <td><?= highlightKeyword($article['judul'], $keyword) ?></td>
      <td><?= highlightKeyword($article['tanggal'], $keyword) ?></td>
      <td><?= highlightKeyword($article['text'], $keyword) ?></td>
      <td><?= highlightKeyword($article['gmbr'], $keyword) ?></td>
      <td>
        <div class="d-flex gap-2">
          <a class="btn btn-sm btn-outline-primary" href="admin.php?edit=<?= (int) $article['id'] ?>">Ubah</a>
          <form action="admin.php" method="post" onsubmit="return confirm('Hapus artikel ini?');">
            <input type="hidden" name="csrf_token" value="<?= escapeSearchValue($_SESSION['article_csrf_token']) ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= (int) $article['id'] ?>">
            <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
          </form>
        </div>
      </td>
    </tr>
  <?php endwhile; ?>
<?php endif; ?>
