<?php
require "../config/cek_login.php";
require "../config/koneksi.php";

$error  = "";
$edit   = null;
$folder = "../assets/uploads/";

// Fungsi upload: null = tidak ada file, false = gagal, string = nama file baru
function uploadGambar($file, &$error, $folder) {
    if ($file["error"] === UPLOAD_ERR_NO_FILE) return null;
    if ($file["error"] !== UPLOAD_ERR_OK) {
        $error = "Upload gagal, coba lagi.";
        return false;
    }

    $ext = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
    if (!in_array($ext, ["jpg", "jpeg", "png", "webp"])) {
        $error = "Ekstensi harus jpg, jpeg, png, atau webp.";
        return false;
    }
    if ($file["size"] > 2 * 1024 * 1024) {
        $error = "Ukuran gambar maksimal 2 MB.";
        return false;
    }
    if (getimagesize($file["tmp_name"]) === false) {
        $error = "File bukan gambar yang valid.";
        return false;
    }

    $namaBaru = "produk_" . bin2hex(random_bytes(8)) . "." . $ext;
    move_uploaded_file($file["tmp_name"], $folder . $namaBaru);
    return $namaBaru;
}

// DELETE
if (isset($_GET["hapus"])) {
    $id = (int) $_GET["hapus"];
    $stmt = $koneksi->prepare("SELECT gambar FROM produk WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $lama = $stmt->get_result()->fetch_assoc();

    try {
        $stmt = $koneksi->prepare("DELETE FROM produk WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        if ($lama && $lama["gambar"] && file_exists($folder . $lama["gambar"])) {
            unlink($folder . $lama["gambar"]);
        }
    } catch (mysqli_sql_exception $e) {
        $error = "Produk tidak bisa dihapus karena sudah dipakai di pesanan.";
    }
}

// CREATE & UPDATE
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id          = (int) ($_POST["id"] ?? 0);
    $kategori_id = (int) $_POST["kategori_id"];
    $nama        = trim($_POST["nama"]);
    $deskripsi   = trim($_POST["deskripsi"]);
    $harga       = (int) $_POST["harga"];
    $stok        = (int) $_POST["stok"];

    if ($nama === "" || $kategori_id <= 0 || $harga < 0 || $stok < 0) {
        $error = "Nama, kategori, harga, dan stok wajib diisi dengan benar.";
    } else {
        $gambar = uploadGambar($_FILES["gambar"], $error, $folder);

        if ($gambar !== false) {
            if ($id > 0) {
                if ($gambar !== null) {
                    // ganti gambar: hapus file lama
                    $stmt = $koneksi->prepare("SELECT gambar FROM produk WHERE id = ?");
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $lama = $stmt->get_result()->fetch_assoc();
                    if ($lama && $lama["gambar"] && file_exists($folder . $lama["gambar"])) {
                        unlink($folder . $lama["gambar"]);
                    }
                    $stmt = $koneksi->prepare("UPDATE produk SET kategori_id=?, nama=?, deskripsi=?, harga=?, stok=?, gambar=? WHERE id=?");
                    $stmt->bind_param("issiisi", $kategori_id, $nama, $deskripsi, $harga, $stok, $gambar, $id);
                } else {
                    $stmt = $koneksi->prepare("UPDATE produk SET kategori_id=?, nama=?, deskripsi=?, harga=?, stok=? WHERE id=?");
                    $stmt->bind_param("issiii", $kategori_id, $nama, $deskripsi, $harga, $stok, $id);
                }
            } else {
                $stmt = $koneksi->prepare("INSERT INTO produk (kategori_id, nama, deskripsi, harga, stok, gambar) VALUES (?,?,?,?,?,?)");
                $stmt->bind_param("issiis", $kategori_id, $nama, $deskripsi, $harga, $stok, $gambar);
            }
            $stmt->execute();
            header("Location: produk.php");
            exit;
        }
    }
}

// Data untuk form edit
if (isset($_GET["edit"])) {
    $id = (int) $_GET["edit"];
    $stmt = $koneksi->prepare("SELECT * FROM produk WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $edit = $stmt->get_result()->fetch_assoc();
}

// Daftar kategori (untuk dropdown form dan filter)
$kategori = $koneksi->query("SELECT * FROM kategori ORDER BY nama_kategori")->fetch_all(MYSQLI_ASSOC);

// READ + pencarian + filter
$q   = trim($_GET["q"] ?? "");
$kat = (int) ($_GET["kat"] ?? 0);
$like = "%" . $q . "%";

if ($kat > 0) {
    $stmt = $koneksi->prepare("SELECT p.*, k.nama_kategori FROM produk p JOIN kategori k ON p.kategori_id = k.id WHERE p.nama LIKE ? AND p.kategori_id = ? ORDER BY p.id DESC");
    $stmt->bind_param("si", $like, $kat);
} else {
    $stmt = $koneksi->prepare("SELECT p.*, k.nama_kategori FROM produk p JOIN kategori k ON p.kategori_id = k.id WHERE p.nama LIKE ? ORDER BY p.id DESC");
    $stmt->bind_param("s", $like);
}
$stmt->execute();
$daftar = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Produk</title>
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
        <h2><?= $edit ? "Edit Produk" : "Tambah Produk" ?></h2>
        <?php if ($error): ?>
            <p class="error"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="id" value="<?= $edit["id"] ?? 0 ?>">

            <select name="kategori_id" required>
                <option value="">-- Pilih kategori --</option>
                <?php foreach ($kategori as $k): ?>
                    <option value="<?= $k["id"] ?>" <?= (($edit["kategori_id"] ?? 0) == $k["id"]) ? "selected" : "" ?>>
                        <?= htmlspecialchars($k["nama_kategori"]) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <input type="text" name="nama" placeholder="Nama produk"
                   value="<?= htmlspecialchars($edit["nama"] ?? "") ?>" required>
            <textarea name="deskripsi" placeholder="Deskripsi"><?= htmlspecialchars($edit["deskripsi"] ?? "") ?></textarea>
            <input type="number" name="harga" placeholder="Harga" min="0"
                   value="<?= $edit["harga"] ?? "" ?>" required>
            <input type="number" name="stok" placeholder="Stok" min="0"
                   value="<?= $edit["stok"] ?? "" ?>" required>

            <?php if (!empty($edit["gambar"])): ?>
                <img src="../assets/uploads/<?= htmlspecialchars($edit["gambar"]) ?>" alt="Gambar produk" width="100">
                <small>Kosongkan input di bawah jika tidak ingin mengganti gambar.</small>
            <?php endif; ?>
            <input type="file" name="gambar" accept=".jpg,.jpeg,.png,.webp">

            <button type="submit"><?= $edit ? "Simpan" : "Tambah" ?></button>
            <?php if ($edit): ?><a href="produk.php">Batal</a><?php endif; ?>
        </form>
    </section>

    <section>
        <h2>Daftar Produk</h2>
        <form method="get" class="filter">
            <input type="text" name="q" placeholder="Cari nama produk" value="<?= htmlspecialchars($q) ?>">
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

        <div class="table-wrap">
        <table>
            <tr><th>No</th><th>Gambar</th><th>Nama</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Aksi</th></tr>
            <?php $no = 1; while ($row = $daftar->fetch_assoc()): ?>
            <tr>
                <td><?= $no++ ?></td>
                <td>
                    <?php if ($row["gambar"]): ?>
                        <img src="../assets/uploads/<?= htmlspecialchars($row["gambar"]) ?>" alt="" width="60">
                    <?php endif; ?>
                </td>
                <td><?= htmlspecialchars($row["nama"]) ?></td>
                <td><?= htmlspecialchars($row["nama_kategori"]) ?></td>
                <td>Rp <?= number_format($row["harga"], 0, ",", ".") ?></td>
                <td><?= $row["stok"] ?></td>
                <td>
                    <a href="?edit=<?= $row["id"] ?>">Edit</a> |
                    <a href="?hapus=<?= $row["id"] ?>" onclick="return confirm('Hapus produk ini?')">Hapus</a>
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