-- Ekstensi fitur pelabelan unit fisik & opname pada db_peminjaman_alat
-- Tidak mengubah atau menghapus tabel, view, trigger, function, maupun stored procedure existing.

USE db_peminjaman_alat;

-- 1. Strip warna kategori pada label
ALTER TABLE kategori
  ADD COLUMN warna_label VARCHAR(20) NOT NULL DEFAULT '#2563eb' AFTER deskripsi;

UPDATE kategori SET warna_label = '#2563eb' WHERE nama_kategori = 'Komputer';
UPDATE kategori SET warna_label = '#16a34a' WHERE nama_kategori = 'Jaringan';
UPDATE kategori SET warna_label = '#ea580c' WHERE nama_kategori = 'Elektronika';
UPDATE kategori SET warna_label = '#7c3aed' WHERE nama_kategori = 'Presentasi';

-- 2. Prefix kode aset & tingkat pelabelan pada master alat (model/jenis)
--    Kolom `barcode` pada tabel `alat` berfungsi sebagai barcode pabrik/model (EAN/UPC).
ALTER TABLE alat
  ADD COLUMN kode_prefix VARCHAR(10) DEFAULT NULL AFTER barcode,
  ADD COLUMN tingkat_pelabelan ENUM('per_unit','per_unit_kecil','massal','bendera') NOT NULL DEFAULT 'per_unit' AFTER kode_prefix;

UPDATE alat SET kode_prefix = 'LPT', tingkat_pelabelan = 'per_unit' WHERE kode_alat = 'ALT-001';
UPDATE alat SET kode_prefix = 'MSE', tingkat_pelabelan = 'per_unit_kecil' WHERE kode_alat = 'ALT-002';
UPDATE alat SET kode_prefix = 'RTR', tingkat_pelabelan = 'per_unit' WHERE kode_alat = 'ALT-003';
UPDATE alat SET kode_prefix = 'SWT', tingkat_pelabelan = 'per_unit' WHERE kode_alat = 'ALT-004';
UPDATE alat SET kode_prefix = 'TLS', tingkat_pelabelan = 'per_unit_kecil' WHERE kode_alat = 'ALT-005';
UPDATE alat SET kode_prefix = 'MTR', tingkat_pelabelan = 'per_unit_kecil' WHERE kode_alat = 'ALT-006';
UPDATE alat SET kode_prefix = 'TLS', tingkat_pelabelan = 'per_unit_kecil' WHERE kode_alat = 'ALT-007';
UPDATE alat SET kode_prefix = 'PRJ', tingkat_pelabelan = 'per_unit' WHERE kode_alat = 'ALT-008';
UPDATE alat SET kode_prefix = 'KBD', tingkat_pelabelan = 'per_unit_kecil' WHERE kode_alat = 'ALT-009';

-- 3. Counter permanen per prefix (nomor urut tidak boleh dipakai ulang meski unit dihapus)
CREATE TABLE IF NOT EXISTS kode_aset_counter (
  prefix VARCHAR(10) NOT NULL,
  nama_jenis VARCHAR(60) NOT NULL,
  ukuran_label ENUM('50x25','30x15','20x50') NOT NULL DEFAULT '50x25',
  penempatan_label VARCHAR(150) DEFAULT NULL,
  last_number INT(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (prefix)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO kode_aset_counter (prefix, nama_jenis, ukuran_label, penempatan_label, last_number) VALUES
('PC',  'Komputer (CPU/Desktop)', '50x25', 'Sisi depan atas, ditambah satu label cadangan di bagian belakang', 0),
('MON', 'Monitor',                '50x25', 'Bagian belakang atas, atau bezel bawah kiri', 0),
('KBD', 'Keyboard',               '30x15', 'Sisi bawah atau bagian samping yang tidak sering tergesek', 0),
('MSE', 'Mouse',                  '30x15', 'Sisi bawah atau bagian samping yang tidak sering tergesek', 0),
('LPT', 'Laptop',                 '50x25', 'Bagian bawah dan di dalam penutup', 0),
('RTR', 'Router',                 '50x25', 'Bagian atas dan depan', 0),
('SWT', 'Switch',                 '50x25', 'Bagian atas dan depan', 0),
('PRJ', 'Proyektor',              '50x25', 'Bagian atas atau samping bodi proyektor', 0),
('MTR', 'Multimeter',             '30x15', 'Sisi belakang/samping bodi multimeter', 0),
('TLS', 'Peralatan (Crimping/Solder)', '30x15', 'Gagang atau sisi samping alat yang tidak mudah tergesek', 0),
('KBL', 'Kabel / Adaptor',        '20x50', 'Label bendera dekat konektor ujung kabel', 0);

-- 4. Tabel unit fisik (identitas unik per unit)
CREATE TABLE IF NOT EXISTS alat_unit (
  id_unit INT(11) NOT NULL AUTO_INCREMENT,
  id_alat INT(11) NOT NULL,
  kode_aset VARCHAR(25) NOT NULL,
  nomor_seri VARCHAR(100) DEFAULT NULL,
  kode_kelompok VARCHAR(30) DEFAULT NULL,
  lokasi VARCHAR(100) DEFAULT NULL,
  tahun_perolehan YEAR DEFAULT NULL,
  kondisi ENUM('baik','rusak ringan','rusak berat') NOT NULL DEFAULT 'baik',
  status_unit ENUM('tersedia','dipinjam','perawatan','hilang','afkir') NOT NULL DEFAULT 'tersedia',
  foto_awal VARCHAR(255) DEFAULT NULL,
  label_terverifikasi TINYINT(1) NOT NULL DEFAULT 0,
  verified_at DATETIME DEFAULT NULL,
  verified_by INT(11) DEFAULT NULL,
  catatan VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_unit),
  UNIQUE KEY uq_unit_kode_aset (kode_aset),
  UNIQUE KEY uq_unit_nomor_seri (nomor_seri),
  KEY fk_unit_alat (id_alat),
  KEY fk_unit_verifier (verified_by),
  KEY idx_unit_kelompok (kode_kelompok),
  KEY idx_unit_status (status_unit),
  CONSTRAINT fk_unit_alat FOREIGN KEY (id_alat) REFERENCES alat (id_alat) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_unit_verifier FOREIGN KEY (verified_by) REFERENCES users (id_user) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 5. Tabel opname berkala
CREATE TABLE IF NOT EXISTS opname (
  id_opname INT(11) NOT NULL AUTO_INCREMENT,
  kode_opname VARCHAR(30) NOT NULL,
  lokasi VARCHAR(100) DEFAULT NULL,
  id_petugas INT(11) NOT NULL,
  tgl_opname DATE NOT NULL,
  status ENUM('berjalan','selesai') NOT NULL DEFAULT 'berjalan',
  catatan VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_opname),
  UNIQUE KEY uq_opname_kode (kode_opname),
  KEY fk_opname_petugas (id_petugas),
  CONSTRAINT fk_opname_petugas FOREIGN KEY (id_petugas) REFERENCES users (id_user) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS opname_detail (
  id_opname_detail INT(11) NOT NULL AUTO_INCREMENT,
  id_opname INT(11) NOT NULL,
  id_unit INT(11) NOT NULL,
  status_scan ENUM('terpindai','hilang','salah_tempat') NOT NULL DEFAULT 'hilang',
  lokasi_ditemukan VARCHAR(100) DEFAULT NULL,
  waktu_scan DATETIME DEFAULT NULL,
  catatan VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (id_opname_detail),
  UNIQUE KEY uq_opname_unit (id_opname, id_unit),
  KEY fk_opname_detail_unit (id_unit),
  CONSTRAINT fk_opname_detail_opname FOREIGN KEY (id_opname) REFERENCES opname (id_opname) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_opname_detail_unit FOREIGN KEY (id_unit) REFERENCES alat_unit (id_unit) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 6. Pencatatan unit spesifik pada peminjaman (opsional per transaksi untuk barang berlabel unit)
CREATE TABLE IF NOT EXISTS peminjaman_unit (
  id_peminjaman_unit INT(11) NOT NULL AUTO_INCREMENT,
  id_peminjaman INT(11) NOT NULL,
  id_unit INT(11) NOT NULL,
  kondisi_kembali ENUM('baik','rusak ringan','rusak berat') DEFAULT NULL,
  catatan VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_peminjaman_unit),
  UNIQUE KEY uq_pinjam_unit (id_peminjaman, id_unit),
  KEY fk_pu_unit (id_unit),
  CONSTRAINT fk_pu_peminjaman FOREIGN KEY (id_peminjaman) REFERENCES peminjaman (id_peminjaman) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_pu_unit FOREIGN KEY (id_unit) REFERENCES alat_unit (id_unit) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
