
<?php
session_start();
require '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM produk WHERE id = ?");
$stmt->execute([$id]);
$p = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$p) {
    die("Produk tidak ditemukan.");
}

$kategori = $pdo->query(
    "SELECT * FROM kategori ORDER BY nama_kategori ASC"
)->fetchAll(PDO::FETCH_ASSOC);

if (isset($_POST['edit'])) {
    $nama = trim($_POST['nama_produk']);
    $kategori_id = (int) $_POST['kategori_id'];
    $deskripsi = trim($_POST['deskripsi']);
    $harga = (float) $_POST['harga'];
    $stok = (int) $_POST['stok'];

    $stmt = $pdo->prepare(
        "UPDATE produk SET kategori_id=?, nama_produk=?,
         deskripsi=?, harga=?, stok=? WHERE id=?"
    );

    $stmt->execute([
        $kategori_id, $nama, $deskripsi, $harga, $stok, $id
    ]);

    header("Location: produk.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Produk</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<main class="produk">
    <h2>Edit Produk</h2>

    <form method="POST">
        <p>Nama Produk</p>
        <input type="text" name="nama_produk"
            value="<?= htmlspecialchars($p['nama_produk']) ?>" required>

        <p>Kategori</p>
        <select name="kategori_id">
            <?php foreach ($kategori as $k): ?>
                <option value="<?= $k['id'] ?>"
                    <?= $p['kategori_id'] == $k['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($k['nama_kategori']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <p>Deskripsi</p>
        <textarea name="deskripsi"><?= htmlspecialchars($p['deskripsi'] ?? '') ?></textarea>

        <p>Harga</p>
        <input type="number" name="harga"
            value="<?= $p['harga'] ?>" min="0" required>

        <p>Stok</p>
        <input type="number" name="stok"
            value="<?= $p['stok'] ?>" min="0" required>

        <br><br>
        <button type="submit" name="edit">Simpan Perubahan</button>
    </form>

    <br>
    <a href="produk.php">Kembali</a>
</main>

</body>
</html>
