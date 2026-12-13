<?php
session_start();
require_once __DIR__ . "/koneksi.php";
$pesan = "";
$sukses = false;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $nama   = trim($_POST["nama_lengkap"]);
  $wa     = preg_replace("/[\s\-]/", "", $_POST["no_wa"]);
  $lahir  = $_POST["tanggal_lahir"];
  $gol    = $_POST["golongan_darah"] ?? "";
  $rhesus = $_POST["rhesus"] ?? "";
  $terakhir = $_POST["tanggal_donor_terakhir"] !== "" ? $_POST["tanggal_donor_terakhir"] : null;
  $alamat = trim($_POST["alamat"]);
  $lat    = $_POST["latitude"] !== "" ? $_POST["latitude"] : null;
  $lng    = $_POST["longitude"] !== "" ? $_POST["longitude"] : null;

  $hari_ini = new DateTime("today");
  $umur = (new DateTime($lahir))->diff($hari_ini)->y;

  if ($nama === "") {
    $pesan = "Nama tidak boleh kosong.";
  } elseif (!preg_match("/^(08|628)[0-9]{8,12}$/", $wa)) {
    $pesan = "Nomor WhatsApp tidak valid. Contoh: 081234567890.";
  } elseif (new DateTime($lahir) > $hari_ini || $umur < 17) {
    $pesan = "Umur minimal untuk mendonor adalah 17 tahun.";
  } elseif (!in_array($gol, ["A", "B", "AB", "O"]) || !in_array($rhesus, ["+", "-"])) {
    $pesan = "Golongan darah atau rhesus tidak valid.";
  } elseif ($terakhir !== null && new DateTime($terakhir) > $hari_ini) {
    $pesan = "Tanggal donor terakhir tidak boleh di masa depan.";
  } else {
    $cek = $koneksi->prepare("SELECT id_pendonor FROM pendonor WHERE no_wa = ?");
    $cek->bind_param("s", $wa);
    $cek->execute();
    if ($cek->get_result()->num_rows > 0) {
      $pesan = "Nomor WhatsApp ini sudah terdaftar.";
    } else {
      $stmt = $koneksi->prepare(
        "INSERT INTO pendonor (nama_lengkap, no_wa, tanggal_lahir, golongan_darah, rhesus, alamat, latitude, longitude, tanggal_donor_terakhir)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
      );
      $stmt->bind_param("sssssssss", $nama, $wa, $lahir, $gol, $rhesus, $alamat, $lat, $lng, $terakhir);
      $stmt->execute();
      $pesan = "Terima kasih, " . $nama . "! Kamu sudah terdaftar sebagai pendonor.";
      $sukses = true;
    }
  }
}

// Isian dipertahankan kalau error, dikosongkan kalau sukses
$isi = function ($k) use ($sukses) { return $sukses ? "" : htmlspecialchars($_POST[$k] ?? ""); };
$g  = $sukses ? "A" : ($_POST["golongan_darah"] ?? "A");
$rh = $sukses ? "+" : ($_POST["rhesus"] ?? "+");
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Daftar Pendonor - SIGAP Darah</title>
  <link rel="stylesheet" href="style.css">
  <link rel="stylesheet" href="home.css">
  <script>document.documentElement.classList.add("js");</script>
</head>
<body class="home">
  <?php include "navbar.php"; ?>

  <header class="page-head">
    <h1 data-hero>Jadi pendonor.</h1>
    <p class="reveal">Daftar sekali, dihubungi saat ada yang cocok.</p>
  </header>

  <main class="panel-form reveal">
    <?php if ($pesan): ?>
      <div class="notice <?= $sukses ? 'ok' : 'err' ?>"><?= htmlspecialchars($pesan) ?></div>
    <?php endif; ?>

    <form method="post">
      <div class="f">
        <label for="nama_lengkap">Nama lengkap</label>
        <input type="text" id="nama_lengkap" name="nama_lengkap" value="<?= $isi("nama_lengkap") ?>" required>
      </div>

      <div class="baris-2">
        <div class="f">
          <label for="no_wa">Nomor WhatsApp</label>
          <input type="text" id="no_wa" name="no_wa" placeholder="08xxxxxxxxxx" inputmode="numeric" value="<?= $isi("no_wa") ?>" required>
        </div>
        <div class="f">
          <label for="tanggal_lahir">Tanggal lahir</label>
          <input type="date" id="tanggal_lahir" name="tanggal_lahir" value="<?= $isi("tanggal_lahir") ?>" required>
        </div>
      </div>

      <div class="f">
        <span class="lbl">Golongan darah</span>
        <div class="opsi-group">
          <?php foreach (["A", "B", "AB", "O"] as $o): ?>
            <label class="opsi"><input type="radio" name="golongan_darah" value="<?= $o ?>" <?= $g === $o ? "checked" : "" ?>><span><?= $o ?></span></label>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="f">
        <span class="lbl">Rhesus</span>
        <div class="opsi-group">
          <label class="opsi"><input type="radio" name="rhesus" value="+" <?= $rh === "+" ? "checked" : "" ?>><span>Positif (+)</span></label>
          <label class="opsi"><input type="radio" name="rhesus" value="-" <?= $rh === "-" ? "checked" : "" ?>><span>Negatif (-)</span></label>
        </div>
      </div>

      <div class="f">
        <label for="tanggal_donor_terakhir">Donor terakhir <small>(kosongkan jika belum pernah)</small></label>
        <input type="date" id="tanggal_donor_terakhir" name="tanggal_donor_terakhir" value="<?= $isi("tanggal_donor_terakhir") ?>">
      </div>

      <div class="f">
        <label for="alamat">Alamat</label>
        <input type="text" id="alamat" name="alamat" placeholder="Contoh: Purwokerto" value="<?= $isi("alamat") ?>">
      </div>

      <input type="hidden" name="latitude" id="latitude" value="<?= $isi("latitude") ?>">
      <input type="hidden" name="longitude" id="longitude" value="<?= $isi("longitude") ?>">
      <button type="button" class="btn-lokasi" id="btn-lokasi">Gunakan lokasi saya</button>
      <span class="info-lokasi" id="info-lokasi"></span>

      <button type="submit" class="btn-submit">Daftar</button>
    </form>
  </main>

  <div class="syarat reveal">
    <ul>
      <li>Usia 17+</li>
      <li>Sehat</li>
      <li>Jeda donor 90 hari</li>
      <li>WhatsApp aktif</li>
    </ul>
  </div>

  <p class="catatan reveal">Prototipe tugas Pemrograman Web</p>

  <script>
    // Tombol lokasi: minta izin lokasi, simpan angkanya di kotak tersembunyi
    document.getElementById("btn-lokasi").addEventListener("click", function () {
      var info = document.getElementById("info-lokasi");
      if (!navigator.geolocation) { info.textContent = "Browser tidak mendukung lokasi."; return; }
      info.textContent = "Mencari lokasi...";
      navigator.geolocation.getCurrentPosition(
        function (p) {
          document.getElementById("latitude").value = p.coords.latitude;
          document.getElementById("longitude").value = p.coords.longitude;
          info.textContent = "Lokasi tersimpan.";
        },
        function () { info.textContent = "Lokasi ditolak. Isi alamat saja."; }
      );
    });
  </script>
  <script type="module" src="page.js"></script>
</body>
</html>