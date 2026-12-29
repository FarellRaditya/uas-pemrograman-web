<?php
require "../config/cek_login.php";
require "../config/koneksi.php";

$jml_kategori = $koneksi->query("SELECT COUNT(*) AS n FROM kategori")->fetch_assoc()["n"];
$jml_produk   = $koneksi->query("SELECT COUNT(*) AS n FROM produk")->fetch_assoc()["n"];
$jml_pending  = $koneksi->query("SELECT COUNT(*) AS n FROM pesanan WHERE status='Pending'")->fetch_assoc()["n"];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="../assets/js/tema.js?v=3"></script>
</head>
<body>
<header>
    <h1>Admin Warung Gunung</h1>
    <nav>
        <a href="dashboard.php">Dashboard</a>
        <a href="kategori.php">Kategori</a>
        <a href="produk.php">Produk</a>
        <a href="pesanan.php">Pesanan</a>
        <a href="../auth/logout.php">Logout (<?= htmlspecialchars($_SESSION["username"]) ?>)</a>
    </nav>
</header>
<main>
    <section class="stats">
        <div class="card"><h2><?= $jml_kategori ?></h2><p>Kategori</p></div>
        <div class="card"><h2><?= $jml_produk ?></h2><p>Produk</p></div>
        <div class="card"><h2><?= $jml_pending ?></h2><p>Pesanan Pending</p></div>
    </section>
</main>
<footer>
    <p>&copy; <?= date("Y") ?> Warung Gunung Sederhana</p>
</footer>
</body>
</html>