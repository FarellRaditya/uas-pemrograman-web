<?php
require "config/koneksi.php";

$id = (int) ($_GET["id"] ?? 0);
$error = "";
$sukses = isset($_GET["sukses"]);

$stmt = $koneksi->prepare("SELECT * FROM produk WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$produk = $stmt->get_result()->fetch_assoc();

if (!$produk) {
    header("Location: index.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nama   = trim($_POST["nama_pemesan"]);
    $kontak = trim($_POST["kontak"]);
    $jumlah = (int) $_POST["jumlah"];

    if ($nama === "" || $kontak === "" || $jumlah < 1) {
        $error = "Semua kolom wajib diisi dan jumlah minimal 1.";
    } else {
        $koneksi->begin_transaction();
        try {
            // Kurangi stok hanya jika stok cukup
            $stmt = $koneksi->prepare("UPDATE produk SET stok = stok - ? WHERE id = ? AND stok >= ?");
            $stmt->bind_param("iii", $jumlah, $id, $jumlah);
            $stmt->execute();

            if ($stmt->affected_rows === 0) {
                throw new Exception("Stok tidak mencukupi.");
            }

            $stmt = $koneksi->prepare("INSERT INTO pesanan (produk_id, nama_pemesan, kontak, jumlah) VALUES (?,?,?,?)");
            $stmt->bind_param("issi", $id, $nama, $kontak, $jumlah);
            $stmt->execute();
            $no_pesanan = $stmt->insert_id;

            $koneksi->commit();
            header("Location: pesan.php?id=$id&sukses=1&no=$no_pesanan");
            exit;
        } catch (Exception $e) {
            $koneksi->rollback();
            $error = $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pesan <?= htmlspecialchars($produk["nama"]) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/tema.js?v=3"></script>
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
        <h2>Pesan: <?= htmlspecialchars($produk["nama"]) ?></h2>
        <p>Harga: Rp <?= number_format($produk["harga"], 0, ",", ".") ?> | Stok: <?= $produk["stok"] ?></p>

        <?php if ($sukses): ?>
            <p class="sukses">
                Pesanan berhasil dikirim. Nomor pesananmu: <strong>#<?= (int) ($_GET["no"] ?? 0) ?></strong>.
                Simpan nomor ini untuk <a href="cek_pesanan.php">cek status pesanan</a>.
            </p>
        <?php endif; ?>
        <?php if ($error): ?>
            <p class="error"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <form method="post">
            <input type="text" name="nama_pemesan" placeholder="Nama kamu" required>
            <input type="text" name="kontak" placeholder="No. HP / WhatsApp" required>
            <input type="number" name="jumlah" placeholder="Jumlah" min="1" max="<?= $produk["stok"] ?>" required>
            <button type="submit">Kirim Pesanan</button>
            <a href="index.php">Kembali</a>
        </form>
    </section>
    </main>
<footer>
    <p>&copy; <?= date("Y") ?> Warung Gunung Sederhana</p>
</footer>
</body>
</html>
</main>
</body>
</html>
