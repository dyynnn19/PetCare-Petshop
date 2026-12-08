<?php
require_once __DIR__ . '/config/app.php';
require_login();

$tanggal_awal = $_GET['from'] ?? date('Y-m-01');
$tanggal_akhir = $_GET['to'] ?? date('Y-m-d');

$stmt = $pdo->prepare("
    SELECT
        t.id,
        t.kode_transaksi,
        t.tanggal,
        t.total,
        p.nama_pelanggan
    FROM transaksi t
    LEFT JOIN pelanggan p ON p.id = t.pelanggan_id
    WHERE DATE(t.tanggal) BETWEEN ? AND ?
    ORDER BY t.tanggal DESC
");

$stmt->execute([$tanggal_awal, $tanggal_akhir]);
$laporan = $stmt->fetchAll();

$total_pendapatan = 0;

foreach ($laporan as $item) {
    $total_pendapatan += (float)$item['total'];
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-heading">
    <div>
        <h1>Laporan Penjualan</h1>
        <p>Lihat laporan penjualan PetCare berdasarkan periode.</p>
    </div>
</div>

<div class="card">
    <h3>Filter Laporan</h3>

    <form method="GET">
        <div class="form-group">
            <label>Tanggal Awal</label>
            <input
                type="date"
                name="from"
                value="<?= e($tanggal_awal) ?>"
                required
            >
        </div>

        <div class="form-group">
            <label>Tanggal Akhir</label>
            <input
                type="date"
                name="to"
                value="<?= e($tanggal_akhir) ?>"
                required
            >
        </div>

        <button type="submit" class="btn btn-primary">
            Tampilkan Laporan
        </button>

        <a
            href="cetak_pdf.php?from=<?= urlencode($tanggal_awal) ?>&to=<?= urlencode($tanggal_akhir) ?>"
            class="btn btn-success"
            target="_blank"
        >
            Cetak PDF
        </a>
    </form>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <h4>Total Transaksi</h4>
        <h2><?= count($laporan) ?></h2>
    </div>

    <div class="stat-card">
        <h4>Total Pendapatan</h4>
        <h2><?= rupiah($total_pendapatan) ?></h2>
    </div>
</div>

<div class="card">
    <h3>Data Penjualan</h3>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Kode Transaksi</th>
                    <th>Tanggal</th>
                    <th>Pelanggan</th>
                    <th>Total</th>
                </tr>
            </thead>

            <tbody>
                <?php if (empty($laporan)): ?>
                    <tr>
                        <td colspan="5">Belum ada data penjualan.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($laporan as $i => $item): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= e($item['kode_transaksi']) ?></td>
                            <td><?= e($item['tanggal']) ?></td>
                            <td>
                                <?= e($item['nama_pelanggan'] ?? 'Umum') ?>
                            </td>
                            <td><?= rupiah($item['total']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>