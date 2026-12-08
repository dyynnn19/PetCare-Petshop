<?php
require_once __DIR__ . '/config/app.php';
require_login();

$pesan = '';
$edit = null;
$detail_edit = null;

// Ambil data transaksi untuk diedit
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("
        SELECT * FROM transaksi WHERE id = ?
    ");
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch();

    if ($edit) {
        $stmt = $pdo->prepare("
            SELECT * FROM detail_transaksi
            WHERE transaksi_id = ?
            LIMIT 1
        ");
        $stmt->execute([$edit['id']]);
        $detail_edit = $stmt->fetch();
    }

    if (!$detail_edit) {
        $edit = null;
    }
}

// Proses simpan transaksi baru atau edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    $pelanggan_id = (int)($_POST['pelanggan_id'] ?? 0);
    $produk_id = (int)($_POST['produk_id'] ?? 0);
    $jumlah = (int)($_POST['jumlah'] ?? 0);
    $id = (int)($_POST['id'] ?? 0);

    if ($produk_id <= 0 || $jumlah <= 0) {
        $pesan = 'Pilih produk dan masukkan jumlah yang benar.';
    } else {
        try {
            $pdo->beginTransaction();

            if ($aksi === 'simpan' && $id === 0) {
                $stmt = $pdo->prepare("
                    SELECT * FROM produk
                    WHERE id = ? FOR UPDATE
                ");
                $stmt->execute([$produk_id]);
                $produk = $stmt->fetch();

                if (!$produk || $produk['stok'] < $jumlah) {
                    throw new Exception('Produk tidak tersedia atau stok tidak mencukupi.');
                }

                $harga = (float)$produk['harga'];
                $subtotal = $harga * $jumlah;
                $kode = 'TRX-' . date('YmdHis') . random_int(100, 999);

                $stmt = $pdo->prepare("
                    INSERT INTO transaksi
                    (kode_transaksi, pelanggan_id, tanggal, total)
                    VALUES (?, ?, NOW(), ?)
                ");
                $stmt->execute([
                    $kode,
                    $pelanggan_id > 0 ? $pelanggan_id : null,
                    $subtotal
                ]);

                $transaksi_id = $pdo->lastInsertId();

                $stmt = $pdo->prepare("
                    INSERT INTO detail_transaksi
                    (transaksi_id, produk_id, jumlah, harga, subtotal)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $transaksi_id, $produk_id,
                    $jumlah, $harga, $subtotal
                ]);

                $stmt = $pdo->prepare("
                    UPDATE produk SET stok = stok - ?
                    WHERE id = ?
                ");
                $stmt->execute([$jumlah, $produk_id]);

                $pesan_sukses = 'Transaksi berhasil ditambahkan.';

            } elseif ($aksi === 'simpan' && $id > 0) {
                $stmt = $pdo->prepare("
                    SELECT * FROM transaksi
                    WHERE id = ? FOR UPDATE
                ");
                $stmt->execute([$id]);
                $transaksi = $stmt->fetch();

                if (!$transaksi) {
                    throw new Exception('Transaksi tidak ditemukan.');
                }

                $stmt = $pdo->prepare("
                    SELECT * FROM detail_transaksi
                    WHERE transaksi_id = ? FOR UPDATE
                ");
                $stmt->execute([$id]);
                $detail_lama = $stmt->fetch();

                if (!$detail_lama) {
                    throw new Exception('Detail transaksi tidak ditemukan.');
                }

                // Kunci produk lama dan produk baru
                $produk_ids = array_unique([
                    (int)$detail_lama['produk_id'],
                    $produk_id
                ]);
                sort($produk_ids);

                $produk_terkunci = [];

                foreach ($produk_ids as $pid) {
                    $stmt = $pdo->prepare("
                        SELECT * FROM produk
                        WHERE id = ? FOR UPDATE
                    ");
                    $stmt->execute([$pid]);
                    $produk_terkunci[$pid] = $stmt->fetch();
                }

                $produk_baru = $produk_terkunci[$produk_id];

                if (!$produk_baru) {
                    throw new Exception('Produk baru tidak ditemukan.');
                }

                // Stok tersedia ditambah stok lama yang dikembalikan
                $stok_tersedia = (int)$produk_baru['stok'];

                if ($produk_id == $detail_lama['produk_id']) {
                    $stok_tersedia += (int)$detail_lama['jumlah'];
                }

                if ($stok_tersedia < $jumlah) {
                    throw new Exception('Stok produk tidak mencukupi.');
                }

                // Kembalikan stok produk lama
                $stmt = $pdo->prepare("
                    UPDATE produk SET stok = stok + ?
                    WHERE id = ?
                ");
                $stmt->execute([
                    $detail_lama['jumlah'],
                    $detail_lama['produk_id']
                ]);

                // Kurangi stok produk baru
                $stmt = $pdo->prepare("
                    UPDATE produk SET stok = stok - ?
                    WHERE id = ?
                ");
                $stmt->execute([$jumlah, $produk_id]);

                $harga = (float)$produk_baru['harga'];
                $subtotal = $harga * $jumlah;

                $stmt = $pdo->prepare("
                    UPDATE detail_transaksi
                    SET produk_id = ?, jumlah = ?,
                        harga = ?, subtotal = ?
                    WHERE id = ?
                ");
                $stmt->execute([
                    $produk_id, $jumlah,
                    $harga, $subtotal, $detail_lama['id']
                ]);

                $stmt = $pdo->prepare("
                    UPDATE transaksi
                    SET pelanggan_id = ?, total = ?
                    WHERE id = ?
                ");
                $stmt->execute([
                    $pelanggan_id > 0 ? $pelanggan_id : null,
                    $subtotal,
                    $id
                ]);

                $pesan_sukses = 'Transaksi berhasil diperbarui.';
            } else {
                throw new Exception('Permintaan tidak valid.');
            }

            $pdo->commit();
            flash($pesan_sukses);
            redirect('transaksi.php');

        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $pesan = $e->getMessage();
        }
    }
}

$pelanggan = $pdo->query("
    SELECT id, nama_pelanggan
    FROM pelanggan ORDER BY nama_pelanggan
")->fetchAll();

$produk = $pdo->query("
    SELECT id, nama_produk, harga, stok
    FROM produk ORDER BY nama_produk
")->fetchAll();

$riwayat = $pdo->query("
    SELECT t.*, p.nama_pelanggan,
           COUNT(d.id) AS jumlah_item
    FROM transaksi t
    LEFT JOIN pelanggan p ON p.id = t.pelanggan_id
    LEFT JOIN detail_transaksi d ON d.transaksi_id = t.id
    GROUP BY t.id
    ORDER BY t.tanggal DESC
")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-heading">
    <div>
        <h1>Transaksi Penjualan</h1>
        <p>Kelola penjualan produk PetCare.</p>
    </div>
</div>

<?php if ($pesan): ?>
    <div class="alert alert-danger"><?= e($pesan) ?></div>
<?php endif; ?>

<div class="card">
    <h3><?= $edit ? 'Edit Transaksi' : 'Buat Transaksi Baru' ?></h3>

    <form method="POST">
        <input type="hidden" name="aksi" value="simpan">
        <input type="hidden" name="id" value="<?= e($edit['id'] ?? 0) ?>">

        <div class="form-group">
            <label>Pelanggan</label>
            <select name="pelanggan_id">
                <option value="0">Pelanggan Umum</option>
                <?php foreach ($pelanggan as $p): ?>
                    <option value="<?= e($p['id']) ?>"
                        <?= (isset($edit['pelanggan_id']) &&
                            $edit['pelanggan_id'] == $p['id']) ? 'selected' : '' ?>>
                        <?= e($p['nama_pelanggan']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Produk</label>
            <select name="produk_id" required>
                <option value="">-- Pilih Produk --</option>
                <?php foreach ($produk as $p): ?>
                    <option value="<?= e($p['id']) ?>"
                        <?= (isset($detail_edit['produk_id']) &&
                            $detail_edit['produk_id'] == $p['id']) ? 'selected' : '' ?>>
                        <?= e($p['nama_produk']) ?>
                        - <?= rupiah($p['harga']) ?>
                        (Stok: <?= e($p['stok']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Jumlah</label>
            <input
                type="number"
                name="jumlah"
                min="1"
                value="<?= e($detail_edit['jumlah'] ?? 1) ?>"
                required
            >
        </div>

        <button type="submit" class="btn btn-primary">
            <?= $edit ? 'Update Transaksi' : 'Simpan Transaksi' ?>
        </button>

        <?php if ($edit): ?>
            <a href="transaksi.php" class="btn btn-secondary">Batal</a>
        <?php endif; ?>
    </form>
</div>

<div class="card">
    <h3>Riwayat Transaksi</h3>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Tanggal</th>
                    <th>Pelanggan</th>
                    <th>Jumlah Item</th>
                    <th>Total</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                <?php if (!$riwayat): ?>
                    <tr>
                        <td colspan="6">Belum ada transaksi.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($riwayat as $r): ?>
                        <tr>
                            <td><?= e($r['kode_transaksi']) ?></td>
                            <td><?= e($r['tanggal']) ?></td>
                            <td><?= e($r['nama_pelanggan'] ?? 'Umum') ?></td>
                            <td><?= e($r['jumlah_item']) ?></td>
                            <td><?= rupiah($r['total']) ?></td>
                            <td>
                                <a
                                    href="transaksi.php?edit=<?= e($r['id']) ?>"
                                    class="btn btn-primary"
                                >Edit</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>