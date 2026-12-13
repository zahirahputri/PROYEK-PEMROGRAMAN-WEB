<?php
session_start();
if (!isset($_SESSION["id_admin"])) {
  header("Location: login.php");
  exit;
}

require_once __DIR__ . "/koneksi.php";
$pesan = "";
$sukses = false;

// Rumus Haversine: jarak dua titik di bumi (km)
function haversine($lat1, $lon1, $lat2, $lon2) {
  $r = 6371;
  $dLat = deg2rad($lat2 - $lat1);
  $dLon = deg2rad($lon2 - $lon1);
  $a = sin($dLat / 2) ** 2
     + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;
  return $r * 2 * asin(sqrt($a));
}

// Pengirim WhatsApp SIMULASI: anggap 30% gagal supaya retry terlihat
function kirimWhatsAppSimulasi() {
  return random_int(1, 100) > 30;
}

// Proses semua notifikasi 'antrean' / 'gagal' milik satu permintaan (maks. 3 percobaan)
function prosesAntrean($koneksi, $id_permintaan) {
  $batas = 3;
  $q = $koneksi->prepare(
    "SELECT id_notifikasi, jumlah_percobaan FROM notifikasi_donor
     WHERE id_permintaan = ? AND status_kirim IN ('antrean','gagal') AND jumlah_percobaan < ?"
  );
  $q->bind_param("ii", $id_permintaan, $batas);
  $q->execute();
  $baris = $q->get_result()->fetch_all(MYSQLI_ASSOC);

  $terkirim = 0;
  foreach ($baris as $b) {
    $ok = kirimWhatsAppSimulasi();
    $status = $ok ? "terkirim" : "gagal";
    $percobaan = $b["jumlah_percobaan"] + 1;
    $u = $koneksi->prepare("UPDATE notifikasi_donor SET status_kirim = ?, jumlah_percobaan = ? WHERE id_notifikasi = ?");
    $u->bind_param("sii", $status, $percobaan, $b["id_notifikasi"]);
    $u->execute();
    if ($ok) $terkirim++;
  }
  return [count($baris), $terkirim];
}

// Warna status untuk pill
function warna($s) {
  $peta = [
    "menunggu" => "menipis", "diproses" => "aman", "tidak_ada_pendonor" => "kritis",
    "terkirim" => "aman", "gagal" => "kritis", "antrean" => "menipis",
    "bersedia" => "aman", "menolak" => "kritis", "belum" => "menipis",
  ];
  return $peta[$s] ?? "menipis";
}

// Tombol kirim / kirim ulang notifikasi
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["kirim_notif"])) {
  [$diproses, $berhasil] = prosesAntrean($koneksi, (int) $_POST["kirim_notif"]);
  $sukses = true;
  $pesan = "Notifikasi diproses: $berhasil dari $diproses berhasil terkirim (simulasi).";
}

// Tombol verifikasi + cari pendonor
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["id_permintaan"])) {
  $id = (int) $_POST["id_permintaan"];

  $stmt = $koneksi->prepare(
    "SELECT p.*, u.latitude AS rs_lat, u.longitude AS rs_lng
     FROM permintaan_darurat p
     JOIN udd_rs u ON u.id_instansi = p.id_instansi
     WHERE p.id_permintaan = ? AND p.status = 'menunggu'"
  );
  $stmt->bind_param("i", $id);
  $stmt->execute();
  $req = $stmt->get_result()->fetch_assoc();

  if (!$req) {
    $pesan = "Permintaan tidak ditemukan atau sudah diproses.";
  } elseif ($req["rs_lat"] === null || $req["rs_lng"] === null) {
    $pesan = "Lokasi rumah sakit belum diisi, jarak tidak bisa dihitung.";
  } else {
    $q = $koneksi->prepare(
      "SELECT id_pendonor, latitude, longitude FROM pendonor
       WHERE status_aktif = 1 AND golongan_darah = ? AND rhesus = ?
         AND latitude IS NOT NULL AND longitude IS NOT NULL
         AND (tanggal_donor_terakhir IS NULL OR DATEDIFF(CURDATE(), tanggal_donor_terakhir) >= 90)"
    );
    $q->bind_param("ss", $req["golongan_darah"], $req["rhesus"]);
    $q->execute();
    $hasil = $q->get_result();

    $kandidat = [];
    while ($d = $hasil->fetch_assoc()) {
      $jarak = haversine((float) $req["rs_lat"], (float) $req["rs_lng"],
                         (float) $d["latitude"], (float) $d["longitude"]);
      if ($jarak <= 15) {
        $kandidat[] = ["id" => $d["id_pendonor"], "jarak" => $jarak];
      }
    }
    usort($kandidat, fn($a, $b) => $a["jarak"] <=> $b["jarak"]);
    $kandidat = array_slice($kandidat, 0, 30);

    if (count($kandidat) === 0) {
      $st = $koneksi->prepare("UPDATE permintaan_darurat SET status = 'tidak_ada_pendonor' WHERE id_permintaan = ?");
      $st->bind_param("i", $id);
      $st->execute();
      $pesan = "Tidak ada pendonor yang memenuhi syarat. Silakan cari bantuan lain.";
    } else {
      $ins = $koneksi->prepare(
        "INSERT INTO notifikasi_donor (id_permintaan, id_pendonor, jarak_km, token_konfirmasi) VALUES (?, ?, ?, ?)"
      );
      foreach ($kandidat as $k) {
        $id_pendonor = $k["id"];
        $jarak_km = round($k["jarak"], 2);
        $token = bin2hex(random_bytes(16));
        $ins->bind_param("iids", $id, $id_pendonor, $jarak_km, $token);
        $ins->execute();
      }
      $st = $koneksi->prepare("UPDATE permintaan_darurat SET status = 'diproses' WHERE id_permintaan = ?");
      $st->bind_param("i", $id);
      $st->execute();
      $sukses = true;
      $pesan = "Diverifikasi. " . count($kandidat) . " pendonor cocok masuk antrean notifikasi.";
    }
  }
}

$daftar = $koneksi->query(
  "SELECT p.*, u.nama_instansi FROM permintaan_darurat p
   JOIN udd_rs u ON u.id_instansi = p.id_instansi
   ORDER BY p.id_permintaan DESC"
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Kelola Permintaan - SIGAP Darah</title>
  <link rel="stylesheet" href="style.css">
  <link rel="stylesheet" href="home.css">
  <script>document.documentElement.classList.add("js");</script>
</head>
<body class="home">
  <?php include "navbar.php"; ?>

  <header class="page-head">
    <h1 data-hero>Permintaan.</h1>
    <p class="reveal">Verifikasi, lalu cari pendonor.</p>
  </header>

  <main class="admin-wrap reveal">
    <?php if ($pesan): ?>
      <div class="notice <?= $sukses ? 'ok' : 'err' ?>" style="margin:0;"><?= htmlspecialchars($pesan) ?></div>
    <?php endif; ?>

    <?php if ($daftar->num_rows === 0): ?>
      <section class="card"><span class="muted">Belum ada permintaan.</span></section>
    <?php endif; ?>

    <?php while ($r = $daftar->fetch_assoc()): ?>
      <section class="card">
        <div class="minta-head">
          <span class="gol-besar"><?= htmlspecialchars($r["golongan_darah"] . $r["rhesus"]) ?></span>
          <span class="jml"><?= (int) $r["jumlah_kantong"] ?> kantong &middot; #<?= $r["id_permintaan"] ?></span>
          <span class="pill" data-status="<?= warna($r["status"]) ?>"><i></i><?= htmlspecialchars(str_replace("_", " ", $r["status"])) ?></span>
        </div>
        <div class="meta">
          <div><b>Pasien:</b> <?= htmlspecialchars($r["nama_pasien"]) ?> &middot; <b>Pemohon:</b> <?= htmlspecialchars($r["nama_pemohon"]) ?> (<?= htmlspecialchars($r["no_wa_pemohon"]) ?>)</div>
          <div><b>Tujuan:</b> <?= htmlspecialchars($r["nama_instansi"]) ?> &middot; <?= htmlspecialchars($r["dibuat_pada"]) ?></div>
          <?php if ($r["keterangan"]): ?>
            <div><b>Catatan:</b> <?= htmlspecialchars($r["keterangan"]) ?></div>
          <?php endif; ?>
        </div>

        <?php if ($r["status"] === "menunggu"): ?>
          <form method="post">
            <input type="hidden" name="id_permintaan" value="<?= $r["id_permintaan"] ?>">
            <button type="submit" class="btn-aksi">Verifikasi &amp; cari pendonor</button>
          </form>
        <?php else: ?>
          <?php
            $n = $koneksi->prepare(
              "SELECT pd.nama_lengkap, n.jarak_km, n.status_kirim, n.jumlah_percobaan, n.status_respon, n.token_konfirmasi
               FROM notifikasi_donor n JOIN pendonor pd ON pd.id_pendonor = n.id_pendonor
               WHERE n.id_permintaan = ? ORDER BY n.jarak_km"
            );
            $n->bind_param("i", $r["id_permintaan"]);
            $n->execute();
            $notif = $n->get_result();
          ?>
          <?php if ($notif->num_rows > 0): ?>
            <form method="post">
              <input type="hidden" name="kirim_notif" value="<?= $r["id_permintaan"] ?>">
              <button type="submit" class="btn-aksi ghost">Kirim / kirim ulang WhatsApp (simulasi)</button>
            </form>
            <div class="tabel-scroll" style="margin-top:14px;">
              <table class="tbl kecil">
                <tr><th>Pendonor</th><th>Jarak</th><th>Kirim</th><th>Coba</th><th>Respons</th></tr>
                <?php while ($x = $notif->fetch_assoc()): ?>
                  <tr>
                    <td><?= htmlspecialchars($x["nama_lengkap"]) ?></td>
                    <td><?= $x["jarak_km"] ?> km</td>
                    <td><span class="pill" data-status="<?= warna($x["status_kirim"]) ?>"><i></i><?= htmlspecialchars($x["status_kirim"]) ?></span></td>
                    <td><?= (int) $x["jumlah_percobaan"] ?>x</td>
                    <td>
                      <span class="pill" data-status="<?= warna($x["status_respon"]) ?>"><i></i><?= htmlspecialchars($x["status_respon"]) ?></span>
                      <?php if ($x["status_kirim"] === "terkirim"): ?>
                        <a class="link-sim" href="respons.php?t=<?= htmlspecialchars($x["token_konfirmasi"]) ?>" target="_blank">tautan simulasi</a>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endwhile; ?>
              </table>
            </div>
          <?php endif; ?>
        <?php endif; ?>
      </section>
    <?php endwhile; ?>
  </main>

  <script type="module" src="page.js"></script>
</body>
</html>