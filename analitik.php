<?php
session_start();
if (!isset($_SESSION["id_admin"])) {
  header("Location: login.php");
  exit;
}

require_once __DIR__ . "/koneksi.php";

// Angka ringkasan
$total_stok = (int) $koneksi->query("SELECT COALESCE(SUM(jumlah_kantong),0) AS t FROM stok_darah")->fetch_assoc()["t"];
$stok_kritis = (int) $koneksi->query("SELECT COUNT(*) AS t FROM stok_darah WHERE jumlah_kantong < 10")->fetch_assoc()["t"];
$total_minta = (int) $koneksi->query("SELECT COUNT(*) AS t FROM permintaan_darurat")->fetch_assoc()["t"];
$total_donor = (int) $koneksi->query("SELECT COUNT(*) AS t FROM pendonor WHERE status_aktif = 1")->fetch_assoc()["t"];

// Grafik stok per golongan
$label_stok = [];
$nilai_stok = [];
$warna_stok = [];
$r = $koneksi->query("SELECT golongan_darah, rhesus, jumlah_kantong FROM stok_darah ORDER BY id_stok");
while ($b = $r->fetch_assoc()) {
  $j = (int) $b["jumlah_kantong"];
  $label_stok[] = $b["golongan_darah"] . $b["rhesus"];
  $nilai_stok[] = $j;
  $warna_stok[] = $j >= 20 ? "#1f9d6b" : ($j >= 10 ? "#e29a00" : "#d62839");
}

// Tren stok total 7 hari (dihitung mundur dari stok sekarang memakai riwayat_stok)
$hari_tren = 7;
$perubahan = [];
$r = $koneksi->query(
  "SELECT DATE(waktu_perubahan) AS tgl, SUM(jumlah_sesudah - jumlah_sebelum) AS selisih
   FROM riwayat_stok
   WHERE waktu_perubahan >= DATE_SUB(CURDATE(), INTERVAL " . ($hari_tren - 1) . " DAY)
   GROUP BY DATE(waktu_perubahan)"
);
while ($b = $r->fetch_assoc()) {
  $perubahan[$b["tgl"]] = (int) $b["selisih"];
}
$label_tren = [];
$nilai_tren = [];
$total_hari = $total_stok;
for ($i = 0; $i < $hari_tren; $i++) {
  $tgl = date("Y-m-d", strtotime("-$i day"));
  array_unshift($label_tren, date("d/m", strtotime($tgl)));
  array_unshift($nilai_tren, $total_hari);
  $total_hari -= ($perubahan[$tgl] ?? 0);
}

// Permintaan darurat per minggu (4 minggu terakhir)
$label_minggu = [];
$nilai_minggu = [];
for ($i = 3; $i >= 0; $i--) {
  $mulai = date("Y-m-d", strtotime("-" . (($i + 1) * 7 - 1) . " day"));
  $akhir = date("Y-m-d", strtotime("-" . ($i * 7) . " day"));
  $stmt = $koneksi->prepare("SELECT COUNT(*) AS t FROM permintaan_darurat WHERE DATE(dibuat_pada) BETWEEN ? AND ?");
  $stmt->bind_param("ss", $mulai, $akhir);
  $stmt->execute();
  $label_minggu[] = "Mgg " . (4 - $i);
  $nilai_minggu[] = (int) $stmt->get_result()->fetch_assoc()["t"];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Analitik - SIGAP Darah</title>
  <link rel="stylesheet" href="style.css">
  <link rel="stylesheet" href="home.css">
  <script>document.documentElement.classList.add("js");</script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js" defer></script>
</head>
<body class="home">
  <?php include "navbar.php"; ?>

  <header class="page-head">
    <h1 data-hero>Analitik.</h1>
    <p class="reveal">Ringkasan stok dan permintaan.</p>
  </header>

  <main class="admin-wrap reveal">
    <div class="ringkas">
      <div class="angka"><small>Total stok</small><strong><?= $total_stok ?><span>kantong</span></strong></div>
      <div class="angka"><small>Golongan kritis</small><strong style="color:var(--kritis);"><?= $stok_kritis ?><span>golongan</span></strong></div>
      <div class="angka"><small>Permintaan</small><strong><?= $total_minta ?></strong></div>
      <div class="angka"><small>Pendonor</small><strong style="color:var(--aman);"><?= $total_donor ?><span>orang</span></strong></div>
    </div>

    <div class="grafik-grid">
      <section class="card lebar">
        <h2>Stok per golongan</h2>
        <div class="kotak-grafik"><canvas id="grafikStok"></canvas></div>
      </section>
      <section class="card">
        <h2>Tren stok <small>(7 hari)</small></h2>
        <div class="kotak-grafik"><canvas id="grafikTren"></canvas></div>
      </section>
      <section class="card">
        <h2>Permintaan <small>(per minggu)</small></h2>
        <div class="kotak-grafik"><canvas id="grafikMinggu"></canvas></div>
      </section>
    </div>
  </main>

  <script>
    window.addEventListener("load", function () {
      if (typeof Chart === "undefined") return;

      Chart.defaults.font.family = '"Plus Jakarta Sans", sans-serif';
      Chart.defaults.color = "#5d6f7e";
      var garis = { color: "rgba(15,42,67,.07)" };
      var dasar = { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } };

      new Chart(document.getElementById("grafikStok"), {
        type: "bar",
        data: {
          labels: <?= json_encode($label_stok) ?>,
          datasets: [{ data: <?= json_encode($nilai_stok) ?>, backgroundColor: <?= json_encode($warna_stok) ?>, borderRadius: 10, borderSkipped: false }]
        },
        options: Object.assign({}, dasar, { scales: { y: { beginAtZero: true, grid: garis }, x: { grid: { display: false } } } })
      });

      new Chart(document.getElementById("grafikTren"), {
        type: "line",
        data: {
          labels: <?= json_encode($label_tren) ?>,
          datasets: [{
            data: <?= json_encode($nilai_tren) ?>, borderColor: "#d62839", backgroundColor: "rgba(214,40,57,.1)",
            fill: true, tension: .35, pointRadius: 4, pointBackgroundColor: "#d62839"
          }]
        },
        options: Object.assign({}, dasar, { scales: { y: { grid: garis }, x: { grid: { display: false } } } })
      });

      new Chart(document.getElementById("grafikMinggu"), {
        type: "bar",
        data: {
          labels: <?= json_encode($label_minggu) ?>,
          datasets: [{ data: <?= json_encode($nilai_minggu) ?>, backgroundColor: "#0f2a43", borderRadius: 10, borderSkipped: false }]
        },
        options: Object.assign({}, dasar, { scales: { y: { beginAtZero: true, ticks: { precision: 0 }, grid: garis }, x: { grid: { display: false } } } })
      });
    });
  </script>
  <script type="module" src="page.js"></script>
</body>
</html>