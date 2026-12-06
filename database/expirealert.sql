
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `expirealert`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `expirealert`;
DROP TABLE IF EXISTS `riwayat_stok`;
DROP TABLE IF EXISTS `stok`;
DROP TABLE IF EXISTS `produk`;
DROP TABLE IF EXISTS `kategori`;
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id_user`    INT          NOT NULL AUTO_INCREMENT,
  `nama`       VARCHAR(100) NOT NULL,
  `email`      VARCHAR(100) NOT NULL,
  `password`   VARCHAR(255) NOT NULL COMMENT 'Hash bcrypt dari password_hash()',
  `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_user`),
  UNIQUE KEY `uk_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `kategori` (
  `id_kategori`   INT          NOT NULL AUTO_INCREMENT,
  `nama_kategori` VARCHAR(100) NOT NULL,
  `deskripsi`     TEXT         NULL,
  PRIMARY KEY (`id_kategori`),
  UNIQUE KEY `uk_kategori_nama` (`nama_kategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `produk` (
  `id_produk`   INT          NOT NULL AUTO_INCREMENT,
  `id_kategori` INT          NOT NULL,
  `id_user`     INT          NOT NULL,
  `nama_produk` VARCHAR(150) NOT NULL,
  `satuan`      VARCHAR(30)  NOT NULL,
  `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_produk`),
  KEY `idx_produk_kategori` (`id_kategori`),
  KEY `idx_produk_user` (`id_user`),
  CONSTRAINT `fk_produk_kategori`
    FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id_kategori`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_produk_user`
    FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `stok` (
  `id_stok`             INT          NOT NULL AUTO_INCREMENT,
  `id_produk`           INT          NOT NULL,
  `kode_batch`          VARCHAR(50)  NOT NULL,
  `jumlah`              INT UNSIGNED NOT NULL DEFAULT 0,
  `tanggal_masuk`       DATE         NOT NULL,
  `tanggal_kedaluwarsa` DATE         NOT NULL,
  PRIMARY KEY (`id_stok`),
  UNIQUE KEY `uk_stok_produk_batch` (`id_produk`, `kode_batch`),
  KEY `idx_stok_kedaluwarsa` (`tanggal_kedaluwarsa`),
  CONSTRAINT `fk_stok_produk`
    FOREIGN KEY (`id_produk`) REFERENCES `produk` (`id_produk`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `riwayat_stok` (
  `id_riwayat`       INT          NOT NULL AUTO_INCREMENT,
  `id_stok`          INT          NOT NULL,
  `id_user`          INT          NOT NULL,
  `jenis_aktivitas`  ENUM('Masuk','Terpakai','Buang Expired') NOT NULL,
  `jumlah_perubahan` INT UNSIGNED NOT NULL,
  `keterangan`       VARCHAR(255) NULL,
  `waktu_catat`      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_riwayat`),
  KEY `idx_riwayat_stok` (`id_stok`),
  KEY `idx_riwayat_user` (`id_user`),
  CONSTRAINT `fk_riwayat_stok`
    FOREIGN KEY (`id_stok`) REFERENCES `stok` (`id_stok`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_riwayat_user`
    FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
INSERT INTO `users` (`id_user`, `nama`, `email`, `password`) VALUES
(1, 'Admin Demo', 'demo@expirealert.com',
 '$2y$10$rWh2hDG/whUeomlHmly0/esQt6cxL74gRT7xUU3nkK/JMVhJo6zAa');
INSERT INTO `kategori` (`id_kategori`, `nama_kategori`, `deskripsi`) VALUES
(1, 'Makanan Kemasan',   'Roti, biskuit, dan makanan siap saji dalam kemasan'),
(2, 'Minuman',           'Jus, teh botol, dan minuman kemasan lainnya'),
(3, 'Produk Susu',       'Susu UHT, yogurt, keju, dan olahan susu'),
(4, 'Obat & Suplemen',   'Vitamin, suplemen, dan obat bebas');
INSERT INTO `produk` (`id_produk`, `id_kategori`, `id_user`, `nama_produk`, `satuan`) VALUES
(1, 1, 1, 'Roti Tawar Gandum',      'bungkus'),
(2, 2, 1, 'Jus Jeruk Botol 300 ml', 'botol'),
(3, 3, 1, 'Susu UHT Cokelat 200 ml','kotak'),
(4, 3, 1, 'Yogurt Plain 150 g',     'cup'),
(5, 4, 1, 'Vitamin C 500 mg',       'strip');
INSERT INTO `stok`
  (`id_stok`, `id_produk`, `kode_batch`, `jumlah`, `tanggal_masuk`, `tanggal_kedaluwarsa`) VALUES
(1, 1, 'ROTI-001', 6,   DATE_SUB(CURDATE(), INTERVAL 10 DAY), DATE_SUB(CURDATE(), INTERVAL 2 DAY)),
(2, 1, 'ROTI-002', 20,  DATE_SUB(CURDATE(), INTERVAL 2 DAY),  DATE_ADD(CURDATE(), INTERVAL 2 DAY)),
(3, 2, 'JUS-001',  48,  DATE_SUB(CURDATE(), INTERVAL 30 DAY), DATE_ADD(CURDATE(), INTERVAL 45 DAY)),
(4, 3, 'SUSU-001', 60,  DATE_SUB(CURDATE(), INTERVAL 20 DAY), DATE_ADD(CURDATE(), INTERVAL 90 DAY)),
(5, 3, 'SUSU-002', 30,  DATE_SUB(CURDATE(), INTERVAL 60 DAY), DATE_ADD(CURDATE(), INTERVAL 4 DAY)),
(6, 4, 'YGT-001',  12,  DATE_SUB(CURDATE(), INTERVAL 14 DAY), DATE_SUB(CURDATE(), INTERVAL 1 DAY)),
(7, 4, 'YGT-002',  36,  DATE_SUB(CURDATE(), INTERVAL 3 DAY),  DATE_ADD(CURDATE(), INTERVAL 7 DAY)),
(8, 5, 'VIT-001',  100, DATE_SUB(CURDATE(), INTERVAL 40 DAY), DATE_ADD(CURDATE(), INTERVAL 365 DAY));
INSERT INTO `riwayat_stok`
  (`id_stok`, `id_user`, `jenis_aktivitas`, `jumlah_perubahan`, `keterangan`, `waktu_catat`) VALUES
(1, 1, 'Masuk',    10,  'Stok awal batch ROTI-001',  DATE_SUB(NOW(), INTERVAL 10 DAY)),
(1, 1, 'Terpakai', 4,   'Dijual ke pelanggan',       DATE_SUB(NOW(), INTERVAL 6 DAY)),
(2, 1, 'Masuk',    20,  'Stok awal batch ROTI-002',  DATE_SUB(NOW(), INTERVAL 2 DAY)),
(3, 1, 'Masuk',    48,  'Stok awal batch JUS-001',   DATE_SUB(NOW(), INTERVAL 30 DAY)),
(4, 1, 'Masuk',    60,  'Stok awal batch SUSU-001',  DATE_SUB(NOW(), INTERVAL 20 DAY)),
(5, 1, 'Masuk',    36,  'Stok awal batch SUSU-002',  DATE_SUB(NOW(), INTERVAL 60 DAY)),
(5, 1, 'Terpakai', 6,   'Dipakai untuk promo paket', DATE_SUB(NOW(), INTERVAL 15 DAY)),
(6, 1, 'Masuk',    12,  'Stok awal batch YGT-001',   DATE_SUB(NOW(), INTERVAL 14 DAY)),
(7, 1, 'Masuk',    36,  'Stok awal batch YGT-002',   DATE_SUB(NOW(), INTERVAL 3 DAY)),
(8, 1, 'Masuk',    100, 'Stok awal batch VIT-001',   DATE_SUB(NOW(), INTERVAL 40 DAY));