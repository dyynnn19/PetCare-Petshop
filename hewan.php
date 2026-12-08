<?php
require_once __DIR__ . '/config/app.php';
require_login();

$edit = null;
$pesan = '';

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM hewan WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'simpan') {
        $id = (int)($_POST['id'] ?? 0);
        $pelanggan_id = (int)($_POST['pelanggan_id'] ?? 0);
        $nama = trim($_POST['nama_hewan'] ?? '');
        $jenis = trim($_POST['jenis'] ?? '');
        $ras = trim($_POST['ras'] ?? '');
        $umur = (int)($_POST['umur'] ?? 0);
        $jenis_kelamin = $_POST['jenis_kelamin'] ?? '';

        if ($nama === '') {
            $pesan = 'Nama hewan wajib diisi.';
        } elseif ($umur < 0) {
            $pesan = 'Umur tidak boleh negatif.';
        } elseif (!in_array($jenis_kelamin, ['', 'Jantan', 'Betina'], true)) {
            $pesan = 'Jenis kelamin tidak valid.';
        } else {
            $pelanggan_id = $pelanggan_id > 0 ? $pelanggan_id : null;

            if ($id > 0) {
                $stmt = $pdo->prepare("
                    UPDATE hewan
                    SET pelanggan_id = ?, nama_hewan = ?,
                        jenis = ?, ras = ?, umur = ?, jenis_kelamin = ?
                    WHERE id = ?
                ");

                $stmt->execute([
                    $pelanggan_id, $nama, $jenis,
                    $ras, $umur, $jenis_kelamin, $id
                ]);

                flash('Data hewan berhasil diperbarui.');
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO hewan
                    (pelanggan_id, nama_hewan, jenis, ras, umur, jenis_kelamin)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");

                $stmt->execute([
                    $pelanggan_id, $nama, $jenis,
                    $ras, $umur, $jenis_kelamin
                ]);

                flash('Data hewan berhasil ditambahkan.');
            }

            redirect('hewan.php');
        }
    }

    if ($aksi === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);

        $stmt = $pdo->prepare("DELETE FROM hewan WHERE id = ?");
        $stmt->execute([$id]);

        flash('Data hewan berhasil dihapus.');
        redirect('hewan.php');
    }
}

$pelanggan = $pdo->query("
    SELECT * FROM pelanggan
    ORDER BY nama_pelanggan ASC
")->fetchAll();

$hewan = $pdo->query("
    SELECT hewan.*, pelanggan.nama_pelanggan
    FROM hewan
    LEFT JOIN pelanggan ON hewan.pelanggan_id = pelanggan.id
    ORDER BY hewan.id DESC
")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-heading">
    <div>
        <h1>Data Hewan</h1>
        <p>Kelola data hewan peliharaan pelanggan.</p>
    </div>
</div>

<?php if ($pesan): ?>
    <div class="alert alert-danger"><?= e($pesan) ?></div>
<?php endif; ?>

<div class="card">
    <h3><?= $edit ? 'Edit Data Hewan' : 'Tambah Hewan' ?></h3>

    <form method="POST">
        <input type="hidden" name="aksi" value="simpan">
        <input type="hidden" name="id" value="<?= e($edit['id'] ?? '') ?>">

        <div class="form-group">
            <label>Pemilik / Pelanggan</label>
            <select name="pelanggan_id">
                <option value="0">Belum Memiliki Pelanggan</option>

                <?php foreach ($pelanggan as $p): ?>
                    <option
                        value="<?= e($p['id']) ?>"
                        <?= (isset($edit['pelanggan_id']) &&
                            $edit['pelanggan_id'] == $p['id']) ? 'selected' : '' ?>
                    >
                        <?= e($p['nama_pelanggan']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Nama Hewan</label>
            <input
                type="text"
                name="nama_hewan"
                value="<?= e($edit['nama_hewan'] ?? '') ?>"
                placeholder="Contoh: Milo"
                required
            >
        </div>

        <div class="form-group">
            <label>Jenis Hewan</label>
            <input
                type="text"
                name="jenis"
                value="<?= e($edit['jenis'] ?? '') ?>"
                placeholder="Contoh: Kucing"
            >
        </div>

        <div class="form-group">
            <label>Ras</label>
            <input
                type="text"
                name="ras"
                value="<?= e($edit['ras'] ?? '') ?>"
                placeholder="Contoh: Persia"
            >
        </div>

        <div class="form-group">
            <label>Umur (tahun)</label>
            <input
                type="number"
                name="umur"
                min="0"
                value="<?= e($edit['umur'] ?? '0') ?>"
            >
        </div>

        <div class="form-group">
            <label>Jenis Kelamin</label>
            <select name="jenis_kelamin">
                <option value="">-- Pilih --</option>
                <option value="Jantan"
                    <?= ($edit['jenis_kelamin'] ?? '') === 'Jantan' ? 'selected' : '' ?>>
                    Jantan
                </option>
                <option value="Betina"
                    <?= ($edit['jenis_kelamin'] ?? '') === 'Betina' ? 'selected' : '' ?>>
                    Betina
                </option>
            </select>
        </div>

        <button type="submit" class="btn btn-primary">
            <?= $edit ? 'Update Hewan' : 'Simpan Hewan' ?>
        </button>

        <?php if ($edit): ?>
            <a href="hewan.php" class="btn btn-secondary">Batal</a>
        <?php endif; ?>
    </form>
</div>

<div class="card">
    <h3>Daftar Hewan Peliharaan</h3>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Hewan</th>
                    <th>Pemilik</th>
                    <th>Jenis</th>
                    <th>Ras</th>
                    <th>Umur</th>
                    <th>Kelamin</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                <?php if (!$hewan): ?>
                    <tr>
                        <td colspan="8">Belum ada data hewan.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($hewan as $i => $h): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= e($h['nama_hewan']) ?></td>
                            <td><?= e($h['nama_pelanggan'] ?? '-') ?></td>
                            <td><?= e($h['jenis']) ?></td>
                            <td><?= e($h['ras']) ?></td>
                            <td><?= e($h['umur']) ?> tahun</td>
                            <td><?= e($h['jenis_kelamin']) ?></td>
                            <td>
                                <a
                                    href="hewan.php?edit=<?= e($h['id']) ?>"
                                    class="btn btn-primary"
                                >Edit</a>

                                <form method="POST" style="display:inline"
                                    onsubmit="return confirm('Hapus data hewan ini?')">
                                    <input type="hidden" name="aksi" value="hapus">
                                    <input type="hidden" name="id" value="<?= e($h['id']) ?>">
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