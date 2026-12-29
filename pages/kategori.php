<?php
require "../config/cek_login.php";
require "../config/koneksi.php";

$error = "";
$edit = null;

// DELETE
if (isset($_GET["hapus"])) {
    $id = (int) $_GET["hapus"];
    try {
        $stmt = $koneksi->prepare("DELETE FROM kategori WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
    } catch (mysqli_sql_exception $e) {
        $error = "Kategori tidak bisa dihapus karena masih dipakai produk.";
    }
}

// CREATE & UPDATE
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nama = trim($_POST["nama_kategori"]);
    $id   = (int) ($_POST["id"] ?? 0);

    if ($nama === "") {
        $error = "Nama kategori wajib diisi.";
    } elseif ($id > 0) {
        $stmt = $koneksi->prepare("UPDATE kategori SET nama_kategori = ? WHERE id = ?");
        $stmt->bind_param("si", $nama, $id);
        $stmt->execute();
        header("Location: kategori.php");
        exit;
    } else {
        $stmt = $koneksi->prepare("INSERT INTO kategori (nama_kategori) VALUES (?)");
        $stmt->bind_param("s", $nama);
        $stmt->execute();
        header("Location: kategori.php");
        exit;
    }
}

// Ambil data untuk form edit
if (isset($_GET["edit"])) {
    $id = (int) $_GET["edit"];
    $stmt = $koneksi->prepare("SELECT * FROM kategori WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $edit = $stmt->get_result()->fetch_assoc();
}

// READ
$daftar = $koneksi->query("SELECT * FROM kategori ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kategori</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="../assets/js/tema.js?v=3"></script>
</head>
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
        <h2><?= $edit ? "Edit Kategori" : "Tambah Kategori" ?></h2>
        <?php if ($error): ?>
            <p class="error"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>
        <form method="post">
            <input type="hidden" name="id" value="<?= $edit["id"] ?? 0 ?>">
            <input type="text" name="nama_kategori" placeholder="Nama kategori"
                   value="<?= htmlspecialchars($edit["nama_kategori"] ?? "") ?>" required>
            <button type="submit"><?= $edit ? "Simpan" : "Tambah" ?></button>
            <?php if ($edit): ?><a href="kategori.php">Batal</a><?php endif; ?>
        </form>
    </section>

    <section>
        <h2>Daftar Kategori</h2>
        <table>
            <tr><th>No</th><th>Nama Kategori</th><th>Aksi</th></tr>
            <?php $no = 1; while ($row = $daftar->fetch_assoc()): ?>
            <tr>
                <td><?= $no++ ?></td>
                <td><?= htmlspecialchars($row["nama_kategori"]) ?></td>
                <td>
                    <a href="?edit=<?= $row["id"] ?>">Edit</a> |
                    <a href="?hapus=<?= $row["id"] ?>" onclick="return confirm('Hapus kategori ini?')">Hapus</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
    </section>
</main>
<footer>
    <p>&copy; <?= date("Y") ?> Warung Gunung Sederhana</p>
</footer>
</body>
</html>