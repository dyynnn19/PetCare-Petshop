<?php
require_once __DIR__ . '/config/app.php';
require_login();

$edit = null;
$pesan = '';

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM produk WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'simpan') {
        $id = (int)($_POST['id'] ?? 0);
        $kategori_id = (int)($_POST['kategori_id'] ?? 0);
        $nama = trim($_POST['nama_produk'] ?? '');
        $harga = (float)($_POST['harga'] ?? 0);
        $stok = (int)($_POST['stok'] ?? 0);
        $deskripsi = trim($_POST['deskripsi'] ?? '');

        if ($nama === '' || $harga < 0 || $stok < 0) {
            $pesan = 'Periksa kembali nama, harga, dan stok produk.';
        } else {
            $kategori_id = $kategori_id > 0 ? $kategori_id : null;

            if ($id > 0) {
                $stmt = $pdo->prepare("
                    UPDATE produk
                    SET kategori_id = ?, nama_produk = ?,
                        harga = ?, stok = ?, deskripsi = ?
                    WHERE id = ?
                ");

                $stmt->execute([
                    $kategori_id, $nama, $harga,
                    $stok, $deskripsi, $id
                ]);

                flash('Produk berhasil diperbarui.');
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO produk
                    (kategori_id, nama_produk, harga, stok, deskripsi)
                    VALUES (?, ?, ?, ?, ?)
                ");

                $stmt->execute([
                    $kategori_id, $nama, $harga,
                    $stok, $deskripsi
                ]);

                flash('Produk berhasil ditambahkan.');
            }

            redirect('produk.php');
        }
    }

    if ($aksi === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);

        try {
            $stmt = $pdo->prepare("DELETE FROM produk WHERE id = ?");
            $stmt->execute([$id]);
            flash('Produk berhasil dihapus.');
        } catch (PDOException $e) {
            flash('Produk tidak bisa dihapus karena sudah digunakan dalam transaksi.', 'error');
        }

        redirect('produk.php');
    }
}

$kategori = $pdo->query("
    SELECT * FROM kategori ORDER BY nama_kategori ASC
")->fetchAll();

$produk = $pdo->query("
    SELECT produk.*, kategori.nama_kategori
    FROM produk
    LEFT JOIN kategori ON produk.kategori_id = kategori.id
    ORDER BY produk.id DESC
")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-heading">
    <div>
        <h1>Data Produk</h1>
        <p>Kelola produk dan stok PetCare.</p>
    </div>
</div>

<?php if ($pesan): ?>
    <div class="alert alert-danger"><?= e($pesan) ?></div>
<?php endif; ?>

<div class="card">
    <h3><?= $edit ? 'Edit Produk' : 'Tambah Produk' ?></h3>

    <form method="POST">
        <input type="hidden" name="aksi" value="simpan">
        <input type="hidden" name="id" value="<?= e($edit['id'] ?? '') ?>">

        <div class="form-group">
            <label>Nama Produk</label>
            <input
                type="text"
                name="nama_produk"
                value="<?= e($edit['nama_produk'] ?? '') ?>"
                placeholder="Contoh: Makanan Kucing"
                required
            >
        </div>

        <div class="form-group">
            <label>Kategori</label>
            <select name="kategori_id">
                <option value="0">Tanpa Kategori</option>
                <?php foreach ($kategori as $k): ?>
                    <option
                        value="<?= e($k['id']) ?>"
                        <?= (isset($edit['kategori_id']) &&
                            $edit['kategori_id'] == $k['id']) ? 'selected' : '' ?>
                    >
                        <?= e($k['nama_kategori']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Harga</label>
            <input
                type="number"
                name="harga"
                min="0"
                step="0.01"
                value="<?= e($edit['harga'] ?? '') ?>"
                required
            >
        </div>

        <div class="form-group">
            <label>Stok</label>
            <input
                type="number"
                name="stok"
                min="0"
                value="<?= e($edit['stok'] ?? '') ?>"
                required
            >
        </div>

        <div class="form-group">
            <label>Deskripsi</label>
            <textarea name="deskripsi"><?= e($edit['deskripsi'] ?? '') ?></textarea>
        </div>

        <button type="submit" class="btn btn-primary">
            <?= $edit ? 'Update Produk' : 'Simpan Produk' ?>
        </button>

        <?php if ($edit): ?>
            <a href="produk.php" class="btn btn-secondary">Batal</a>
        <?php endif; ?>
    </form>
</div>

<div class="card">
    <h3>Daftar Produk</h3>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Produk</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th>Stok</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                <?php if (!$produk): ?>
                    <tr>
                        <td colspan="6">Belum ada produk.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($produk as $i => $p): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= e($p['nama_produk']) ?></td>
                            <td><?= e($p['nama_kategori'] ?? '-') ?></td>
                            <td><?= rupiah($p['harga']) ?></td>
                            <td><?= e($p['stok']) ?></td>
                            <td>
                                <a
                                    href="produk.php?edit=<?= e($p['id']) ?>"
                                    class="btn btn-primary"
                                >Edit</a>

                                <form method="POST" style="display:inline"
                                    onsubmit="return confirm('Hapus produk ini?')">
                                    <input type="hidden" name="aksi" value="hapus">
                                    <input type="hidden" name="id" value="<?= e($p['id']) ?>">
                                    <button type="submit" class="btn btn-danger">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>