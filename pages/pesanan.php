<?php
require "../config/cek_login.php";
require "../config/koneksi.php";

$statusValid = ["Pending", "Diproses", "Selesai"];

// UPDATE status
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id     = (int) $_POST["id"];
    $status = $_POST["status"];

    if (in_array($status, $statusValid, true)) {
        $stmt = $koneksi->prepare("UPDATE pesanan SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $status, $id);
        $stmt->execute();
    }
    header("Location: pesanan.php" . (!empty($_POST["filter"]) ? "?status=" . urlencode($_POST["filter"]) : ""));
    exit;
}

// READ + filter status
$filter = $_GET["status"] ?? "";

if (in_array($filter, $statusValid, true)) {
    $stmt = $koneksi->prepare("SELECT ps.*, p.nama AS nama_produk, p.harga FROM pesanan ps JOIN produk p ON ps.produk_id = p.id WHERE ps.status = ? ORDER BY ps.id DESC");
    $stmt->bind_param("s", $filter);
} else {
    $filter = "";
    $stmt = $koneksi->prepare("SELECT ps.*, p.nama AS nama_produk, p.harga FROM pesanan ps JOIN produk p ON ps.produk_id = p.id ORDER BY ps.id DESC");
}
$stmt->execute();
$daftar = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pesanan</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="../assets/js/tema.js?v=3"></script>
</head>
</head>
<body>
<header>
    <h1>Admin Warung Gunung</h1>
    <nav>
        <a href="dashboard.php">Dashboard</a>
        <a href="kategori.php">Kategori</a>
        <a href="produk.php">Produk</a>
        <a href="pesanan.php">Pesanan</a>
        <a href="../auth/logout.php">Logout</a>
    </nav>
</header>
<main>
    <section>
        <h2>Pesanan Masuk</h2>
        <form method="get" class="filter">
            <select name="status">
                <option value="">Semua status</option>
                <?php foreach ($statusValid as $s): ?>
                    <option value="<?= $s ?>" <?= $filter === $s ? "selected" : "" ?>><?= $s ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit">Filter</button>
        </form>

        <div class="table-wrap">
        <table>
            <tr>
                <th>No</th><th>Tanggal</th><th>Pemesan</th><th>Kontak</th>
                <th>Produk</th><th>Jumlah</th><th>Total</th><th>Status</th>
            </tr>
            <?php $no = 1; while ($row = $daftar->fetch_assoc()): ?>
            <tr>
                <td><?= $no++ ?></td>
                <td><?= htmlspecialchars($row["tanggal"]) ?></td>
                <td><?= htmlspecialchars($row["nama_pemesan"]) ?></td>
                <td><?= htmlspecialchars($row["kontak"]) ?></td>
                <td><?= htmlspecialchars($row["nama_produk"]) ?></td>
                <td><?= $row["jumlah"] ?></td>
                <td>Rp <?= number_format($row["harga"] * $row["jumlah"], 0, ",", ".") ?></td>
                <td>
                    <form method="post" class="inline">
                        <input type="hidden" name="id" value="<?= $row["id"] ?>">
                        <input type="hidden" name="filter" value="<?= htmlspecialchars($filter) ?>">
                        <select name="status" onchange="this.form.submit()">
                            <?php foreach ($statusValid as $s): ?>
                                <option value="<?= $s ?>" <?= $row["status"] === $s ? "selected" : "" ?>><?= $s ?></option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
        </div>
    </section>
</main>
<footer>
    <p>&copy; <?= date("Y") ?> Warung Gunung Sederhana</p>
</footer>
</body>
</html>