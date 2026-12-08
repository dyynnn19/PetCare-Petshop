<?php
require_once __DIR__ . '/config/app.php';
require_login();

$edit = null;
$pesan = '';

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM kategori WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'simpan') {
        $id = (int)($_POST['id'] ?? 0);
        $nama = trim($_POST['nama_kategori'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? '');

        if ($nama === '') {
            $pesan = 'Nama kategori wajib diisi.';
        } else {
            if ($id > 0) {
                $stmt = $pdo->prepare("
                    UPDATE kategori
                    SET nama_kategori = ?, deskripsi = ?
                    WHERE id = ?
                ");
                $stmt->execute([$nama, $deskripsi, $id]);
                flash('Kategori berhasil diperbarui.');
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO kategori (nama_kategori, deskripsi)
                    VALUES (?, ?)
                ");
                $stmt->execute([$nama, $deskripsi]);
                flash('Kategori berhasil ditambahkan.');
            }

            redirect('kategori.php');
        }
    }

    if ($aksi === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);

        $stmt = $pdo->prepare("DELETE FROM kategori WHERE id = ?");
        $stmt->execute([$id]);

        flash('Kategori berhasil dihapus.');
        redirect('kategori.php');
    }
}

$kategori = $pdo->query("
    SELECT * FROM kategori
    ORDER BY id DESC
")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-heading">
    <div>
        <h1>Data Kategori</h1>
        <p>Kelola kategori produk PetCare.</p>
    </div>
</div>

<?php if ($pesan): ?>
    <div class="alert alert-danger"><?= e($pesan) ?></div>
<?php endif; ?>

<div class="card">
    <h3><?= $edit ? 'Edit Kategori' : 'Tambah Kategori' ?></h3>

    <form method="POST">
        <input type="hidden" name="aksi" value="simpan">
        <input
            type="hidden"
            name="id"
            value="<?= e($edit['id'] ?? '') ?>"
        >

        <div class="form-group">
            <label>Nama Kategori</label>
            <input
                type="text"
                name="nama_kategori"
                value="<?= e($edit['nama_kategori'] ?? '') ?>"
                placeholder="Contoh: Makanan Kucing"
                required
            >
        </div>

        <div class="form-group">
            <label>Deskripsi</label>
            <textarea
                name="deskripsi"
                placeholder="Masukkan deskripsi kategori"
            ><?= e($edit['deskripsi'] ?? '') ?></textarea>
        </div>

        <button type="submit" class="btn btn-primary">
            <?= $edit ? 'Update Kategori' : 'Simpan Kategori' ?>
        </button>

        <?php if ($edit): ?>
            <a href="kategori.php" class="btn btn-secondary">
                Batal
            </a>
        <?php endif; ?>
    </form>
</div>

<div class="card">
    <h3>Daftar Kategori</h3>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Kategori</th>
                    <th>Deskripsi</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                <?php if (!$kategori): ?>
                    <tr>
                        <td colspan="4">Belum ada kategori.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($kategori as $i => $k): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= e($k['nama_kategori']) ?></td>
                            <td><?= e($k['deskripsi']) ?></td>
                            <td>
                                <a
                                    href="kategori.php?edit=<?= e($k['id']) ?>"
                                    class="btn btn-primary"
                                >
                                    Edit
                                </a>

                                <form method="POST" style="display:inline"
                                    onsubmit="return confirm('Hapus kategori ini?')">
                                    <input type="hidden" name="aksi" value="hapus">
                                    <input type="hidden" name="id" value="<?= e($k['id']) ?>">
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