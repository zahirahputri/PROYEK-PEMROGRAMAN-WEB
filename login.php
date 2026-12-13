<?php
session_start();
require_once __DIR__ . "/koneksi.php";
$pesan = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $username = $_POST["username"];
  $password = $_POST["password"];

  $stmt = $koneksi->prepare(
    "SELECT id_admin, id_instansi, nama, password_hash FROM admin WHERE username = ?"
  );
  $stmt->bind_param("s", $username);
  $stmt->execute();
  $admin = $stmt->get_result()->fetch_assoc();

  if ($admin && password_verify($password, $admin["password_hash"])) {
    session_regenerate_id(true);
    $_SESSION["id_admin"] = $admin["id_admin"];
    $_SESSION["id_instansi"] = $admin["id_instansi"];
    $_SESSION["nama"] = $admin["nama"];
    header("Location: admin.php");
    exit;
  } else {
    $pesan = "Username atau password salah.";
  }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login Admin - SIGAP Darah</title>
  <link rel="stylesheet" href="style.css">
  <link rel="stylesheet" href="home.css">
  <script>document.documentElement.classList.add("js");</script>
</head>
<body class="home">
  <?php include "navbar.php"; ?>

  <header class="page-head">
    <h1 data-hero>Login admin.</h1>
    <p class="reveal">Khusus petugas UDD / rumah sakit.</p>
  </header>

  <main class="panel-form sempit reveal">
    <?php if ($pesan): ?>
      <div class="notice err"><?= htmlspecialchars($pesan) ?></div>
    <?php endif; ?>

    <form method="post">
      <div class="f">
        <label for="username">Username</label>
        <input type="text" id="username" name="username" autocomplete="username" value="<?= htmlspecialchars($_POST["username"] ?? "") ?>" required>
      </div>
      <div class="f">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" autocomplete="current-password" required>
      </div>
      <button type="submit" class="btn-submit">Masuk</button>
    </form>
  </main>

    <script type="module" src="page.js"></script>
</body>
</html>