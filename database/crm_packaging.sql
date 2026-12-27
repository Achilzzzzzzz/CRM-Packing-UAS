-- ============================================================================
-- Database: crm_packaging (PackCRM - Mini CRM Perusahaan Pengemasan)
-- Disiapkan untuk MySQL 5.7+ / MySQL 8.0+ / MariaDB (XAMPP / Laragon)
-- Anggota 1: Database, konfigurasi, authentication, dan integrasi
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `crm_packaging`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `crm_packaging`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `produksi`;
DROP TABLE IF EXISTS `pesanan`;
DROP TABLE IF EXISTS `detail_penawaran`;
DROP TABLE IF EXISTS `penawaran`;
DROP TABLE IF EXISTS `komunikasi`;
DROP TABLE IF EXISTS `lead`;
DROP TABLE IF EXISTS `produk`;
DROP TABLE IF EXISTS `pelanggan`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. Tabel users (Admin & Sales)
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(100) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'sales') NOT NULL DEFAULT 'sales',
  `no_telepon` VARCHAR(30) DEFAULT NULL,
  `status` ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabel pelanggan
CREATE TABLE `pelanggan` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_pelanggan` VARCHAR(120) NOT NULL,
  `nama_perusahaan` VARCHAR(150) NOT NULL,
  `no_whatsapp` VARCHAR(30) NOT NULL,
  `email` VARCHAR(120) DEFAULT NULL,
  `alamat` TEXT DEFAULT NULL,
  `jenis_usaha` VARCHAR(100) NOT NULL,
  `status` ENUM('Prospect', 'Customer') NOT NULL DEFAULT 'Prospect',
  `sales_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pelanggan_sales` (`sales_id`),
  KEY `idx_pelanggan_status` (`status`),
  CONSTRAINT `fk_pelanggan_sales` FOREIGN KEY (`sales_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabel produk
CREATE TABLE `produk` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_produk` VARCHAR(30) NOT NULL,
  `nama_produk` VARCHAR(150) NOT NULL,
  `kategori` VARCHAR(80) NOT NULL,
  `bahan` VARCHAR(120) NOT NULL,
  `ukuran` VARCHAR(80) NOT NULL,
  `harga_satuan` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `min_pemesanan` INT UNSIGNED NOT NULL DEFAULT 100,
  `deskripsi` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_produk_kode` (`kode_produk`),
  KEY `idx_produk_kategori` (`kategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabel lead (peluang penjualan / sales pipeline)
CREATE TABLE `lead` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `pelanggan_id` INT UNSIGNED NOT NULL,
  `produk_id` INT UNSIGNED DEFAULT NULL,
  `sales_id` INT UNSIGNED NOT NULL,
  `judul_lead` VARCHAR(180) NOT NULL,
  `jumlah_kebutuhan` INT UNSIGNED NOT NULL DEFAULT 0,
  `sumber_lead` VARCHAR(80) NOT NULL,
  `estimasi_nilai` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `prioritas` ENUM('Rendah', 'Sedang', 'Tinggi') NOT NULL DEFAULT 'Sedang',
  `catatan_kebutuhan` TEXT DEFAULT NULL,
  `status_pipeline` ENUM('New', 'Contacted', 'Qualified', 'Won', 'Lost') NOT NULL DEFAULT 'New',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_lead_pelanggan` (`pelanggan_id`),
  KEY `idx_lead_produk` (`produk_id`),
  KEY `idx_lead_sales` (`sales_id`),
  KEY `idx_lead_status` (`status_pipeline`),
  CONSTRAINT `fk_lead_pelanggan` FOREIGN KEY (`pelanggan_id`) REFERENCES `pelanggan` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_lead_produk` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_lead_sales` FOREIGN KEY (`sales_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabel komunikasi (catatan follow up & jadwal tindak lanjut pelanggan)
CREATE TABLE `komunikasi` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `pelanggan_id` INT UNSIGNED NOT NULL,
  `lead_id` INT UNSIGNED DEFAULT NULL,
  `sales_id` INT UNSIGNED NOT NULL,
  `tanggal_komunikasi` DATETIME NOT NULL,
  `jenis_komunikasi` ENUM('WhatsApp', 'Telepon', 'Email', 'Pertemuan Langsung', 'Pembuatan Sample', 'Pengiriman Sample', 'Kunjungan Lokasi') NOT NULL,
  `catatan` TEXT NOT NULL,
  `hasil` VARCHAR(180) NOT NULL,
  `jadwal_followup` DATETIME DEFAULT NULL,
  `status_followup` ENUM('Terjadwal', 'Selesai') NOT NULL DEFAULT 'Terjadwal',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_komunikasi_pelanggan` (`pelanggan_id`),
  KEY `idx_komunikasi_lead` (`lead_id`),
  KEY `idx_komunikasi_sales` (`sales_id`),
  KEY `idx_komunikasi_followup` (`jadwal_followup`),
  CONSTRAINT `fk_komunikasi_pelanggan` FOREIGN KEY (`pelanggan_id`) REFERENCES `pelanggan` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_komunikasi_lead` FOREIGN KEY (`lead_id`) REFERENCES `lead` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_komunikasi_sales` FOREIGN KEY (`sales_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Tabel penawaran (quotation)
CREATE TABLE `penawaran` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nomor_penawaran` VARCHAR(40) NOT NULL,
  `pelanggan_id` INT UNSIGNED NOT NULL,
  `lead_id` INT UNSIGNED DEFAULT NULL,
  `sales_id` INT UNSIGNED NOT NULL,
  `tanggal_penawaran` DATE NOT NULL,
  `total_harga` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `catatan` TEXT DEFAULT NULL,
  `status` ENUM('Draft', 'Dikirim', 'Disetujui', 'Ditolak') NOT NULL DEFAULT 'Draft',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_penawaran_nomor` (`nomor_penawaran`),
  KEY `idx_penawaran_pelanggan` (`pelanggan_id`),
  KEY `idx_penawaran_lead` (`lead_id`),
  KEY `idx_penawaran_sales` (`sales_id`),
  CONSTRAINT `fk_penawaran_pelanggan` FOREIGN KEY (`pelanggan_id`) REFERENCES `pelanggan` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_penawaran_lead` FOREIGN KEY (`lead_id`) REFERENCES `lead` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_penawaran_sales` FOREIGN KEY (`sales_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Tabel detail_penawaran (banyak produk per penawaran)
CREATE TABLE `detail_penawaran` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `penawaran_id` INT UNSIGNED NOT NULL,
  `produk_id` INT UNSIGNED NOT NULL,
  `jumlah` INT UNSIGNED NOT NULL,
  `harga_satuan` DECIMAL(15,2) NOT NULL,
  `subtotal` DECIMAL(15,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_detail_penawaran` (`penawaran_id`),
  KEY `idx_detail_produk` (`produk_id`),
  CONSTRAINT `fk_detail_penawaran` FOREIGN KEY (`penawaran_id`) REFERENCES `penawaran` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_detail_produk` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Tabel pesanan (satu penawaran disetujui -> maksimal satu pesanan)
CREATE TABLE `pesanan` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nomor_pesanan` VARCHAR(40) NOT NULL,
  `penawaran_id` INT UNSIGNED NOT NULL,
  `pelanggan_id` INT UNSIGNED NOT NULL,
  `sales_id` INT UNSIGNED NOT NULL,
  `tanggal_pemesanan` DATE NOT NULL,
  `total_harga` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `deadline` DATE NOT NULL,
  `catatan` TEXT DEFAULT NULL,
  `status` ENUM('Menunggu', 'Diproses', 'Selesai', 'Dikirim', 'Dibatalkan') NOT NULL DEFAULT 'Menunggu',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_pesanan_nomor` (`nomor_pesanan`),
  UNIQUE KEY `uk_pesanan_penawaran` (`penawaran_id`),
  KEY `idx_pesanan_pelanggan` (`pelanggan_id`),
  KEY `idx_pesanan_sales` (`sales_id`),
  CONSTRAINT `fk_pesanan_penawaran` FOREIGN KEY (`penawaran_id`) REFERENCES `penawaran` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_pesanan_pelanggan` FOREIGN KEY (`pelanggan_id`) REFERENCES `pelanggan` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_pesanan_sales` FOREIGN KEY (`sales_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Tabel produksi (monitoring produksi pengemasan per pesanan)
CREATE TABLE `produksi` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `pesanan_id` INT UNSIGNED NOT NULL,
  `tanggal_mulai` DATE DEFAULT NULL,
  `deadline` DATE NOT NULL,
  `tanggal_selesai` DATE DEFAULT NULL,
  `status_produksi` ENUM('Menunggu', 'Desain', 'Produksi', 'Quality Control', 'Selesai') NOT NULL DEFAULT 'Menunggu',
  `catatan` TEXT DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_produksi_pesanan` (`pesanan_id`),
  CONSTRAINT `fk_produksi_pesanan` FOREIGN KEY (`pesanan_id`) REFERENCES `pesanan` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- DATA DUMMY UNTUK PENGUJIAN
-- Password akun demo:
--   admin@packcrm.id -> admin123
--   budi@packcrm.id  -> sales123
--   siti@packcrm.id  -> sales123
-- ============================================================================

INSERT INTO `users` (`id`, `nama`, `email`, `password`, `role`, `no_telepon`, `status`) VALUES
(1, 'Raka Pratama (Admin)', 'admin@packcrm.id', '$2y$10$jMEnMHUY3jN7p7DIqRcBSO2lu1NJwVJln16MhFlfMre0VY8caywoq', 'admin', '081210001001', 'aktif'),
(2, 'Budi Santoso', 'budi@packcrm.id', '$2y$10$U1ettwSqzFATMCXPwvKdHeVmI3h40VUQTKTMiDPGx3Ucd7BHctMM.', 'sales', '081220002002', 'aktif'),
(3, 'Siti Rahmawati', 'siti@packcrm.id', '$2y$10$U1ettwSqzFATMCXPwvKdHeVmI3h40VUQTKTMiDPGx3Ucd7BHctMM.', 'sales', '081230003003', 'aktif');

INSERT INTO `pelanggan` (`id`, `nama_pelanggan`, `nama_perusahaan`, `no_whatsapp`, `email`, `alamat`, `jenis_usaha`, `status`, `sales_id`) VALUES
(1, 'Andi Wijaya', 'PT Kopi Nusantara Jaya', '081345678901', 'andi@kopinusantara.co.id', 'Jl. Raya Industri No. 45, Bekasi', 'Minuman & Kopi', 'Customer', 2),
(2, 'Dewi Lestari', 'CV Snack Gurih Mandiri', '081298765432', 'dewi@snackgurih.id', 'Jl. Mangga Dua Selatan No. 18, Jakarta', 'Makanan Ringan', 'Customer', 2),
(3, 'Hendra Kusuma', 'Kopi Senja Roastery', '085611223344', 'hendra@kopisenja.id', 'Jl. Dago Pakar No. 12, Bandung', 'Cafe & Bakery', 'Customer', 3),
(4, 'Rina Kartika', 'Dapur Sehat Catering', '087855667788', 'rina@dapursehat.com', 'Jl. Sudirman Kav. 22, Tangerang', 'Kuliner & Katering', 'Customer', 3),
(5, 'Fajar Nugroho', 'UMKM Keripik Barokah', '081933445566', 'fajar@keripikbarokah.id', 'Jl. Kaliurang KM 7, Sleman, Yogyakarta', 'Oleh-Oleh & Snack', 'Prospect', 2),
(6, 'Maya Putri', 'PT Herbal Alam Sejahtera', '082177889900', 'maya@herbalalam.co.id', 'Jl. Ahmad Yani No. 88, Surabaya', 'Herbal & Suplemen', 'Customer', 3),
(7, 'Dimas Saputra', 'Bakso Beku Mantap', '081366778899', 'dimas@baksobeku.id', 'Jl. Veteran No. 10, Bogor', 'Frozen Food', 'Prospect', 2),
(8, 'Nadia Permata', 'Matcha House Indonesia', '085799001122', 'nadia@matchahouse.id', 'Jl. Senopati No. 31, Jakarta Selatan', 'Minuman Kekinian', 'Prospect', 3);

INSERT INTO `produk` (`id`, `kode_produk`, `nama_produk`, `kategori`, `bahan`, `ukuran`, `harga_satuan`, `min_pemesanan`, `deskripsi`) VALUES
(1, 'PKM-001', 'Standing Pouch Kraft Window 500g', 'Standing Pouch', 'Kraft Paper + Aluminium Foil + Zipper', '14 x 22 cm', 1850.00, 1000, 'Kemasan standing pouch ramah lingkungan dengan jendela transparan dan zipper kedap udara.'),
(2, 'PKM-002', 'Standing Pouch Full Foil Matte', 'Standing Pouch', 'PET / ALU / LLDPE Matte', '16 x 24 cm', 2300.00, 1000, 'Standing pouch full foil finishing doff elegan untuk kopi bubuk, teh, atau snack premium.'),
(3, 'PKM-003', 'Paper Bag Kraft Cokelat Sablon', 'Paper Bag', 'Kraft Paper 150 gsm + Tali Kur', '25 x 10 x 30 cm', 3200.00, 500, 'Paper bag kokoh cocok untuk kemasan takeaway resto, roti, dan produk retail.'),
(4, 'PKM-004', 'Paper Cup Hot 8 oz Double Wall', 'Paper Cup', 'Food Grade Paper 280 gsm + PE', '8 oz (240 ml)', 1150.00, 2000, 'Gelas kertas tahan panas dua lapis dengan cetak logo full color untuk kedai kopi.'),
(5, 'PKM-005', 'Food Box Ivory Laminasi Dalam', 'Food Box', 'Ivory 310 gsm Food Grade', '18 x 11 x 6 cm', 1650.00, 1000, 'Kotak makan anti bocor dan tahan minyak dengan sistem lipat praktis tanpa lem.'),
(6, 'PKM-006', 'Kardus Packing E-Flute Custom', 'Kardus', 'Corrugated Cardboard E-Flute', '30 x 20 x 12 cm', 5400.00, 300, 'Kardus mailer box kuat untuk pengiriman e-commerce dan hampers produk.'),
(7, 'PKM-007', 'Vacuum Bag Nylon Emboss 1kg', 'Vacuum Bag', 'Nylon PA/PE 90 Micron', '20 x 30 cm', 1450.00, 1000, 'Plastik vakum tebal food grade tahan suhu beku untuk produk frozen food dan daging.'),
(8, 'PKM-008', 'Custom Rigid Box Magnet Premium', 'Custom Box', 'Hardboard 1200 gsm + Art Paper Laminasi', '22 x 16 x 8 cm', 18500.00, 200, 'Kotak kemasan eksklusif penutup magnet dengan cetak emboss/foil emas untuk produk premium.');

INSERT INTO `lead` (`id`, `pelanggan_id`, `produk_id`, `sales_id`, `judul_lead`, `jumlah_kebutuhan`, `sumber_lead`, `estimasi_nilai`, `prioritas`, `catatan_kebutuhan`, `status_pipeline`) VALUES
(1, 1, 2, 2, 'Pengadaan Standing Pouch Kopi Arabika 250g', 5000, 'WhatsApp', 11500000.00, 'Tinggi', 'Butuh cetak 4 warna full branding dengan valve satu arah.', 'Won'),
(2, 2, 1, 2, 'Kemasan Snack Keripik Talas Batch 2', 10000, 'Referensi', 18500000.00, 'Tinggi', 'Repeat order kemasan kraft window ukuran sedang.', 'Won'),
(3, 3, 4, 3, 'Paper Cup Custom Logo Cabang Baru', 10000, 'Instagram', 11500000.00, 'Tinggi', 'Target launching cabang Dago bulan depan.', 'Won'),
(4, 4, 5, 3, 'Food Box Catering Harian Korporat', 8000, 'Website', 13200000.00, 'Sedang', 'Wajib food grade anti minyak untuk menu nasi box.', 'Won'),
(5, 6, 8, 3, 'Custom Box Gift Set Herbal Eksklusif', 500, 'Pameran', 9250000.00, 'Tinggi', 'Membutuhkan insert foam di dalam kotak rigid.', 'Won'),
(6, 5, 1, 2, 'Trial Standing Pouch UMKM Keripik', 2000, 'WhatsApp', 3700000.00, 'Sedang', 'Masih membandingkan harga dan sampel ukuran 14x22.', 'Qualified'),
(7, 7, 7, 2, 'Vacuum Bag Bakso Frozen 500g & 1kg', 4000, 'Telepon', 5800000.00, 'Sedang', 'Perlu uji ketahanan seal pada suhu -18C.', 'Contacted'),
(8, 8, 4, 3, 'Paper Cup & Paper Bag Matcha House', 5000, 'Instagram', 9500000.00, 'Tinggi', 'Tertarik desain minimalis pastel dua warna.', 'New'),
(9, 2, 6, 2, 'Kardus Pengiriman Grosir Luar Kota', 600, 'WhatsApp', 3240000.00, 'Rendah', 'Ditunda karena stok kardus lama masih mencukupi.', 'Lost');

INSERT INTO `komunikasi` (`id`, `pelanggan_id`, `lead_id`, `sales_id`, `tanggal_komunikasi`, `jenis_komunikasi`, `catatan`, `hasil`, `jadwal_followup`, `status_followup`) VALUES
(1, 1, 1, 2, '2026-08-05 10:15:00', 'Pertemuan Langsung', 'Presentasi sampel bahan aluminium foil matte dan negosiasi harga 5.000 pcs.', 'Pelanggan sepakat lanjut penawaran resmi', '2026-08-08 09:30:00', 'Selesai'),
(2, 5, 6, 2, '2026-12-06 14:20:00', 'WhatsApp', 'Mengirimkan katalog standing pouch kraft beserta simulasi harga 2.000 pcs.', 'Menunggu persetujuan desain dari pemilik', '2026-12-10 10:00:00', 'Terjadwal'),
(3, 7, 7, 2, '2026-12-07 11:00:00', 'Pembuatan Sample', 'Membuat 5 pcs produk contoh (sample) Vacuum Bag Nylon 90 micron ukuran 500g dan 1kg untuk uji ketahanan beku.', 'Sample selesai diproduksi dan siap dikirim', '2026-12-08 09:00:00', 'Selesai'),
(4, 7, 7, 2, '2026-12-08 13:30:00', 'Pengiriman Sample', 'Mengirimkan paket produk contoh (sample) Vacuum Bag ke alamat calon pelanggan di Jl. Veteran No. 10, Bogor.', 'Paket sample diterima calon pelanggan', '2026-12-11 13:30:00', 'Terjadwal'),
(5, 8, 8, 3, '2026-12-08 09:45:00', 'Email', 'Mengirim company profile PackCRM dan daftar MOQ paper cup custom.', 'Email diterima, akan dijadwalkan meeting', '2026-12-12 11:00:00', 'Terjadwal'),
(6, 6, 5, 3, '2026-11-28 15:30:00', 'Pertemuan Langsung', 'Pengecekan mockup box magnet dan warna foil emas bersama tim marketing.', 'Mockup disetujui untuk penawaran', '2026-12-01 10:00:00', 'Selesai'),
(7, 4, 4, 3, '2026-12-04 16:10:00', 'WhatsApp', 'Konfirmasi ulang jadwal pengiriman food box tahap pertama.', 'Pelanggan meminta percepatan QC', '2026-12-09 14:00:00', 'Terjadwal');

INSERT INTO `penawaran` (`id`, `nomor_penawaran`, `pelanggan_id`, `lead_id`, `sales_id`, `tanggal_penawaran`, `total_harga`, `catatan`, `status`) VALUES
(1, 'QUO-202607-001', 1, 1, 2, '2026-07-15', 11500000.00, 'Harga sudah termasuk cetak 4 warna dan plat silinder.', 'Disetujui'),
(2, 'QUO-202608-002', 2, 2, 2, '2026-08-18', 18500000.00, 'Pembayaran DP 50% sebelum naik cetak.', 'Disetujui'),
(3, 'QUO-202609-003', 3, 3, 3, '2026-09-12', 14700000.00, 'Paket Paper Cup 8 oz + Paper Bag Takeaway.', 'Disetujui'),
(4, 'QUO-202610-004', 4, 4, 3, '2026-10-20', 13200000.00, 'Food box ivory food grade pengiriman 2 tahap.', 'Disetujui'),
(5, 'QUO-202611-005', 6, 5, 3, '2026-11-25', 9250000.00, 'Rigid box magnet + laminasi doff + hotprint gold.', 'Disetujui'),
(6, 'QUO-202612-006', 5, 6, 2, '2026-12-06', 3700000.00, 'Berlaku 14 hari kalender sejak tanggal penawaran.', 'Dikirim'),
(7, 'QUO-202612-007', 8, 8, 3, '2026-12-08', 9500000.00, 'Draft awal menunggu konfirmasi qty paper bag.', 'Draft'),
(8, 'QUO-202610-008', 2, 9, 2, '2026-10-05', 3240000.00, 'Penawaran kardus pengiriman luar kota.', 'Ditolak');

INSERT INTO `detail_penawaran` (`id`, `penawaran_id`, `produk_id`, `jumlah`, `harga_satuan`, `subtotal`) VALUES
(1, 1, 2, 5000, 2300.00, 11500000.00),
(2, 2, 1, 10000, 1850.00, 18500000.00),
(3, 3, 4, 10000, 1150.00, 11500000.00),
(4, 3, 3, 1000, 3200.00, 3200000.00),
(5, 4, 5, 8000, 1650.00, 13200000.00),
(6, 5, 8, 500, 18500.00, 9250000.00),
(7, 6, 1, 2000, 1850.00, 3700000.00),
(8, 7, 4, 5000, 1150.00, 5750000.00),
(9, 7, 3, 1171, 3200.00, 3747200.00),
(10, 8, 6, 600, 5400.00, 3240000.00);

-- Pastikan total_harga penawaran 7 konsisten dengan sum detail (5750000 + 3747200 = 9497200)
UPDATE `penawaran` SET `total_harga` = 9497200.00 WHERE `id` = 7;

INSERT INTO `pesanan` (`id`, `nomor_pesanan`, `penawaran_id`, `pelanggan_id`, `sales_id`, `tanggal_pemesanan`, `total_harga`, `deadline`, `catatan`, `status`) VALUES
(1, 'ORD-202607-001', 1, 1, 2, '2026-07-20', 11500000.00, '2026-08-05', 'Kirim ke gudang utama Bekasi.', 'Selesai'),
(2, 'ORD-202608-002', 2, 2, 2, '2026-08-22', 18500000.00, '2026-09-10', 'Packing per 500 pcs per dus.', 'Dikirim'),
(3, 'ORD-202609-003', 3, 3, 3, '2026-09-16', 14700000.00, '2026-10-02', 'Prioritas paper cup untuk grand opening.', 'Selesai'),
(4, 'ORD-202610-004', 4, 4, 3, '2026-10-25', 13200000.00, '2026-12-15', 'Sedang tahap akhir QC sebelum kirim.', 'Diproses'),
(5, 'ORD-202611-005', 5, 6, 3, '2026-11-30', 9250000.00, '2026-12-20', 'Hotprint emas wajib dicek ketat.', 'Diproses');

INSERT INTO `produksi` (`id`, `pesanan_id`, `tanggal_mulai`, `deadline`, `tanggal_selesai`, `status_produksi`, `catatan`) VALUES
(1, 1, '2026-07-22', '2026-08-05', '2026-08-03', 'Selesai', 'Produksi berjalan lancar, lulus uji seal.'),
(2, 2, '2026-08-24', '2026-09-10', '2026-09-08', 'Selesai', 'Seluruh 10.000 pcs telah selesai dan dikirim.'),
(3, 3, '2026-09-18', '2026-10-02', '2026-10-01', 'Selesai', 'Selesai tepat waktu sebelum pembukaan cabang.'),
(4, 4, '2026-11-02', '2026-12-15', NULL, 'Quality Control', 'Sedang pengecekan ketahanan laminasi food box.'),
(5, 5, '2026-12-02', '2026-12-20', NULL, 'Produksi', 'Proses pemotongan hardboard dan pemasangan magnet.');
