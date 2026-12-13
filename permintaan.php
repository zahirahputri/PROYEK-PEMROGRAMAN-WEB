<?php
session_start();
require_once __DIR__ . "/koneksi.php";
$pesan = "";
$sukses = false;
$stok_rs = null;
$stok_rs_label = "";

$daftar_rs = $koneksi->query("SELECT id_instansi, nama_instansi FROM udd_rs ORDER BY nama_instansi");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $id_instansi = (int) $_POST["id_instansi"];
  $pemohon = trim($_POST["nama_pemohon"]);
  $wa      = preg_replace("/[\s\-]/", "", $_POST["no_wa_pemohon"]);
  $pasien  = trim($_POST["nama_pasien"]);
  $gol     = $_POST["golongan_darah"] ?? "";
  $rhesus  = $_POST["rhesus"] ?? "";
  $jumlah  = $_POST["jumlah_kantong"];
  $ket     = trim($_POST["keterangan"]);

  if ($pemohon === "" || $pasien === "") {
    $pesan = "Nama pemohon dan nama pasien wajib diisi.";
  } elseif (!preg_match("/^(08|628)[0-9]{8,12}$/", $wa)) {
    $pesan = "Nomor WhatsApp tidak valid. Contoh: 081234567890.";
  } elseif (!in_array($gol, ["A", "B", "AB", "O"]) || !in_array($rhesus, ["+", "-"])) {
    $pesan = "Golongan darah atau rhesus tidak valid.";
  } elseif (!ctype_digit($jumlah) || (int) $jumlah < 1 || (int) $jumlah > 20) {
    $pesan = "Jumlah kantong harus antara 1 sampai 20.";
  } else {
    $jumlah = (int) $jumlah;
    $stmt = $koneksi->prepare(
      "INSERT INTO permintaan_darurat (id_instansi, nama_pemohon, no_wa_pemohon, nama_pasien, golongan_darah, rhesus, jumlah_kantong, keterangan)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->bind_param("isssssis", $id_instansi, $pemohon, $wa, $pasien, $gol, $rhesus, $jumlah, $ket);
    $stmt->execute();
    $sukses = true;
    $pesan = "Permintaan terkirim. Petugas akan memverifikasi dan menghubungi pendonor yang cocok.";

    $q = $koneksi->prepare("SELECT jumlah_kantong FROM stok_darah WHERE golongan_darah = ? AND rhesus = ?");
    $q->bind_param("ss", $gol, $rhesus);
    $q->execute();
    $stok_rs = $q->get_result()->fetch_assoc();
    $stok_rs_label = $gol . $rhesus;
  }
}

// Isi form dipertahankan kalau ada error, dikosongkan kalau sukses
$isi = function ($k) use ($sukses) { return $sukses ? "" : htmlspecialchars($_POST[$k] ?? ""); };
$g  = $sukses ? "O" : ($_POST["golongan_darah"] ?? "O");
$rh = $sukses ? "-" : ($_POST["rhesus"] ?? "-");
$jml = $sukses ? "2" : htmlspecialchars($_POST["jumlah_kantong"] ?? "2");
$rs_pilih = (int) ($_POST["id_instansi"] ?? 0);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Permintaan Darurat - SIGAP Darah</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
  <link rel="stylesheet" href="home.css">
  <script>document.documentElement.classList.add("js");</script>
</head>
<body class="home">
  <?php include "navbar.php"; ?>

  <header class="page-head">
    <h1 data-hero>Butuh darah? Kita bantu cariin.</h1>
    <p class="reveal">Isi data singkat di bawah. Petugas akan verifikasi, lalu pendonor terdekat yang cocok langsung dihubungi.</p>
  </header>

  <main class="panel-form reveal">
    <?php if ($pesan): ?>
      <div class="notice <?= $sukses ? 'ok' : 'err' ?>"><?= htmlspecialchars($pesan) ?></div>
    <?php endif; ?>

    <?php if ($stok_rs !== null): ?>
      <?php
        $j = (int) $stok_rs["jumlah_kantong"];
        $st = $j >= 20 ? "aman" : ($j >= 10 ? "menipis" : "kritis");
      ?>
      <div class="notice info" data-status="<?= $st ?>">
        Stok <?= htmlspecialchars($stok_rs_label) ?> saat ini: <strong><?= $j ?> kantong (<?= $st ?>)</strong>
      </div>
    <?php endif; ?>

    <form method="post">
      <div class="f">
        <label for="nama_pemohon">Nama pemohon</label>
        <input type="text" id="nama_pemohon" name="nama_pemohon" placeholder="Nama keluarga pasien" value="<?= $isi("nama_pemohon") ?>" required>
      </div>
      <div class="f">
        <label for="no_wa_pemohon">Nomor WhatsApp pemohon</label>
        <input type="text" id="no_wa_pemohon" name="no_wa_pemohon" placeholder="08xxxxxxxxxx" inputmode="numeric" value="<?= $isi("no_wa_pemohon") ?>" required>
      </div>
      <div class="f">
        <label for="nama_pasien">Nama pasien</label>
        <input type="text" id="nama_pasien" name="nama_pasien" value="<?= $isi("nama_pasien") ?>" required>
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

      <div class="baris-2">
        <div class="f">
          <label for="jumlah_kantong">Jumlah kantong</label>
          <input type="number" id="jumlah_kantong" name="jumlah_kantong" min="1" max="20" value="<?= $jml ?>" required>
        </div>
        <div class="f">
          <label for="id_instansi">Rumah sakit tujuan</label>
          <select id="id_instansi" name="id_instansi">
            <?php while ($rs = $daftar_rs->fetch_assoc()): ?>
              <option value="<?= $rs["id_instansi"] ?>" <?= $rs_pilih === (int) $rs["id_instansi"] ? "selected" : "" ?>>
                <?= htmlspecialchars($rs["nama_instansi"]) ?>
              </option>
            <?php endwhile; ?>
          </select>
        </div>
      </div>

      <div class="f">
        <label for="keterangan">Keterangan tambahan <small>(opsional)</small></label>
        <input type="text" id="keterangan" name="keterangan" placeholder="Contoh: butuh sebelum pukul 15.00" value="<?= $isi("keterangan") ?>">
      </div>

      <button type="submit" class="btn-submit">Kirim permintaan</button>
    </form>
  </main>

  <p class="catatan reveal">Prototipe tugas Pemrograman Web &middot; data simulasi</p>

  <script src="https://cdn.jsdelivr.net/npm/lenis@1.1.18/dist/lenis.min.js"></script>
  <script type="module" src="page.js"></script>
</body>
</html>