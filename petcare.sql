CREATE DATABASE IF NOT EXISTS petcare_db;
USE petcare_db;

-- 1. Tabel pengguna
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL
);

-- 2. Tabel kategori
CREATE TABLE kategori (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(100) NOT NULL,
    deskripsi TEXT
);

-- 3. Tabel produk
CREATE TABLE produk (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kategori_id INT,
    nama_produk VARCHAR(150) NOT NULL,
    harga DECIMAL(12,2) NOT NULL,
    stok INT NOT NULL DEFAULT 0,
    deskripsi TEXT,
    FOREIGN KEY (kategori_id) REFERENCES kategori(id)
        ON DELETE SET NULL
        ON UPDATE CASCADE
);

-- 4. Tabel pelanggan
CREATE TABLE pelanggan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_pelanggan VARCHAR(100) NOT NULL,
    telepon VARCHAR(20),
    email VARCHAR(100),
    alamat TEXT
);

-- 5. Tabel hewan
CREATE TABLE hewan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pelanggan_id INT,
    nama_hewan VARCHAR(100) NOT NULL,
    jenis VARCHAR(100),
    ras VARCHAR(100),
    umur INT,
    jenis_kelamin VARCHAR(20),
    FOREIGN KEY (pelanggan_id) REFERENCES pelanggan(id)
        ON DELETE SET NULL
        ON UPDATE CASCADE
);

-- 6. Tabel transaksi
CREATE TABLE transaksi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_transaksi VARCHAR(50) NOT NULL UNIQUE,
    pelanggan_id INT NULL,
    tanggal DATETIME NOT NULL,
    total DECIMAL(12,2) NOT NULL DEFAULT 0,
    FOREIGN KEY (pelanggan_id) REFERENCES pelanggan(id)
        ON DELETE SET NULL
        ON UPDATE CASCADE
);

-- 7. Tabel detail transaksi
CREATE TABLE detail_transaksi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaksi_id INT NOT NULL,
    produk_id INT NOT NULL,
    jumlah INT NOT NULL,
    harga DECIMAL(12,2) NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL,
    FOREIGN KEY (transaksi_id) REFERENCES transaksi(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    FOREIGN KEY (produk_id) REFERENCES produk(id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
);