<?php
require "config/koneksi.php";

$q    = trim($_GET["q"] ?? "");
$kat  = (int) ($_GET["kat"] ?? 0);
$like = "%" . $q . "%";

$kategori = $koneksi->query("SELECT * FROM kategori ORDER BY nama_kategori")->fetch_all(MYSQLI_ASSOC);

if ($kat > 0) {
    $stmt = $koneksi->prepare("SELECT p.*, k.nama_kategori FROM produk p JOIN kategori k ON p.kategori_id = k.id WHERE p.nama LIKE ? AND p.kategori_id = ? ORDER BY p.id DESC");
    $stmt->bind_param("si", $like, $kat);
} else {
    $stmt = $koneksi->prepare("SELECT p.*, k.nama_kategori FROM produk p JOIN kategori k ON p.kategori_id = k.id WHERE p.nama LIKE ? ORDER BY p.id DESC");
    $stmt->bind_param("s", $like);
}
$stmt->execute();
$produk = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Warung Gunung Sederhana</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/tema.js?v=3"></script>
</head>
</head>
<body>
<header>
    <h1>Warung Gunung Sederhana</h1>
    <nav>
        <a href="index.php">Katalog</a>
        <a href="cek_pesanan.php">Cek Pesanan</a>
        <a href="auth/login.php">Login Admin</a>
    </nav>
</header>
<main>
    <section>
        <form method="get" class="filter">
            <input type="text" name="q" placeholder="Cari produk..." value="<?= htmlspecialchars($q) ?>">
            <select name="kat">
                <option value="0">Semua kategori</option>
                <?php foreach ($kategori as $k): ?>
                    <option value="<?= $k["id"] ?>" <?= $kat == $k["id"] ? "selected" : "" ?>>
                        <?= htmlspecialchars($k["nama_kategori"]) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit">Cari</button>
        </form>
    </section>

    <section class="grid">
        <?php if ($produk->num_rows === 0): ?>
            <p>Produk tidak ditemukan.</p>
        <?php endif; ?>

        <?php while ($p = $produk->fetch_assoc()): ?>
        <article class="card-produk">
            <?php if ($p["gambar"]): ?>
                <img src="assets/uploads/<?= htmlspecialchars($p["gambar"]) ?>" alt="<?= htmlspecialchars($p["nama"]) ?>">
            <?php endif; ?>
            <h3><?= htmlspecialchars($p["nama"]) ?></h3>
            <small><?= htmlspecialchars($p["nama_kategori"]) ?></small>
            <p><?= htmlspecialchars($p["deskripsi"]) ?></p>
            <strong>Rp <?= number_format($p["harga"], 0, ",", ".") ?></strong>
            <?php if ($p["stok"] > 0): ?>
                <a class="btn" href="pesan.php?id=<?= $p["id"] ?>">Pesan</a>
            <?php else: ?>
                <span class="habis">Stok habis</span>
            <?php endif; ?>
        </article>
        <?php endwhile; ?>
    </section>
</main>
<footer>
    <p>&copy; <?= date("Y") ?> Warung Gunung Sederhana</p>
</footer>
</body>
</html>