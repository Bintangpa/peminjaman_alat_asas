-- Backup SQL generated via PHP PDO
-- Database: `db_peminjaman_alat`
-- Generated: 2026-12-02 06:05:03

SET FOREIGN_KEY_CHECKS=0;

DROP TABLE IF EXISTS `alat`;
CREATE TABLE `alat` (
  `id_alat` int(11) NOT NULL AUTO_INCREMENT,
  `id_kategori` int(11) NOT NULL,
  `kode_alat` varchar(20) NOT NULL,
  `barcode` varchar(30) DEFAULT NULL,
  `kode_prefix` varchar(10) DEFAULT NULL,
  `tingkat_pelabelan` enum('per_unit','per_unit_kecil','massal','bendera') NOT NULL DEFAULT 'per_unit',
  `nama_alat` varchar(100) NOT NULL,
  `stok` int(11) NOT NULL DEFAULT 0,
  `kondisi` enum('baik','rusak ringan','rusak berat') NOT NULL DEFAULT 'baik',
  `keterangan` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_alat`),
  UNIQUE KEY `kode_alat` (`kode_alat`),
  UNIQUE KEY `uq_alat_barcode` (`barcode`),
  KEY `fk_alat_kategori` (`id_kategori`),
  KEY `idx_alat_nama` (`nama_alat`),
  CONSTRAINT `fk_alat_kategori` FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id_kategori`) ON UPDATE CASCADE,
  CONSTRAINT `chk_alat_stok` CHECK (`stok` >= 0)
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `alat` (`id_alat`, `id_kategori`, `kode_alat`, `barcode`, `kode_prefix`, `tingkat_pelabelan`, `nama_alat`, `stok`, `kondisi`, `keterangan`) VALUES ('1', '1', 'ALT-001', 'ALT-001', 'LPT', 'per_unit', 'Laptop Praktik', '10', 'baik', NULL);
INSERT INTO `alat` (`id_alat`, `id_kategori`, `kode_alat`, `barcode`, `kode_prefix`, `tingkat_pelabelan`, `nama_alat`, `stok`, `kondisi`, `keterangan`) VALUES ('2', '1', 'ALT-002', 'ALT-002', 'MSE', 'per_unit_kecil', 'Mouse USB', '13', 'baik', NULL);
INSERT INTO `alat` (`id_alat`, `id_kategori`, `kode_alat`, `barcode`, `kode_prefix`, `tingkat_pelabelan`, `nama_alat`, `stok`, `kondisi`, `keterangan`) VALUES ('3', '2', 'ALT-003', 'ALT-003', 'RTR', 'per_unit', 'Router MikroTik', '5', 'baik', NULL);
INSERT INTO `alat` (`id_alat`, `id_kategori`, `kode_alat`, `barcode`, `kode_prefix`, `tingkat_pelabelan`, `nama_alat`, `stok`, `kondisi`, `keterangan`) VALUES ('4', '2', 'ALT-004', 'ALT-004', 'SWT', 'per_unit', 'Switch 8 Port', '6', 'baik', NULL);
INSERT INTO `alat` (`id_alat`, `id_kategori`, `kode_alat`, `barcode`, `kode_prefix`, `tingkat_pelabelan`, `nama_alat`, `stok`, `kondisi`, `keterangan`) VALUES ('5', '2', 'ALT-005', 'ALT-005', 'TLS', 'per_unit_kecil', 'Crimping Tool', '8', 'baik', NULL);
INSERT INTO `alat` (`id_alat`, `id_kategori`, `kode_alat`, `barcode`, `kode_prefix`, `tingkat_pelabelan`, `nama_alat`, `stok`, `kondisi`, `keterangan`) VALUES ('6', '3', 'ALT-006', 'ALT-006', 'MTR', 'per_unit_kecil', 'Multimeter Digital', '7', 'baik', NULL);
INSERT INTO `alat` (`id_alat`, `id_kategori`, `kode_alat`, `barcode`, `kode_prefix`, `tingkat_pelabelan`, `nama_alat`, `stok`, `kondisi`, `keterangan`) VALUES ('7', '3', 'ALT-007', 'ALT-007', 'TLS', 'per_unit_kecil', 'Solder Set', '5', 'rusak ringan', NULL);
INSERT INTO `alat` (`id_alat`, `id_kategori`, `kode_alat`, `barcode`, `kode_prefix`, `tingkat_pelabelan`, `nama_alat`, `stok`, `kondisi`, `keterangan`) VALUES ('8', '4', 'ALT-008', 'ALT-008', 'PRJ', 'per_unit', 'Proyektor', '3', 'baik', NULL);
INSERT INTO `alat` (`id_alat`, `id_kategori`, `kode_alat`, `barcode`, `kode_prefix`, `tingkat_pelabelan`, `nama_alat`, `stok`, `kondisi`, `keterangan`) VALUES ('9', '1', 'ALT-009', 'ALT-009', 'KBD', 'per_unit_kecil', 'Keyboard USB', '12', 'baik', NULL);
INSERT INTO `alat` (`id_alat`, `id_kategori`, `kode_alat`, `barcode`, `kode_prefix`, `tingkat_pelabelan`, `nama_alat`, `stok`, `kondisi`, `keterangan`) VALUES ('15', '3', 'ALT-10', '121213234454545', 'KBL', 'bendera', 'KABEL USB C', '5', 'baik', 'KABEL USB');
INSERT INTO `alat` (`id_alat`, `id_kategori`, `kode_alat`, `barcode`, `kode_prefix`, `tingkat_pelabelan`, `nama_alat`, `stok`, `kondisi`, `keterangan`) VALUES ('22', '1', 'ALT-11', '2324325535', 'MSE', 'per_unit_kecil', 'MOUSE LOGI', '15', 'baik', NULL);

DROP TABLE IF EXISTS `alat_unit`;
CREATE TABLE `alat_unit` (
  `id_unit` int(11) NOT NULL AUTO_INCREMENT,
  `id_alat` int(11) NOT NULL,
  `kode_aset` varchar(25) NOT NULL,
  `nomor_seri` varchar(100) DEFAULT NULL,
  `kode_kelompok` varchar(30) DEFAULT NULL,
  `lokasi` varchar(100) DEFAULT NULL,
  `tahun_perolehan` year(4) DEFAULT NULL,
  `kondisi` enum('baik','rusak ringan','rusak berat') NOT NULL DEFAULT 'baik',
  `status_unit` enum('tersedia','dipinjam','perawatan','hilang','afkir') NOT NULL DEFAULT 'tersedia',
  `foto_awal` varchar(255) DEFAULT NULL,
  `label_terverifikasi` tinyint(1) NOT NULL DEFAULT 0,
  `verified_at` datetime DEFAULT NULL,
  `verified_by` int(11) DEFAULT NULL,
  `catatan` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_unit`),
  UNIQUE KEY `uq_unit_kode_aset` (`kode_aset`),
  UNIQUE KEY `uq_unit_nomor_seri` (`nomor_seri`),
  KEY `fk_unit_alat` (`id_alat`),
  KEY `fk_unit_verifier` (`verified_by`),
  KEY `idx_unit_kelompok` (`kode_kelompok`),
  KEY `idx_unit_status` (`status_unit`),
  CONSTRAINT `fk_unit_alat` FOREIGN KEY (`id_alat`) REFERENCES `alat` (`id_alat`) ON UPDATE CASCADE,
  CONSTRAINT `fk_unit_verifier` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=57 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `alat_unit` (`id_unit`, `id_alat`, `kode_aset`, `nomor_seri`, `kode_kelompok`, `lokasi`, `tahun_perolehan`, `kondisi`, `status_unit`, `foto_awal`, `label_terverifikasi`, `verified_at`, `verified_by`, `catatan`, `created_at`) VALUES ('8', '15', 'KBL-0001', NULL, NULL, NULL, '2026', 'baik', 'tersedia', NULL, '1', '2026-12-02 03:45:54', '2', NULL, '2026-12-02 00:07:39');
INSERT INTO `alat_unit` (`id_unit`, `id_alat`, `kode_aset`, `nomor_seri`, `kode_kelompok`, `lokasi`, `tahun_perolehan`, `kondisi`, `status_unit`, `foto_awal`, `label_terverifikasi`, `verified_at`, `verified_by`, `catatan`, `created_at`) VALUES ('9', '15', 'KBL-0002', NULL, NULL, NULL, '2026', 'baik', 'tersedia', NULL, '1', '2026-12-02 03:45:59', '2', NULL, '2026-12-02 00:07:39');
INSERT INTO `alat_unit` (`id_unit`, `id_alat`, `kode_aset`, `nomor_seri`, `kode_kelompok`, `lokasi`, `tahun_perolehan`, `kondisi`, `status_unit`, `foto_awal`, `label_terverifikasi`, `verified_at`, `verified_by`, `catatan`, `created_at`) VALUES ('10', '15', 'KBL-0003', NULL, NULL, NULL, '2026', 'baik', 'tersedia', NULL, '1', '2026-12-02 03:46:24', '2', NULL, '2026-12-02 00:07:39');
INSERT INTO `alat_unit` (`id_unit`, `id_alat`, `kode_aset`, `nomor_seri`, `kode_kelompok`, `lokasi`, `tahun_perolehan`, `kondisi`, `status_unit`, `foto_awal`, `label_terverifikasi`, `verified_at`, `verified_by`, `catatan`, `created_at`) VALUES ('11', '15', 'KBL-0004', NULL, NULL, NULL, '2026', 'baik', 'tersedia', NULL, '1', '2026-12-02 03:46:33', '2', NULL, '2026-12-02 00:07:39');
INSERT INTO `alat_unit` (`id_unit`, `id_alat`, `kode_aset`, `nomor_seri`, `kode_kelompok`, `lokasi`, `tahun_perolehan`, `kondisi`, `status_unit`, `foto_awal`, `label_terverifikasi`, `verified_at`, `verified_by`, `catatan`, `created_at`) VALUES ('12', '15', 'KBL-0005', NULL, NULL, NULL, '2026', 'baik', 'tersedia', NULL, '1', '2026-12-02 03:46:50', '2', NULL, '2026-12-02 00:07:39');
INSERT INTO `alat_unit` (`id_unit`, `id_alat`, `kode_aset`, `nomor_seri`, `kode_kelompok`, `lokasi`, `tahun_perolehan`, `kondisi`, `status_unit`, `foto_awal`, `label_terverifikasi`, `verified_at`, `verified_by`, `catatan`, `created_at`) VALUES ('13', '15', 'KBL-0006', NULL, NULL, NULL, '2026', 'baik', 'tersedia', NULL, '1', '2026-12-02 03:46:17', '2', NULL, '2026-12-02 00:07:39');
INSERT INTO `alat_unit` (`id_unit`, `id_alat`, `kode_aset`, `nomor_seri`, `kode_kelompok`, `lokasi`, `tahun_perolehan`, `kondisi`, `status_unit`, `foto_awal`, `label_terverifikasi`, `verified_at`, `verified_by`, `catatan`, `created_at`) VALUES ('14', '15', 'KBL-0007', NULL, NULL, NULL, '2026', 'baik', 'tersedia', NULL, '1', '2026-12-02 03:46:08', '2', NULL, '2026-12-02 00:07:39');
INSERT INTO `alat_unit` (`id_unit`, `id_alat`, `kode_aset`, `nomor_seri`, `kode_kelompok`, `lokasi`, `tahun_perolehan`, `kondisi`, `status_unit`, `foto_awal`, `label_terverifikasi`, `verified_at`, `verified_by`, `catatan`, `created_at`) VALUES ('15', '15', 'KBL-0008', NULL, NULL, NULL, '2026', 'baik', 'tersedia', NULL, '1', '2026-12-02 03:46:39', '2', NULL, '2026-12-02 00:07:39');
INSERT INTO `alat_unit` (`id_unit`, `id_alat`, `kode_aset`, `nomor_seri`, `kode_kelompok`, `lokasi`, `tahun_perolehan`, `kondisi`, `status_unit`, `foto_awal`, `label_terverifikasi`, `verified_at`, `verified_by`, `catatan`, `created_at`) VALUES ('16', '15', 'KBL-0009', NULL, NULL, NULL, '2026', 'baik', 'tersedia', NULL, '1', '2026-12-02 03:46:44', '2', NULL, '2026-12-02 00:07:39');
INSERT INTO `alat_unit` (`id_unit`, `id_alat`, `kode_aset`, `nomor_seri`, `kode_kelompok`, `lokasi`, `tahun_perolehan`, `kondisi`, `status_unit`, `foto_awal`, `label_terverifikasi`, `verified_at`, `verified_by`, `catatan`, `created_at`) VALUES ('48', '22', 'MSE-0001', NULL, NULL, NULL, '2026', 'baik', 'tersedia', NULL, '0', NULL, NULL, NULL, '2026-12-02 05:58:20');
INSERT INTO `alat_unit` (`id_unit`, `id_alat`, `kode_aset`, `nomor_seri`, `kode_kelompok`, `lokasi`, `tahun_perolehan`, `kondisi`, `status_unit`, `foto_awal`, `label_terverifikasi`, `verified_at`, `verified_by`, `catatan`, `created_at`) VALUES ('49', '22', 'MSE-0002', NULL, NULL, NULL, '2026', 'baik', 'tersedia', NULL, '0', NULL, NULL, NULL, '2026-12-02 05:58:20');
INSERT INTO `alat_unit` (`id_unit`, `id_alat`, `kode_aset`, `nomor_seri`, `kode_kelompok`, `lokasi`, `tahun_perolehan`, `kondisi`, `status_unit`, `foto_awal`, `label_terverifikasi`, `verified_at`, `verified_by`, `catatan`, `created_at`) VALUES ('50', '22', 'MSE-0003', NULL, NULL, NULL, '2026', 'baik', 'tersedia', NULL, '0', NULL, NULL, NULL, '2026-12-02 05:58:20');
INSERT INTO `alat_unit` (`id_unit`, `id_alat`, `kode_aset`, `nomor_seri`, `kode_kelompok`, `lokasi`, `tahun_perolehan`, `kondisi`, `status_unit`, `foto_awal`, `label_terverifikasi`, `verified_at`, `verified_by`, `catatan`, `created_at`) VALUES ('51', '22', 'MSE-0004', NULL, NULL, NULL, '2026', 'baik', 'tersedia', NULL, '0', NULL, NULL, NULL, '2026-12-02 05:58:20');
INSERT INTO `alat_unit` (`id_unit`, `id_alat`, `kode_aset`, `nomor_seri`, `kode_kelompok`, `lokasi`, `tahun_perolehan`, `kondisi`, `status_unit`, `foto_awal`, `label_terverifikasi`, `verified_at`, `verified_by`, `catatan`, `created_at`) VALUES ('52', '22', 'MSE-0005', NULL, NULL, NULL, '2026', 'baik', 'tersedia', NULL, '0', NULL, NULL, NULL, '2026-12-02 05:58:20');
INSERT INTO `alat_unit` (`id_unit`, `id_alat`, `kode_aset`, `nomor_seri`, `kode_kelompok`, `lokasi`, `tahun_perolehan`, `kondisi`, `status_unit`, `foto_awal`, `label_terverifikasi`, `verified_at`, `verified_by`, `catatan`, `created_at`) VALUES ('53', '15', 'KBL-0011', NULL, NULL, NULL, '2026', 'baik', 'tersedia', NULL, '0', NULL, NULL, NULL, '2026-12-02 06:01:04');
INSERT INTO `alat_unit` (`id_unit`, `id_alat`, `kode_aset`, `nomor_seri`, `kode_kelompok`, `lokasi`, `tahun_perolehan`, `kondisi`, `status_unit`, `foto_awal`, `label_terverifikasi`, `verified_at`, `verified_by`, `catatan`, `created_at`) VALUES ('54', '15', 'KBL-0012', NULL, NULL, NULL, '2026', 'baik', 'tersedia', NULL, '0', NULL, NULL, NULL, '2026-12-02 06:01:04');
INSERT INTO `alat_unit` (`id_unit`, `id_alat`, `kode_aset`, `nomor_seri`, `kode_kelompok`, `lokasi`, `tahun_perolehan`, `kondisi`, `status_unit`, `foto_awal`, `label_terverifikasi`, `verified_at`, `verified_by`, `catatan`, `created_at`) VALUES ('55', '15', 'KBL-0013', NULL, NULL, NULL, '2026', 'baik', 'tersedia', NULL, '0', NULL, NULL, NULL, '2026-12-02 06:01:04');
INSERT INTO `alat_unit` (`id_unit`, `id_alat`, `kode_aset`, `nomor_seri`, `kode_kelompok`, `lokasi`, `tahun_perolehan`, `kondisi`, `status_unit`, `foto_awal`, `label_terverifikasi`, `verified_at`, `verified_by`, `catatan`, `created_at`) VALUES ('56', '15', 'KBL-0014', NULL, NULL, NULL, '2026', 'baik', 'tersedia', NULL, '0', NULL, NULL, NULL, '2026-12-02 06:01:04');

DROP TABLE IF EXISTS `kategori`;
CREATE TABLE `kategori` (
  `id_kategori` int(11) NOT NULL AUTO_INCREMENT,
  `nama_kategori` varchar(50) NOT NULL,
  `deskripsi` varchar(255) DEFAULT NULL,
  `warna_label` varchar(20) NOT NULL DEFAULT '#2563eb',
  PRIMARY KEY (`id_kategori`),
  UNIQUE KEY `nama_kategori` (`nama_kategori`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `kategori` (`id_kategori`, `nama_kategori`, `deskripsi`, `warna_label`) VALUES ('1', 'Komputer', 'Peralatan komputer', '#2563eb');
INSERT INTO `kategori` (`id_kategori`, `nama_kategori`, `deskripsi`, `warna_label`) VALUES ('2', 'Jaringan', 'Peralatan jaringan komputer', '#16a34a');
INSERT INTO `kategori` (`id_kategori`, `nama_kategori`, `deskripsi`, `warna_label`) VALUES ('3', 'Elektronika', 'Peralatan elektronika', '#ea580c');
INSERT INTO `kategori` (`id_kategori`, `nama_kategori`, `deskripsi`, `warna_label`) VALUES ('4', 'Presentasi', 'Peralatan presentasi', '#7c3aed');

DROP TABLE IF EXISTS `kode_aset_counter`;
CREATE TABLE `kode_aset_counter` (
  `prefix` varchar(10) NOT NULL,
  `nama_jenis` varchar(60) NOT NULL,
  `ukuran_label` enum('50x25','30x15','20x50') NOT NULL DEFAULT '50x25',
  `penempatan_label` varchar(150) DEFAULT NULL,
  `last_number` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`prefix`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `kode_aset_counter` (`prefix`, `nama_jenis`, `ukuran_label`, `penempatan_label`, `last_number`) VALUES ('KBD', 'Keyboard', '30x15', 'Sisi bawah atau bagian samping yang tidak sering tergesek', '0');
INSERT INTO `kode_aset_counter` (`prefix`, `nama_jenis`, `ukuran_label`, `penempatan_label`, `last_number`) VALUES ('KBL', 'Kabel / Adaptor', '20x50', 'Label bendera dekat konektor ujung kabel', '14');
INSERT INTO `kode_aset_counter` (`prefix`, `nama_jenis`, `ukuran_label`, `penempatan_label`, `last_number`) VALUES ('LPT', 'Laptop', '50x25', 'Bagian bawah dan di dalam penutup', '0');
INSERT INTO `kode_aset_counter` (`prefix`, `nama_jenis`, `ukuran_label`, `penempatan_label`, `last_number`) VALUES ('MON', 'Monitor', '50x25', 'Bagian belakang atas, atau bezel bawah kiri', '0');
INSERT INTO `kode_aset_counter` (`prefix`, `nama_jenis`, `ukuran_label`, `penempatan_label`, `last_number`) VALUES ('MSE', 'Mouse', '30x15', 'Sisi bawah atau bagian samping yang tidak sering tergesek', '5');
INSERT INTO `kode_aset_counter` (`prefix`, `nama_jenis`, `ukuran_label`, `penempatan_label`, `last_number`) VALUES ('MTR', 'Multimeter', '30x15', 'Sisi belakang/samping bodi multimeter', '0');
INSERT INTO `kode_aset_counter` (`prefix`, `nama_jenis`, `ukuran_label`, `penempatan_label`, `last_number`) VALUES ('PC', 'Komputer (CPU/Desktop)', '50x25', 'Sisi depan atas, ditambah satu label cadangan di bagian belakang', '0');
INSERT INTO `kode_aset_counter` (`prefix`, `nama_jenis`, `ukuran_label`, `penempatan_label`, `last_number`) VALUES ('PRJ', 'Proyektor', '50x25', 'Bagian atas atau samping bodi proyektor', '0');
INSERT INTO `kode_aset_counter` (`prefix`, `nama_jenis`, `ukuran_label`, `penempatan_label`, `last_number`) VALUES ('RTR', 'Router', '50x25', 'Bagian atas dan depan', '0');
INSERT INTO `kode_aset_counter` (`prefix`, `nama_jenis`, `ukuran_label`, `penempatan_label`, `last_number`) VALUES ('SWT', 'Switch', '50x25', 'Bagian atas dan depan', '0');
INSERT INTO `kode_aset_counter` (`prefix`, `nama_jenis`, `ukuran_label`, `penempatan_label`, `last_number`) VALUES ('TLS', 'Peralatan (Crimping/Solder)', '30x15', 'Gagang atau sisi samping alat yang tidak mudah tergesek', '0');

DROP TABLE IF EXISTS `log_aktivitas`;
CREATE TABLE `log_aktivitas` (
  `id_log` int(11) NOT NULL AUTO_INCREMENT,
  `id_user` int(11) DEFAULT NULL,
  `aktivitas` varchar(100) NOT NULL,
  `keterangan` text DEFAULT NULL,
  `waktu` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_log`),
  KEY `fk_log_user` (`id_user`),
  KEY `idx_log_waktu` (`waktu`),
  CONSTRAINT `fk_log_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=286 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('1', '4', 'PENGAJUAN PEMINJAMAN', 'Pengajuan peminjaman ID 1, jumlah 2', '2026-11-30 10:06:48');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('2', '2', 'STATUS DISETUJUI', 'Status peminjaman ID 1 berubah dari menunggu menjadi disetujui', '2026-11-30 10:06:53');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('3', '2', 'STATUS DIKEMBALIKAN', 'Status peminjaman ID 1 berubah dari disetujui menjadi dikembalikan', '2026-11-30 10:07:15');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('4', '3', 'PENGAJUAN PEMINJAMAN', 'Pengajuan peminjaman ID 2, jumlah 5', '2026-11-30 10:07:36');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('5', '2', 'STATUS DITOLAK', 'Status peminjaman ID 2 berubah dari menunggu menjadi ditolak', '2026-11-30 10:07:56');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('6', '3', 'PENGAJUAN PEMINJAMAN', 'Pengajuan peminjaman ID 3, jumlah 1', '2026-11-30 10:08:20');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('7', '3', 'PENGAJUAN PEMINJAMAN', 'Pengajuan peminjaman ID 4, jumlah 1', '2026-11-30 10:08:25');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('8', '3', 'PENGAJUAN PEMINJAMAN', 'Pengajuan peminjaman ID 5, jumlah 1', '2026-11-30 10:08:30');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('9', '4', 'PENGAJUAN PEMINJAMAN', 'Pengajuan peminjaman ID 6, jumlah 1', '2026-11-30 10:50:51');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('30', '1', 'LOGIN ADMIN', 'User admin masuk ke dashboard admin', '2026-11-30 06:08:41');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('31', '2', 'STATUS DIKEMBALIKAN', 'Status peminjaman ID 6 berubah dari disetujui menjadi dikembalikan', '2026-11-30 13:12:05');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('58', '1', 'SINKRON STOK UNIT', 'Menyinkronkan stok 0 model alat berdasarkan jumlah unit berstatus tersedia', '2026-11-30 06:41:42');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('76', '1', 'LOGIN ADMIN', 'User admin masuk ke dashboard admin', '2026-12-02 00:03:20');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('77', '1', 'TAMBAH ALAT', 'Menambahkan alat ALT-10 - KABEL USB C (stok: 10)', '2026-12-02 00:06:56');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('78', '1', 'REGISTRASI UNIT LABEL', 'Mendaftarkan 10 unit KABEL USB C: KBL-0001, KBL-0002, KBL-0003, KBL-0004, KBL-0005, KBL-0006, KBL-0007, KBL-0008, KBL-0009, KBL-0010', '2026-12-02 00:07:39');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('79', '1', 'LOGOUT ADMIN', 'User admin keluar dari dashboard admin', '2026-12-02 00:12:05');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('101', '2', 'LOGIN PETUGAS', 'User petugas1 masuk ke dashboard petugas', '2026-12-02 00:35:47');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('123', '2', 'LOGOUT PETUGAS', 'User petugas1 keluar dari dashboard petugas', '2026-12-02 00:53:31');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('124', '1', 'LOGIN ADMIN', 'User admin masuk ke dashboard admin', '2026-12-02 00:53:35');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('125', '1', 'VERIFIKASI LABEL UNIT', 'Label QR unit KBL-0010 terverifikasi terbaca', '2026-12-02 01:01:22');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('126', '1', 'LOGOUT ADMIN', 'User admin keluar dari dashboard admin', '2026-12-02 02:36:27');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('127', '3', 'LOGIN PEMINJAM', 'User siswa1 masuk ke dashboard peminjam', '2026-12-02 02:36:39');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('128', '3', 'LOGOUT PEMINJAM', 'User siswa1 keluar dari dashboard peminjam', '2026-12-02 02:37:12');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('129', '4', 'LOGIN PEMINJAM', 'User siswa2 masuk ke dashboard peminjam', '2026-12-02 02:37:17');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('130', '4', 'PENGAJUAN PEMINJAMAN', 'Pengajuan peminjaman ID 9, jumlah 1', '2026-12-02 09:37:39');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('131', '4', 'LOGOUT PEMINJAM', 'User siswa2 keluar dari dashboard peminjam', '2026-12-02 02:37:47');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('132', '2', 'LOGIN PETUGAS', 'User petugas1 masuk ke dashboard petugas', '2026-12-02 02:37:54');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('133', '2', 'STATUS DISETUJUI', 'Status peminjaman ID 3 berubah dari menunggu menjadi disetujui', '2026-12-02 09:38:01');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('134', '2', 'STATUS DISETUJUI', 'Status peminjaman ID 9 berubah dari menunggu menjadi disetujui', '2026-12-02 09:38:05');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('135', '2', 'LOGOUT PETUGAS', 'User petugas1 keluar dari dashboard petugas', '2026-12-02 02:38:19');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('136', '4', 'LOGIN PEMINJAM', 'User siswa2 masuk ke dashboard peminjam', '2026-12-02 02:38:24');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('137', '4', 'LOGOUT PEMINJAM', 'User siswa2 keluar dari dashboard peminjam', '2026-12-02 02:38:41');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('138', '4', 'LOGIN PEMINJAM', 'User siswa2 masuk ke dashboard peminjam', '2026-12-02 02:38:45');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('139', '4', 'LOGOUT PEMINJAM', 'User siswa2 keluar dari dashboard peminjam', '2026-12-02 02:39:01');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('140', '3', 'LOGIN PEMINJAM', 'User siswa1 masuk ke dashboard peminjam', '2026-12-02 02:39:06');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('141', '3', 'LOGOUT PEMINJAM', 'User siswa1 keluar dari dashboard peminjam', '2026-12-02 02:39:19');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('142', '2', 'LOGIN PETUGAS', 'User petugas1 masuk ke dashboard petugas', '2026-12-02 03:28:56');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('143', '2', 'STATUS DIKEMBALIKAN', 'Status peminjaman ID 9 berubah dari disetujui menjadi dikembalikan', '2026-12-02 10:29:32');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('168', '2', 'LOGOUT PETUGAS', 'User petugas1 keluar dari dashboard petugas', '2026-12-02 03:37:55');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('169', '1', 'LOGIN ADMIN', 'User admin masuk ke dashboard admin', '2026-12-02 03:38:03');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('194', '1', 'VERIFIKASI LABEL UNIT', 'Label QR unit KBL-0005 terverifikasi terbaca', '2026-12-02 03:44:17');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('195', '1', 'VERIFIKASI LABEL UNIT', 'Label QR unit KBL-0001 terverifikasi terbaca', '2026-12-02 03:44:25');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('196', '1', 'VERIFIKASI LABEL UNIT', 'Label QR unit KBL-0009 terverifikasi terbaca', '2026-12-02 03:44:50');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('197', '1', 'LOGOUT ADMIN', 'User admin keluar dari dashboard admin', '2026-12-02 03:45:38');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('198', '2', 'LOGIN PETUGAS', 'User petugas1 masuk ke dashboard petugas', '2026-12-02 03:45:41');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('199', '2', 'VERIFIKASI LABEL UNIT', 'Label QR unit KBL-0001 terverifikasi terbaca', '2026-12-02 03:45:54');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('200', '2', 'VERIFIKASI LABEL UNIT', 'Label QR unit KBL-0002 terverifikasi terbaca', '2026-12-02 03:45:59');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('201', '2', 'VERIFIKASI LABEL UNIT', 'Label QR unit KBL-0007 terverifikasi terbaca', '2026-12-02 03:46:08');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('202', '2', 'VERIFIKASI LABEL UNIT', 'Label QR unit KBL-0006 terverifikasi terbaca', '2026-12-02 03:46:17');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('203', '2', 'VERIFIKASI LABEL UNIT', 'Label QR unit KBL-0003 terverifikasi terbaca', '2026-12-02 03:46:24');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('204', '2', 'VERIFIKASI LABEL UNIT', 'Label QR unit KBL-0004 terverifikasi terbaca', '2026-12-02 03:46:33');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('205', '2', 'VERIFIKASI LABEL UNIT', 'Label QR unit KBL-0008 terverifikasi terbaca', '2026-12-02 03:46:39');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('206', '2', 'VERIFIKASI LABEL UNIT', 'Label QR unit KBL-0009 terverifikasi terbaca', '2026-12-02 03:46:44');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('207', '2', 'VERIFIKASI LABEL UNIT', 'Label QR unit KBL-0005 terverifikasi terbaca', '2026-12-02 03:46:50');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('208', '2', 'LOGOUT PETUGAS', 'User petugas1 keluar dari dashboard petugas', '2026-12-02 03:47:36');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('209', '1', 'LOGIN ADMIN', 'User admin masuk ke dashboard admin', '2026-12-02 03:47:41');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('210', '2', 'STATUS DIKEMBALIKAN', 'Status peminjaman ID 3 berubah dari disetujui menjadi dikembalikan', '2026-12-02 10:50:03');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('211', '1', 'STATUS DISETUJUI', 'Status peminjaman ID 4 berubah dari menunggu menjadi disetujui', '2026-12-02 10:50:57');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('212', '1', 'STATUS DISETUJUI', 'Status peminjaman ID 5 berubah dari menunggu menjadi disetujui', '2026-12-02 10:51:01');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('239', '1', 'STATUS DIKEMBALIKAN', 'Status peminjaman ID 5 berubah dari disetujui menjadi dikembalikan', '2026-12-02 12:51:45');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('270', '1', 'LOGOUT ADMIN', 'User admin keluar dari dashboard admin', '2026-12-02 05:53:18');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('271', '3', 'LOGIN PEMINJAM', 'User siswa1 masuk ke dashboard peminjam', '2026-12-02 05:53:39');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('272', '3', 'PENGAJUAN PEMINJAMAN', 'Pengajuan peminjaman ID 19, jumlah 1', '2026-12-02 12:53:46');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('273', '3', 'PENGAJUAN PEMINJAMAN', 'Pengajuan peminjaman ID 20, jumlah 5', '2026-12-02 12:53:58');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('274', '3', 'LOGOUT PEMINJAM', 'User siswa1 keluar dari dashboard peminjam', '2026-12-02 05:55:21');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('275', '2', 'LOGIN PETUGAS', 'User petugas1 masuk ke dashboard petugas', '2026-12-02 05:55:25');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('276', '2', 'STATUS DISETUJUI', 'Status peminjaman ID 19 berubah dari menunggu menjadi disetujui', '2026-12-02 12:55:35');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('277', '2', 'STATUS DISETUJUI', 'Status peminjaman ID 20 berubah dari menunggu menjadi disetujui', '2026-12-02 12:55:42');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('278', '2', 'LOGOUT PETUGAS', 'User petugas1 keluar dari dashboard petugas', '2026-12-02 05:56:55');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('279', '1', 'LOGIN ADMIN', 'User admin masuk ke dashboard admin', '2026-12-02 05:57:00');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('280', '1', 'TAMBAH ALAT', 'Menambahkan alat ALT-11 - MOUSE LOGI (stok: 5)', '2026-12-02 05:57:36');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('281', '1', 'REGISTRASI UNIT LABEL', 'Mendaftarkan 5 unit MOUSE LOGI: MSE-0001, MSE-0002, MSE-0003, MSE-0004, MSE-0005', '2026-12-02 05:58:20');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('282', '1', 'UBAH ALAT', 'Memperbarui alat ALT-11 - MOUSE LOGI (stok: 15, kondisi: baik)', '2026-12-02 05:59:20');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('283', '1', 'HAPUS UNIT LABEL', 'Menghapus unit KBL-0010 (nomor urut counter tetap dipertahankan agar tidak dipakai ulang)', '2026-12-02 06:00:24');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('284', '1', 'REGISTRASI UNIT LABEL', 'Mendaftarkan 4 unit KABEL USB C: KBL-0011, KBL-0012, KBL-0013, KBL-0014', '2026-12-02 06:01:04');
INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `keterangan`, `waktu`) VALUES ('285', '1', 'LOGIN ADMIN', 'User admin masuk ke dashboard admin', '2026-12-02 06:04:18');

DROP TABLE IF EXISTS `opname`;
CREATE TABLE `opname` (
  `id_opname` int(11) NOT NULL AUTO_INCREMENT,
  `kode_opname` varchar(30) NOT NULL,
  `lokasi` varchar(100) DEFAULT NULL,
  `id_petugas` int(11) NOT NULL,
  `tgl_opname` date NOT NULL,
  `status` enum('berjalan','selesai') NOT NULL DEFAULT 'berjalan',
  `catatan` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_opname`),
  UNIQUE KEY `uq_opname_kode` (`kode_opname`),
  KEY `fk_opname_petugas` (`id_petugas`),
  CONSTRAINT `fk_opname_petugas` FOREIGN KEY (`id_petugas`) REFERENCES `users` (`id_user`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP TABLE IF EXISTS `opname_detail`;
CREATE TABLE `opname_detail` (
  `id_opname_detail` int(11) NOT NULL AUTO_INCREMENT,
  `id_opname` int(11) NOT NULL,
  `id_unit` int(11) NOT NULL,
  `status_scan` enum('terpindai','hilang','salah_tempat') NOT NULL DEFAULT 'hilang',
  `lokasi_ditemukan` varchar(100) DEFAULT NULL,
  `waktu_scan` datetime DEFAULT NULL,
  `catatan` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_opname_detail`),
  UNIQUE KEY `uq_opname_unit` (`id_opname`,`id_unit`),
  KEY `fk_opname_detail_unit` (`id_unit`),
  CONSTRAINT `fk_opname_detail_opname` FOREIGN KEY (`id_opname`) REFERENCES `opname` (`id_opname`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_opname_detail_unit` FOREIGN KEY (`id_unit`) REFERENCES `alat_unit` (`id_unit`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP TABLE IF EXISTS `peminjaman`;
CREATE TABLE `peminjaman` (
  `id_peminjaman` int(11) NOT NULL AUTO_INCREMENT,
  `id_user` int(11) NOT NULL,
  `id_alat` int(11) NOT NULL,
  `id_petugas` int(11) DEFAULT NULL,
  `jumlah` int(11) NOT NULL DEFAULT 1,
  `tgl_pengajuan` datetime NOT NULL DEFAULT current_timestamp(),
  `tgl_pinjam` date NOT NULL,
  `tgl_kembali_rencana` date NOT NULL,
  `status` enum('menunggu','disetujui','ditolak','dikembalikan') NOT NULL DEFAULT 'menunggu',
  `catatan` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_peminjaman`),
  KEY `fk_pinjam_user` (`id_user`),
  KEY `fk_pinjam_alat` (`id_alat`),
  KEY `fk_pinjam_petugas` (`id_petugas`),
  KEY `idx_peminjaman_status` (`status`),
  CONSTRAINT `fk_pinjam_alat` FOREIGN KEY (`id_alat`) REFERENCES `alat` (`id_alat`) ON UPDATE CASCADE,
  CONSTRAINT `fk_pinjam_petugas` FOREIGN KEY (`id_petugas`) REFERENCES `users` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_pinjam_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON UPDATE CASCADE,
  CONSTRAINT `chk_pinjam_jumlah` CHECK (`jumlah` > 0),
  CONSTRAINT `chk_pinjam_tanggal` CHECK (`tgl_kembali_rencana` >= `tgl_pinjam`)
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `peminjaman` (`id_peminjaman`, `id_user`, `id_alat`, `id_petugas`, `jumlah`, `tgl_pengajuan`, `tgl_pinjam`, `tgl_kembali_rencana`, `status`, `catatan`) VALUES ('1', '4', '3', '2', '2', '2026-11-30 10:06:48', '2026-11-30', '2026-12-02', 'dikembalikan', NULL);
INSERT INTO `peminjaman` (`id_peminjaman`, `id_user`, `id_alat`, `id_petugas`, `jumlah`, `tgl_pengajuan`, `tgl_pinjam`, `tgl_kembali_rencana`, `status`, `catatan`) VALUES ('2', '3', '8', '2', '5', '2026-11-30 10:07:36', '2026-11-30', '2026-12-02', 'ditolak', 'Stok alat tidak mencukupi');
INSERT INTO `peminjaman` (`id_peminjaman`, `id_user`, `id_alat`, `id_petugas`, `jumlah`, `tgl_pengajuan`, `tgl_pinjam`, `tgl_kembali_rencana`, `status`, `catatan`) VALUES ('3', '3', '1', '2', '1', '2026-11-30 10:08:20', '2026-11-30', '2026-12-03', 'dikembalikan', NULL);
INSERT INTO `peminjaman` (`id_peminjaman`, `id_user`, `id_alat`, `id_petugas`, `jumlah`, `tgl_pengajuan`, `tgl_pinjam`, `tgl_kembali_rencana`, `status`, `catatan`) VALUES ('4', '3', '2', '1', '1', '2026-11-30 10:08:25', '2026-11-30', '2026-12-03', 'disetujui', NULL);
INSERT INTO `peminjaman` (`id_peminjaman`, `id_user`, `id_alat`, `id_petugas`, `jumlah`, `tgl_pengajuan`, `tgl_pinjam`, `tgl_kembali_rencana`, `status`, `catatan`) VALUES ('5', '3', '4', '1', '1', '2026-11-30 10:08:30', '2026-11-30', '2026-12-03', 'dikembalikan', NULL);
INSERT INTO `peminjaman` (`id_peminjaman`, `id_user`, `id_alat`, `id_petugas`, `jumlah`, `tgl_pengajuan`, `tgl_pinjam`, `tgl_kembali_rencana`, `status`, `catatan`) VALUES ('6', '4', '6', '2', '1', '2026-11-30 10:50:51', '2026-11-20', '2026-11-25', 'dikembalikan', NULL);
INSERT INTO `peminjaman` (`id_peminjaman`, `id_user`, `id_alat`, `id_petugas`, `jumlah`, `tgl_pengajuan`, `tgl_pinjam`, `tgl_kembali_rencana`, `status`, `catatan`) VALUES ('9', '4', '2', '2', '1', '2026-12-02 09:37:39', '2026-12-02', '2026-12-14', 'dikembalikan', NULL);
INSERT INTO `peminjaman` (`id_peminjaman`, `id_user`, `id_alat`, `id_petugas`, `jumlah`, `tgl_pengajuan`, `tgl_pinjam`, `tgl_kembali_rencana`, `status`, `catatan`) VALUES ('19', '3', '2', '2', '1', '2026-12-02 12:53:46', '2026-12-02', '2026-12-04', 'disetujui', NULL);
INSERT INTO `peminjaman` (`id_peminjaman`, `id_user`, `id_alat`, `id_petugas`, `jumlah`, `tgl_pengajuan`, `tgl_pinjam`, `tgl_kembali_rencana`, `status`, `catatan`) VALUES ('20', '3', '15', '2', '5', '2026-12-02 12:53:58', '2026-12-02', '2026-12-04', 'disetujui', NULL);

DROP TABLE IF EXISTS `peminjaman_unit`;
CREATE TABLE `peminjaman_unit` (
  `id_peminjaman_unit` int(11) NOT NULL AUTO_INCREMENT,
  `id_peminjaman` int(11) NOT NULL,
  `id_unit` int(11) NOT NULL,
  `kondisi_kembali` enum('baik','rusak ringan','rusak berat') DEFAULT NULL,
  `catatan` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_peminjaman_unit`),
  UNIQUE KEY `uq_pinjam_unit` (`id_peminjaman`,`id_unit`),
  KEY `fk_pu_unit` (`id_unit`),
  CONSTRAINT `fk_pu_peminjaman` FOREIGN KEY (`id_peminjaman`) REFERENCES `peminjaman` (`id_peminjaman`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_pu_unit` FOREIGN KEY (`id_unit`) REFERENCES `alat_unit` (`id_unit`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP TABLE IF EXISTS `pengembalian`;
CREATE TABLE `pengembalian` (
  `id_pengembalian` int(11) NOT NULL AUTO_INCREMENT,
  `id_peminjaman` int(11) NOT NULL,
  `id_petugas` int(11) NOT NULL,
  `tgl_kembali` date NOT NULL,
  `kondisi_kembali` enum('baik','rusak ringan','rusak berat') NOT NULL DEFAULT 'baik',
  `hari_terlambat` int(11) NOT NULL DEFAULT 0,
  `denda` decimal(10,2) NOT NULL DEFAULT 0.00,
  `catatan` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_pengembalian`),
  UNIQUE KEY `id_peminjaman` (`id_peminjaman`),
  KEY `fk_kembali_petugas` (`id_petugas`),
  CONSTRAINT `fk_kembali_petugas` FOREIGN KEY (`id_petugas`) REFERENCES `users` (`id_user`) ON UPDATE CASCADE,
  CONSTRAINT `fk_kembali_pinjam` FOREIGN KEY (`id_peminjaman`) REFERENCES `peminjaman` (`id_peminjaman`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `pengembalian` (`id_pengembalian`, `id_peminjaman`, `id_petugas`, `tgl_kembali`, `kondisi_kembali`, `hari_terlambat`, `denda`, `catatan`) VALUES ('1', '1', '2', '2026-12-06', 'baik', '4', '16000.00', NULL);
INSERT INTO `pengembalian` (`id_pengembalian`, `id_peminjaman`, `id_petugas`, `tgl_kembali`, `kondisi_kembali`, `hari_terlambat`, `denda`, `catatan`) VALUES ('2', '6', '1', '2026-11-30', 'baik', '5', '10000.00', NULL);
INSERT INTO `pengembalian` (`id_pengembalian`, `id_peminjaman`, `id_petugas`, `tgl_kembali`, `kondisi_kembali`, `hari_terlambat`, `denda`, `catatan`) VALUES ('3', '9', '2', '2026-12-02', 'baik', '0', '0.00', NULL);
INSERT INTO `pengembalian` (`id_pengembalian`, `id_peminjaman`, `id_petugas`, `tgl_kembali`, `kondisi_kembali`, `hari_terlambat`, `denda`, `catatan`) VALUES ('6', '3', '1', '2026-12-02', 'baik', '0', '0.00', NULL);
INSERT INTO `pengembalian` (`id_pengembalian`, `id_peminjaman`, `id_petugas`, `tgl_kembali`, `kondisi_kembali`, `hari_terlambat`, `denda`, `catatan`) VALUES ('8', '5', '1', '2026-12-02', 'baik', '0', '0.00', NULL);

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id_user` int(11) NOT NULL AUTO_INCREMENT,
  `nama_lengkap` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','petugas','peminjam') NOT NULL DEFAULT 'peminjam',
  `no_telp` varchar(15) DEFAULT NULL,
  `status` enum('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_user`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `users` (`id_user`, `nama_lengkap`, `username`, `password`, `role`, `no_telp`, `status`, `created_at`) VALUES ('1', 'Administrator', 'admin', '240be518fabd2724ddb6f04eeb1da5967448d7e831c08c8fa822809f74c720a9', 'admin', '081200000001', 'aktif', '2026-11-30 09:36:39');
INSERT INTO `users` (`id_user`, `nama_lengkap`, `username`, `password`, `role`, `no_telp`, `status`, `created_at`) VALUES ('2', 'Budi Petugas', 'petugas1', '2dad904f71aa0dcf6ea1addaa084a5865ffe448e4d3f900668e1cc7e7b6153d7', 'petugas', '081200000002', 'aktif', '2026-11-30 09:36:39');
INSERT INTO `users` (`id_user`, `nama_lengkap`, `username`, `password`, `role`, `no_telp`, `status`, `created_at`) VALUES ('3', 'Siti Aminah', 'siswa1', 'ca82d8a67832679fdc39c9156f087e31236b833ee7371eb3d6e081aeb90016c9', 'peminjam', '081200000003', 'aktif', '2026-11-30 09:36:39');
INSERT INTO `users` (`id_user`, `nama_lengkap`, `username`, `password`, `role`, `no_telp`, `status`, `created_at`) VALUES ('4', 'Andi Pratama', 'siswa2', 'ca82d8a67832679fdc39c9156f087e31236b833ee7371eb3d6e081aeb90016c9', 'peminjam', '081200000004', 'aktif', '2026-11-30 09:36:39');

DROP VIEW IF EXISTS `v_inventaris_alat`;
CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_inventaris_alat` AS select `a`.`id_alat` AS `id_alat`,`a`.`kode_alat` AS `kode_alat`,`a`.`barcode` AS `barcode`,`a`.`nama_alat` AS `nama_alat`,`k`.`nama_kategori` AS `nama_kategori`,`a`.`kondisi` AS `kondisi`,`a`.`stok` AS `stok_tersedia`,coalesce(`p`.`sedang_dipinjam`,0) AS `sedang_dipinjam`,`a`.`stok` + coalesce(`p`.`sedang_dipinjam`,0) AS `total_aset` from ((`alat` `a` join `kategori` `k` on(`a`.`id_kategori` = `k`.`id_kategori`)) left join (select `peminjaman`.`id_alat` AS `id_alat`,sum(`peminjaman`.`jumlah`) AS `sedang_dipinjam` from `peminjaman` where `peminjaman`.`status` = 'disetujui' group by `peminjaman`.`id_alat`) `p` on(`a`.`id_alat` = `p`.`id_alat`));

DROP VIEW IF EXISTS `v_laporan_peminjaman`;
CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_laporan_peminjaman` AS select `p`.`id_peminjaman` AS `id_peminjaman`,`u`.`nama_lengkap` AS `nama_peminjam`,`a`.`nama_alat` AS `nama_alat`,`k`.`nama_kategori` AS `nama_kategori`,`p`.`jumlah` AS `jumlah`,`p`.`tgl_pinjam` AS `tgl_pinjam`,`p`.`tgl_kembali_rencana` AS `tgl_kembali_rencana`,`pg`.`tgl_kembali` AS `tgl_kembali`,coalesce(`pg`.`denda`,0) AS `denda`,`p`.`status` AS `status` from ((((`peminjaman` `p` join `users` `u` on(`p`.`id_user` = `u`.`id_user`)) join `alat` `a` on(`p`.`id_alat` = `a`.`id_alat`)) join `kategori` `k` on(`a`.`id_kategori` = `k`.`id_kategori`)) left join `pengembalian` `pg` on(`p`.`id_peminjaman` = `pg`.`id_peminjaman`));

SET FOREIGN_KEY_CHECKS=1;
