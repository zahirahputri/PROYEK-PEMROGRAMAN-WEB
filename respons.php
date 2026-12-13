<?php
require_once __DIR__ . "/koneksi.php";
$token = $_GET["t"] ?? "";
$pesan = "";
$data = null;

if (preg_match("/^[a-f0-9]{32}$/", $token)) {
  $stmt = $koneksi->prepare(
    "SELECT n.id_notifikasi, n.status_respon, n.jarak_km,
            p.golongan_darah, p.rhesus, p.jumlah_kantong,
            u.nama_instansi, pd.nama_lengkap
     FROM notifikasi_donor n
     JOIN permintaan_darurat p ON p.id_permintaan = n.id_permintaan
     JOIN udd_rs u ON u.id_instansi = p.id_instansi
     JOIN pendonor pd ON pd.id_pendonor = n.id_pendonor
     WHERE n.token_konfirmasi = ?"
  );
  $stmt->bind_param("s", $token);
  $stmt->execute();
  $data = $stmt->get_result()->fetch_assoc();
}

if ($data && $_SERVER["REQUEST_METHOD"] === "POST" && $data["status_respon"] === "belum") {
  $jawab = ($_POST["jawab"] ?? "") === "bersedia" ? "bersedia" : "menolak";
  $u = $koneksi->prepare("UPDATE notifikasi_donor SET status_respon = ? WHERE id_notifikasi = ?");
  $u->bind_param("si", $jawab, $data["id_notifikasi"]);
  $u->execute();
  $data["status_respon"] = $jawab;
  $pesan = $jawab === "bersedia"
    ? "Terima kasih! Petugas akan menghubungimu."
    : "Terima kasih sudah memberi tahu.";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Permintaan Darah - SIGAP Darah</title>
  <link rel="stylesheet" href="style.css">
  <link rel="stylesheet" href="home.css">
</head>
<body class="home">
  <main class="respons-wrap">
    <div class="kartu-respons">
      <div class="logo-kecil">&#10084; SIGAP Darah</div>

      <?php if (!$data): ?>
        <h1>Tautan tidak valid.</h1>
        <p class="sapa">Minta tautan baru ke petugas.</p>
      <?php else: ?>
        <h1>Bisa bantu?</h1>
        <p class="sapa">Halo, <?= htmlspecialchars($data["nama_lengkap"]) ?>.</p>

        <div class="gol-xl"><?= htmlspecialchars($data["golongan_darah"] . $data["rhesus"]) ?></div>
        <p class="kantong"><?= (int) $data["jumlah_kantong"] ?> kantong dibutuhkan</p>

        <div class="info-baris">
          <div><span>Lokasi</span><b><?= htmlspecialchars($data["nama_instansi"]) ?></b></div>
          <div><span>Jarak dari kamu</span><b>&plusmn; <?= $data["jarak_km"] ?> km</b></div>
        </div>

        <?php if ($pesan): ?>
          <div class="notice ok"><?= htmlspecialchars($pesan) ?></div>
        <?php elseif ($data["status_respon"] !== "belum"): ?>
          <div class="notice info" data-status="<?= $data["status_respon"] === "bersedia" ? "aman" : "kritis" ?>">
            Jawabanmu: <strong><?= htmlspecialchars($data["status_respon"]) ?></strong>
          </div>
        <?php else: ?>
          <form method="post">
            <button class="btn-aksi blok" name="jawab" value="bersedia">Saya bersedia</button>
            <button class="btn-aksi blok netral" name="jawab" value="menolak">Tidak bisa</button>
          </form>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </main>
</body>
</html>