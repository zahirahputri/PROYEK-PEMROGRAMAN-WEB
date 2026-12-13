<?php
// Pengaturan database. Di hosting, ganti 4 nilai ini dengan data dari panel hosting.
$DB_HOST = "localhost";
$DB_USER = "root";
$DB_PASS = "";
$DB_NAME = "sigap_darah";

date_default_timezone_set("Asia/Jakarta");

try {
  $koneksi = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
  $koneksi->set_charset("utf8mb4");
  $koneksi->query("SET time_zone = '+07:00'");
} catch (mysqli_sql_exception $e) {
  http_response_code(500);
  die("Layanan sedang bermasalah. Coba lagi nanti.");
}