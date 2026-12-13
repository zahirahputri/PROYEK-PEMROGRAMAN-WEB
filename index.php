<?php
session_start();
require_once __DIR__ . "/koneksi.php";
if ($koneksi->connect_error) {
  die("Gagal terhubung ke database: " . $koneksi->connect_error);
}

$hasil = $koneksi->query("SELECT golongan_darah, rhesus, jumlah_kantong FROM stok_darah ORDER BY id_stok");
$stok = [];
while ($baris = $hasil->fetch_assoc()) {
  $stok[$baris["golongan_darah"] . $baris["rhesus"]] = (int) $baris["jumlah_kantong"];
}

$kritis = [];
foreach ($stok as $nama => $jumlah) {
  if ($jumlah < 10) $kritis[] = $nama;
}

$total = array_sum($stok);
$total_donor = (int) $koneksi->query("SELECT COUNT(*) AS t FROM pendonor WHERE status_aktif = 1")->fetch_assoc()["t"];

// 4 stok paling sedikit untuk kartu di hero
$terendah = $stok;
asort($terendah);
$terendah = array_slice($terendah, 0, 4, true);

function statusStok($jumlah) {
  if ($jumlah >= 20) return "aman";
  if ($jumlah >= 10) return "menipis";
  return "kritis";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>SIGAP Darah</title>
  <link rel="stylesheet" href="style.css">
  <link rel="stylesheet" href="home.css">
  <script>
    document.documentElement.classList.add("js");
    // Pengaman: kalau skrip animasi tidak jalan dalam 4 detik, tampilkan semua konten
    setTimeout(function () {
      if (!window.__homeOK) document.documentElement.classList.remove("js");
    }, 4000);
  </script>
</head>
<body class="home">
  <?php include "navbar.php"; ?>

  <!-- HERO -->
  <header class="hero">
    <div id="hero-bg"></div>
    <div class="hero-inner">
      <div class="hero-text">
        <div class="eyebrow reveal"><span class="dot"></span> Data simulasi</div>
        <h1 id="hero-title">Cari darah, lebih cepat.</h1>
        <p class="sub reveal">Stok real-time dan pendonor terdekat.</p>
        <div class="ctas reveal">
          <a class="btn btn-primary" href="permintaan.php">Ajukan permintaan</a>
          <a class="btn btn-ghost" href="daftar-donor.php">Daftar donor</a>
        </div>
        <div class="hero-stats reveal">
          <div><strong data-count="<?= $total ?>">0</strong><small>kantong</small></div>
          <div><strong data-count="<?= count($kritis) ?>">0</strong><small>kritis</small></div>
          <div><strong data-count="<?= $total_donor ?>">0</strong><small>pendonor</small></div>
        </div>
      </div>

      <aside class="hero-card reveal">
        <div class="hero-card-head">
          <span>Stok terendah</span>
          <a href="#stok">Semua &rarr;</a>
        </div>
        <?php foreach ($terendah as $nama => $j): ?>
          <?php $st = statusStok($j); $p = min(100, round($j / 40 * 100)); ?>
          <div class="mini" data-status="<?= $st ?>">
            <b><?= htmlspecialchars($nama) ?></b>
            <div class="bar"><span style="--w: <?= $p ?>%"></span></div>
            <em><?= $j ?></em>
          </div>
        <?php endforeach; ?>
      </aside>
    </div>
  </header>

  <!-- STOK -->
  <section class="section" id="stok">
    <div class="wrap">
      <h2 class="title" data-split>Stok hari ini</h2>
      <div class="legend reveal">
        <span data-status="aman"><i></i>Aman &ge; 20</span>
        <span data-status="menipis"><i></i>Menipis 10-19</span>
        <span data-status="kritis"><i></i>Kritis &lt; 10</span>
      </div>

      <div class="stok-grid">
        <?php foreach ($stok as $golongan => $jumlah): ?>
          <?php $status = statusStok($jumlah); $persen = min(100, round($jumlah / 40 * 100)); ?>
          <article class="stok-card reveal" data-status="<?= $status ?>">
            <div class="stok-top">
              <div class="type"><?= htmlspecialchars($golongan) ?></div>
              <div class="pill"><i></i><?= $status ?></div>
            </div>
            <div class="count"><strong><?= $jumlah ?></strong> kantong</div>
            <div class="bar"><span style="--w: <?= $persen ?>%"></span></div>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- FITUR -->
  <section class="section" id="fitur">
    <div class="wrap">
      <h2 class="title" data-split>Cara kerjanya</h2>
      <div class="fitur-grid">
        <article class="fitur reveal">
          <div class="lottie"></div>
          <h3>Stok real-time</h3>
          <p>Dashboard ikut berubah saat petugas update.</p>
        </article>
        <article class="fitur reveal">
          <div class="lottie"></div>
          <h3>Alert otomatis</h3>
          <p>Stok di bawah batas langsung ditandai.</p>
        </article>
        <article class="fitur reveal">
          <div class="lottie"></div>
          <h3>Pendonor terdekat</h3>
          <p>Cocok golongan, siap donor, radius 15 km.</p>
        </article>
      </div>
    </div>
  </section>

  <!-- CTA -->
  <section class="section">
    <div class="wrap">
      <div class="cta">
        <h2 class="title" data-split>Mau bantu? Jadi pendonor.</h2>
        <div class="ctas">
          <a class="btn btn-primary" href="daftar-donor.php">Daftar donor</a>
          <a class="btn btn-ghost" href="permintaan.php">Ajukan permintaan</a>
        </div>
      </div>
    </div>
  </section>

  <footer>SIGAP Darah &middot; prototipe tugas Pemrograman Web</footer>

  <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r134/three.min.js"></scri>
  <script src="https://cdn.jsdelivr.net/npm/vanta@0.5.24/dist/vanta.net.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/lenis@1.1.18/dist/lenis.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/lottie-web/5.12.2/lottie.min.js"></script>
  <script type="module" src="home.js"></script>
</body>
</html>