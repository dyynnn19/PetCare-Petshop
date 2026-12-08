<?php
require_once __DIR__ . '/config/app.php';
require_login();

$totalProduk = (int) $pdo->query(
    "SELECT COUNT(*) FROM produk"
)->fetchColumn();

$totalPelanggan = (int) $pdo->query(
    "SELECT COUNT(*) FROM pelanggan"
)->fetchColumn();

$totalHewan = (int) $pdo->query(
    "SELECT COUNT(*) FROM hewan"
)->fetchColumn();

$totalTransaksi = (int) $pdo->query(
    "SELECT COUNT(*) FROM transaksi"
)->fetchColumn();

$totalPenjualan = (float) $pdo->query(
    "SELECT COALESCE(SUM(total), 0) FROM transaksi"
)->fetchColumn();

$transaksiTerbaru = $pdo->query("
    SELECT t.*, p.nama_pelanggan
    FROM transaksi t
    LEFT JOIN pelanggan p ON p.id = t.pelanggan_id
    ORDER BY t.id DESC
    LIMIT 5
")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-heading">
    <div>
        <h1>Dashboard</h1>
        <p>Selamat datang di sistem PetCare Pet Shop 🐾</p>
    </div>
</div>

<div class="stats-grid">

    <div class="stat-card">
        <div class="stat-icon">📦</div>
        <h3>Total Produk</h3>
        <h2><?= $totalProduk ?></h2>
    </div>

    <div class="stat-card">
        <div class="stat-icon">👥</div>
        <h3>Total Pelanggan</h3>
        <h2><?= $totalPelanggan ?></h2>
    </div>

    <div class="stat-card">
        <div class="stat-icon">🐶</div>
        <h3>Total Hewan</h3>
        <h2><?= $totalHewan ?></h2>
    </div>

    <div class="stat-card">
        <div class="stat-icon">🛒</div>
        <h3>Total Transaksi</h3>
        <h2><?= $totalTransaksi ?></h2>
    </div>

</div>

<div class="stat-card sales-card">
    <h3>💰 Total Penjualan</h3>
    <h2><?= rupiah($totalPenjualan) ?></h2>
</div>

<div class="content-card">
    <h2>Transaksi Terbaru</h2>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Kode Transaksi</th>
                    <th>Tanggal</th>
                    <th>Pelanggan</th>
                    <th>Total</th>
                </tr>
            </thead>

            <tbody>
                <?php if (!$transaksiTerbaru): ?>
                    <tr>
                        <td colspan="4">Belum ada transaksi.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($transaksiTerbaru as $t): ?>
                        <tr>
                            <td><?= e($t['kode_transaksi']) ?></td>
                            <td><?= e($t['tanggal']) ?></td>
                            <td><?= e($t['nama_pelanggan'] ?? 'Umum') ?></td>
                            <td><?= rupiah($t['total']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>