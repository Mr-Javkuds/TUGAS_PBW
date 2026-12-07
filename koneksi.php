<?php

// timezone
date_default_timezone_set('Asia/Jakarta');

$host = 'localhost';
$dbname = 'journy';
$port = '3306';
$username = 'root';
$password = '';

// create connection
$conn = new mysqli($host, $username, $password, $dbname, $port);

// check connection
if ($conn->connect_error) {
  die('Koneksi gagal: ' . $conn->connect_error);
}
?>