<?php
require_once __DIR__ . '/../config/app.php';
require_login();

$current = basename($_SERVER['PHP_SELF']);

$menu = [
    ['index.php', '🏠', 'Dashboard'],
    ['kategori.php', '📂', 'Kategori'],
    ['produk.php', '🛍️', 'Produk'],
    ['pelanggan.php', '👥', 'Pelanggan'],
    ['hewan.php', '🐾', 'Hewan Peliharaan'],
    ['transaksi.php', '🧾', 'Transaksi'],
    ['laporan.php', '📊', 'Laporan PDF']
];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PetCare Pet Shop</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<div class="app">

    <aside class="sidebar">
        <a href="index.php" class="brand">
            <span class="brand-icon">🐾</span>
            <span>
                PetCare
                <small>Pet Shop Manager</small>
            </span>
        </a>

        <p class="nav-label">MENU UTAMA</p>

        <?php foreach ($menu as $m): ?>
            <a
                href="<?= e($m[0]) ?>"
                class="nav-link <?= $current === $m[0] ? 'active' : '' ?>"
            >
                <span><?= $m[1] ?></span>
                <?= e($m[2]) ?>
            </a>
        <?php endforeach; ?>

        <div class="sidebar-bottom">
            <div class="user-mini">
                <div class="avatar">A</div>
                <div>
                    <?= e($_SESSION['user_name'] ?? 'Admin') ?>
                    <small>Administrator</small>
                </div>
            </div>

            <a href="logout.php" class="nav-link logout">
                ↪ Keluar
            </a>
        </div>
    </aside>

    <main class="main">

        <header class="topbar">
            <div>
                <span class="eyebrow">PETCARE MANAGEMENT</span>
                <h2>PetCare Pet Shop</h2>
            </div>

            <div class="top-user">
                Halo, <?= e($_SESSION['user_name'] ?? 'Admin') ?> 👋
            </div>
        </header>

        <section class="content">

        <?php
        if (!empty($_SESSION['flash'])):
            $f = $_SESSION['flash'];
            unset($_SESSION['flash']);
        ?>
            <div class="alert <?= e($f['type']) ?>">
                <?= e($f['message']) ?>
            </div>
        <?php endif; ?>