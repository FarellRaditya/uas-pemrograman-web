<?php
require "config/koneksi.php";

$pesanan = null;
$error = "";
$no = trim($_GET["no"] ?? "");
$kontak = trim($_GET["kontak"] ?? "");

$keterangan = [
    "Pending"  => "Menunggu dikonfirmasi penjual.",
    "Diproses" => "Pesananmu sedang disiapkan.",
    "Selesai"  => "Pesanan sudah selesai.",
];

if ($no !== "" || $kontak !== "") {
    $id = (int) $no;
    if ($id < 1 || $kontak === "") {
        $error = "Isi nomor pesanan dan nomor kontak.";
    } else {
        $stmt = $koneksi->prepare(
            "SELECT ps.*, p.nama AS nama_produk, p.harga
             FROM pesanan ps JOIN produk p ON ps.produk_id = p.id
             WHERE ps.id = ? AND ps.kontak = ?"
        );
        $stmt->bind_param("is", $id, $kontak);
        $stmt->execute();
        $pesanan = $stmt->get_result()->fetch_assoc();

        if (!$pesanan) {
            $error = "Pesanan tidak ditemukan. Periksa nomor pesanan dan kontak.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cek Pesanan</title>
    <link rel="stylesheet" href="assets/css/style.css?v=3">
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
        <h2>Cek Status Pesanan</h2>

        <?php if ($error): ?>
            <p class="error"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <form method="get">
            <input type="number" name="no" placeholder="Nomor pesanan" min="1"
                   value="<?= htmlspecialchars($no) ?>" required>
            <input type="text" name="kontak" placeholder="No. HP / WhatsApp yang dipakai memesan"
                   value="<?= htmlspecialchars($kontak) ?>" required>
            <button type="submit">Cek</button>
        </form>
    </section>

    <?php if ($pesanan): ?>
    <section>
        <h2>Pesanan #<?= (int) $pesanan["id"] ?></h2>
        <div class="table-wrap">
        <table>
            <tr><th>Pemesan</th><td><?= htmlspecialchars($pesanan["nama_pemesan"]) ?></td></tr>
            <tr><th>Produk</th><td><?= htmlspecialchars($pesanan["nama_produk"]) ?></td></tr>
            <tr><th>Jumlah</th><td><?= (int) $pesanan["jumlah"] ?></td></tr>
            <tr><th>Total</th><td>Rp <?= number_format($pesanan["harga"] * $pesanan["jumlah"], 0, ",", ".") ?></td></tr>
            <tr><th>Tanggal</th><td><?= htmlspecialchars($pesanan["tanggal"]) ?></td></tr>
            <tr><th>Status</th><td><strong><?= htmlspecialchars($pesanan["status"]) ?></strong></td></tr>
        </table>
        </div>
        <p><?= htmlspecialchars($keterangan[$pesanan["status"]] ?? "") ?></p>
    </section>
    <?php endif; ?>
</main>
<footer>
    <p>&copy; <?= date("Y") ?> Warung Gunung Sederhana</p>
</footer>
</body>
</html>
