<?php
session_start();
if (!isset($_SESSION["id_admin"])) {
  header("Location: login.php");
  exit;
}

require_once __DIR__ . "/koneksi.php";
$pesan = "";
$sukses = false;

function statusStok($jumlah) {
  if ($jumlah >= 20) return "aman";
  if ($jumlah >= 10) return "menipis";
  return "kritis";
}

// Simpan perubahan stok
if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $id_stok = (int) $_POST["id_stok"];
  $jumlah_baru = $_POST["jumlah"];

  if (!ctype_digit($jumlah_baru)) {
    $pesan = "Jumlah harus berupa angka 0 atau lebih.";
  } else {
    $jumlah_baru = (int) $jumlah_baru;

    $stmt = $koneksi->prepare("SELECT golongan_darah, rhesus, jumlah_kantong FROM stok_darah WHERE id_stok = ?");
    $stmt->bind_param("i", $id_stok);
    $stmt->execute();
    $lama = $stmt->get_result()->fetch_assoc();

    if ($lama) {
      $jumlah_lama = (int) $lama["jumlah_kantong"];

      $stmt = $koneksi->prepare("UPDATE stok_darah SET jumlah_kantong = ? WHERE id_stok = ?");
      $stmt->bind_param("ii", $jumlah_baru, $id_stok);
      $stmt->execute();

      $stmt = $koneksi->prepare(
        "INSERT INTO riwayat_stok (id_stok, id_admin, jumlah_sebelum, jumlah_sesudah) VALUES (?, ?, ?, ?)"
      );
      $stmt->bind_param("iiii", $id_stok, $_SESSION["id_admin"], $jumlah_lama, $jumlah_baru);
      $stmt->execute();

      $sukses = true;
      $pesan = "Stok berhasil diperbarui.";

      // Alert kalau menipis atau kritis
      $status_baru = statusStok($jumlah_baru);
      if ($status_baru !== "aman") {
        $teks = "Stok " . $lama["golongan_darah"] . $lama["rhesus"] . " " . $status_baru . ": tersisa " . $jumlah_baru . " kantong";
        $stmt = $koneksi->prepare("INSERT INTO alert_stok (id_stok, level, pesan) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $id_stok, $status_baru, $teks);
        $stmt->execute();
        $pesan = "Stok berhasil diperbarui. Peringatan: " . $teks . ".";
      }
    }
  }
}

$hasil = $koneksi->query("SELECT id_stok, golongan_darah, rhesus, jumlah_kantong FROM stok_darah ORDER BY id_stok");
$peringatan = $koneksi->query("SELECT golongan_darah, rhesus, jumlah_kantong FROM stok_darah WHERE jumlah_kantong < 20 ORDER BY jumlah_kantong");
$pendonor = $koneksi->query(
  "SELECT nama_lengkap, no_wa, golongan_darah, rhesus, alamat, tanggal_donor_terakhir,
          DATEDIFF(CURDATE(), tanggal_donor_terakhir) AS hari_sejak_donor
   FROM pendonor WHERE status_aktif = 1 ORDER BY dibuat_pada DESC"
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin - SIGAP Darah</title>
  <link rel="stylesheet" href="style.css">
  <link rel="stylesheet" href="home.css">
  <script>document.documentElement.classList.add("js");</script>
</head>
<body class="home">
  <?php include "navbar.php"; ?>

  <header class="page-head">
    <h1 data-hero>Admin.</h1>
    <p class="reveal">Halo, <?= htmlspecialchars($_SESSION["nama"]) ?>.</p>
  </header>

  <main class="admin-wrap reveal">
    <?php if ($pesan): ?>
      <div class="notice <?= $sukses ? 'ok' : 'err' ?>" style="margin:0;"><?= htmlspecialchars($pesan) ?></div>
    <?php endif; ?>

    <?php if ($peringatan->num_rows > 0): ?>
      <div class="alert-box">
        Di bawah 20 kantong:
        <?php while ($p = $peringatan->fetch_assoc()): ?>
          <span class="tag"><?= htmlspecialchars($p["golongan_darah"] . $p["rhesus"]) ?> &middot; <?= $p["jumlah_kantong"] ?></span>
        <?php endwhile; ?>
      </div>
    <?php endif; ?>

    <section class="card">
      <h2>Stok</h2>
      <div class="tabel-scroll">
        <table class="tbl">
          <tr><th>Golongan</th><th>Jumlah</th><th>Status</th><th>Ubah</th></tr>
          <?php while ($b = $hasil->fetch_assoc()): ?>
            <?php $st = statusStok((int) $b["jumlah_kantong"]); ?>
            <tr>
              <td class="gol"><?= htmlspecialchars($b["golongan_darah"] . $b["rhesus"]) ?></td>
              <td><?= $b["jumlah_kantong"] ?> kantong</td>
              <td><span class="pill" data-status="<?= $st ?>"><i></i><?= $st ?></span></td>
              <td>
                <form class="form-inline" method="post">
                  <input type="hidden" name="id_stok" value="<?= $b["id_stok"] ?>">
                  <input type="number" name="jumlah" min="0" value="<?= $b["jumlah_kantong"] ?>" required>
                  <button type="submit">Simpan</button>
                </form>
              </td>
            </tr>
          <?php endwhile; ?>
        </table>
      </div>
    </section>

    <section class="card">
      <h2>Pendonor <small>(<?= $pendonor->num_rows ?> orang)</small></h2>
      <div class="tabel-scroll">
        <table class="tbl">
          <tr><th>Nama</th><th>WhatsApp</th><th>Gol.</th><th>Alamat</th><th>Donor terakhir</th><th>Siap?</th></tr>
          <?php if ($pendonor->num_rows === 0): ?>
            <tr><td colspan="6" class="muted">Belum ada pendonor.</td></tr>
          <?php endif; ?>
          <?php while ($d = $pendonor->fetch_assoc()): ?>
            <?php $siap = ($d["tanggal_donor_terakhir"] === null || $d["hari_sejak_donor"] >= 90); ?>
            <tr>
              <td><?= htmlspecialchars($d["nama_lengkap"]) ?></td>
              <td><?= htmlspecialchars($d["no_wa"]) ?></td>
              <td><?= htmlspecialchars($d["golongan_darah"] . $d["rhesus"]) ?></td>
              <td><?= htmlspecialchars($d["alamat"] ?? "-") ?></td>
              <td><?= $d["tanggal_donor_terakhir"] ?? "Belum pernah" ?></td>
              <td><span class="pill" data-status="<?= $siap ? 'aman' : 'kritis' ?>"><i></i><?= $siap ? "Ya" : "Belum" ?></span></td>
            </tr>
          <?php endwhile; ?>
        </table>
      </div>
    </section>
  </main>

  <script type="module" src="page.js"></script>
</body>
</html>