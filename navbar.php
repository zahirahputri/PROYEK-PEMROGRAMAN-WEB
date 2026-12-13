<?php $login = isset($_SESSION["id_admin"]); ?>
<nav class="navbar">
  <a class="logo" href="index.php">&#10084; SIGAP Darah</a>
  <div class="menu">
    <a href="index.php">Dashboard</a>
    <a href="permintaan.php">Permintaan Darurat</a>
    <a href="daftar-donor.php">Daftar Donor</a>
    <?php if ($login): ?>
      <a href="admin.php">Admin</a>
      <a href="kelola-permintaan.php">Kelola Permintaan</a>
      <a href="analitik.php">Analitik</a>
      <a class="tombol" href="logout.php">Keluar</a>
    <?php else: ?>
      <a class="tombol" href="login.php">Login Admin</a>
    <?php endif; ?>
  </div>
</nav>