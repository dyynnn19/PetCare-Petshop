<?php
require_once __DIR__ . '/config/app.php';
require_login();

$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');

if (
    !preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) ||
    !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) ||
    $from > $to
) {
    exit('Rentang tanggal tidak valid.');
}

$stmt = $pdo->prepare("
    SELECT t.*, p.nama_pelanggan
    FROM transaksi t
    LEFT JOIN pelanggan p ON p.id = t.pelanggan_id
    WHERE DATE(t.tanggal) BETWEEN ? AND ?
    ORDER BY t.tanggal DESC
");

$stmt->execute([$from, $to]);
$rows = $stmt->fetchAll();

$total = array_sum(array_column($rows, 'total'));

if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/dompdf-3.1.6 (1)/dompdf/vendor/autoload.php';

    $html = '
    <h2 style="text-align:center;">Laporan Penjualan PetCare</h2>
    <p>Periode: ' . e($from) . ' sampai ' . e($to) . '</p>

    <table width="100%" border="1" cellpadding="7"
        cellspacing="0" style="border-collapse:collapse;">
        <tr>
            <th>Kode Transaksi</th>
            <th>Tanggal</th>
            <th>Pelanggan</th>
            <th>Total</th>
        </tr>';

    foreach ($rows as $r) {
        $html .= '
        <tr>
            <td>' . e($r['kode_transaksi']) . '</td>
            <td>' . e($r['tanggal']) . '</td>
            <td>' . e($r['nama_pelanggan'] ?? 'Umum') . '</td>
            <td>' . rupiah($r['total']) . '</td>
        </tr>';
    }

    $html .= '
        <tr>
            <th colspan="3">Total Pendapatan</th>
            <th>' . rupiah($total) . '</th>
        </tr>
    </table>';

    $pdf = new \Dompdf\Dompdf();
    $pdf->loadHtml($html);
    $pdf->setPaper('A4', 'portrait');
    $pdf->render();
    $pdf->stream('laporan-petcare.pdf');
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan PetCare</title>
</head>
<body>

<button onclick="window.print()">Cetak / Simpan PDF</button>

<h2 style="text-align:center;">Laporan Penjualan PetCare</h2>

<p>Periode: <?= e($from) ?> sampai <?= e($to) ?></p>

<table border="1" cellpadding="8" cellspacing="0" width="100%">
    <tr>
        <th>Kode Transaksi</th>
        <th>Tanggal</th>
        <th>Pelanggan</th>
        <th>Total</th>
    </tr>

    <?php foreach ($rows as $r): ?>
        <tr>
            <td><?= e($r['kode_transaksi']) ?></td>
            <td><?= e($r['tanggal']) ?></td>
            <td><?= e($r['nama_pelanggan'] ?? 'Umum') ?></td>
            <td><?= rupiah($r['total']) ?></td>
        </tr>
    <?php endforeach; ?>

    <tr>
        <th colspan="3">Total Pendapatan</th>
        <th><?= rupiah($total) ?></th>
    </tr>
</table>

</body>
</html>