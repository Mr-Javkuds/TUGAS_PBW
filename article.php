<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  require __DIR__ . '/admin.php';
  exit;
}

$destination = 'admin.php';
if (isset($_GET['edit']) && is_string($_GET['edit'])) {
  $destination .= '?edit=' . rawurlencode($_GET['edit']);
}

header('Location: ' . $destination);
exit;
