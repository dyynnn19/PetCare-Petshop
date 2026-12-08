<?php
require_once __DIR__ . '/config/app.php';
require_login();

$edit = null;
$pesan = '';

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM pelanggan WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'simpan') {
        $id = (int)($_POST['id'] ?? 0);
        $nama = trim($_POST['nama_pelanggan'] ?? '');
        $telepon = trim($_POST['telepon'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $alamat = trim($_POST['alamat'] ?? '');

        if ($nama === '') {
            $pesan = 'Nama pelanggan wajib diisi.';
        } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $pesan = 'Format email tidak valid.';
        } else {
            if ($id > 0) {
                $stmt = $pdo->prepare("
                    UPDATE pelanggan
                    SET nama_pelanggan = ?, telepon = ?,
                        email = ?, alamat = ?
                    WHERE id = ?
                ");
                $stmt->execute([$nama, $telepon, $email, $alamat, $id]);
                flash('Data pelanggan berhasil diperbarui.');
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO pelanggan
                    (nama_pelanggan, telepon, email, alamat)
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([$nama, $telepon, $email, $alamat]);
                flash('Pelanggan berhasil ditambahkan.');
            }

            redirect('pelanggan.php');
        }
    }

    if ($aksi === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);

        $stmt = $pdo->prepare("DELETE FROM pelanggan WHERE id = ?");
        $stmt->execute([$id]);

        flash('Data pelanggan berhasil dihapus.');
        redirect('pelanggan.php');
    }
}

$pelanggan = $pdo->query("
    SELECT * FROM pelanggan
    ORDER BY id DESC
")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-heading">
    <div>
        <h1>Data Pelanggan</h1>
        <p>Kelola informasi pelanggan PetCare.</p>
    </div>
</div>

<?php if ($pesan): ?>
    <div class="alert alert-danger"><?= e($pesan) ?></div>
<?php endif; ?>

<div class="card">
    <h3><?= $edit ? 'Edit Pelanggan' : 'Tambah Pelanggan' ?></h3>

    <form method="POST">
        <input type="hidden" name="aksi" value="simpan">
        <input type="hidden" name="id" value="<?= e($edit['id'] ?? '') ?>">

        <div class="form-group">
            <label>Nama Pelanggan</label>
            <input
                type="text"
                name="nama_pelanggan"
                value="<?= e($edit['nama_pelanggan'] ?? '') ?>"
                placeholder="Masukkan nama pelanggan"
                required
            >
        </div>

        <div class="form-group">
            <label>Nomor Telepon</label>
            <input
                type="text"
                name="telepon"
                value="<?= e($edit['telepon'] ?? '') ?>"
                placeholder="Contoh: 081234567890"
            >
        </div>

        <div class="form-group">
            <label>Email</label>
            <input
                type="email"
                name="email"
                value="<?= e($edit['email'] ?? '') ?>"
                placeholder="Contoh: nama@email.com"
            >
        </div>

        <div class="form-group">
            <label>Alamat</label>
            <textarea
                name="alamat"
                placeholder="Masukkan alamat pelanggan"
            ><?= e($edit['alamat'] ?? '') ?></textarea>
        </div>

        <button type="submit" class="btn btn-primary">
            <?= $edit ? 'Update Pelanggan' : 'Simpan Pelanggan' ?>
        </button>

        <?php if ($edit): ?>
            <a href="pelanggan.php" class="btn btn-secondary">Batal</a>
        <?php endif; ?>
    </form>
</div>

<div class="card">
    <h3>Daftar Pelanggan</h3>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama</th>
                    <th>Telepon</th>
                    <th>Email</th>
                    <th>Alamat</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                <?php if (!$pelanggan): ?>
                    <tr>
                        <td colspan="6">Belum ada data pelanggan.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($pelanggan as $i => $p): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= e($p['nama_pelanggan']) ?></td>
                            <td><?= e($p['telepon']) ?></td>
                            <td><?= e($p['email']) ?></td>
                            <td><?= e($p['alamat']) ?></td>
                            <td>
                                <a
                                    href="pelanggan.php?edit=<?= e($p['id']) ?>"
                                    class="btn btn-primary"
                                >Edit</a>

                                <form method="POST" style="display:inline"
                                    onsubmit="return confirm('Hapus pelanggan ini?')">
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