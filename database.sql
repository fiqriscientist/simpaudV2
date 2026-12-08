-- ============================================================
-- SIMPAUD CERIA - SISTEM INFORMASI PAUD TERPADU (PIESA-STYLE)
-- Database MySQL / MariaDB (XAMPP & cPanel Ready)
-- ============================================================

CREATE DATABASE IF NOT EXISTS `simpaud_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `simpaud_db`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `tabungan_siswa`;
DROP TABLE IF EXISTS `rapor_paud`;
DROP TABLE IF EXISTS `nilai_ekskul`;
DROP TABLE IF EXISTS `ekskul`;
DROP TABLE IF EXISTS `lms_karya`;
DROP TABLE IF EXISTS `lms_tugas`;
DROP TABLE IF EXISTS `dokumen_pdf`;
DROP TABLE IF EXISTS `kaldik`;
DROP TABLE IF EXISTS `izin_gtk`;
DROP TABLE IF EXISTS `presensi_gtk`;
DROP TABLE IF EXISTS `qr_tokens`;
DROP TABLE IF EXISTS `presensi_siswa`;
DROP TABLE IF EXISTS `riwayat_mutasi`;
DROP TABLE IF EXISTS `siswa`;
DROP TABLE IF EXISTS `kelas`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `tahun_ajaran`;
DROP TABLE IF EXISTS `pengaturan`;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. PENGATURAN & PROFIL SEKOLAH
CREATE TABLE `pengaturan` (
  `id` INT PRIMARY KEY DEFAULT 1,
  `nama_sekolah` VARCHAR(150) NOT NULL DEFAULT 'KB & TK PAUD CERIA NUSANTARA',
  `npsn` VARCHAR(30) DEFAULT '69981234',
  `alamat` TEXT,
  `email` VARCHAR(120) DEFAULT 'admin@paudceria.sch.id',
  `no_wa` VARCHAR(30) DEFAULT '081234567890',
  `nama_operator` VARCHAR(120) DEFAULT 'Operator PAUD',
  `nama_kepsek` VARCHAR(120) DEFAULT 'Bunda Hj. Siti Rahmawati, S.Pd.AUD',
  `nip_kepsek` VARCHAR(50) DEFAULT '-',
  `logo` VARCHAR(255) DEFAULT 'assets/img/logo_default.svg',
  `login_bg` VARCHAR(255) DEFAULT 'assets/img/paud_hero.svg',
  `warna_primer` VARCHAR(20) DEFAULT '#E63946',
  `warna_sekunder` VARCHAR(20) DEFAULT '#8D0801',
  `latitude` DECIMAL(11,8) DEFAULT -7.95353870,
  `longitude` DECIMAL(11,8) DEFAULT 112.63902820,
  `radius_meter` INT DEFAULT 100,
  `alias_siswa` VARCHAR(50) DEFAULT 'Ananda / Siswa',
  `alias_gtk` VARCHAR(50) DEFAULT 'GTK / Bunda Guru',
  `alias_tahun` VARCHAR(50) DEFAULT 'Tahun Pelajaran',
  `alias_spmb` VARCHAR(50) DEFAULT 'PPDB / SPMB',
  `prefix_rp` TINYINT(1) DEFAULT 1,
  `ortu_hubungi_gtk` TINYINT(1) DEFAULT 1,
  `ortu_update_foto` TINYINT(1) DEFAULT 1,
  `ortu_lihat_tabungan` TINYINT(1) DEFAULT 1,
  `ortu_lihat_rapor` TINYINT(1) DEFAULT 1,
  `kode_signage` VARCHAR(32) DEFAULT 'PAUD2026TV',
  `youtube_video_id` VARCHAR(32) DEFAULT 'jfKfPfyJRdk',
  `signage_zoom` INT DEFAULT 100,
  `signage_running_text` TEXT,
  `signage_last_open` DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `pengaturan` (`id`, `nama_sekolah`, `npsn`, `alamat`, `email`, `no_wa`, `nama_operator`, `nama_kepsek`, `warna_primer`, `warna_sekunder`, `latitude`, `longitude`, `radius_meter`, `kode_signage`, `youtube_video_id`, `signage_zoom`, `signage_running_text`) VALUES
(1, 'KB & TK PAUD CERIA NUSANTARA', '69981234', 'Jl. Pendidikan Ceria No. 12, Kec. Blimbing, Kota Malang - Jawa Timur', 'info@paudceria.sch.id', '081233310178', 'Admin Operator Sekolah', 'Bunda Hj. Siti Rahmawati, S.Pd.AUD', '#E11D48', '#881337', -7.95353870, 112.63902820, 100, 'PAUD2026TV', 'jfKfPfyJRdk', 100, 'Selamat Datang di KB & TK PAUD Ceria Nusantara! Mari Bermain, Belajar, dan Tumbuh Bahagia Bersama. Jangan lupa scan QR Presensi bagi Bunda Guru & GTK.');

-- 2. TAHUN AJARAN (2025/2026 s/d 2049/2050)
CREATE TABLE `tahun_ajaran` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nama` VARCHAR(20) NOT NULL UNIQUE,
  `tahun_mulai` INT NOT NULL,
  `tahun_selesai` INT NOT NULL,
  `semester` ENUM('Ganjil','Genap') DEFAULT 'Ganjil',
  `is_aktif` TINYINT(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `tahun_ajaran` (`id`, `nama`, `tahun_mulai`, `tahun_selesai`, `semester`, `is_aktif`) VALUES
(1, '2025/2026', 2025, 2026, 'Ganjil', 0),
(2, '2026/2027', 2026, 2027, 'Ganjil', 1),
(3, '2027/2028', 2027, 2028, 'Ganjil', 0),
(4, '2028/2029', 2028, 2029, 'Ganjil', 0),
(5, '2029/2030', 2029, 2030, 'Ganjil', 0),
(6, '2030/2031', 2030, 2031, 'Ganjil', 0),
(7, '2031/2032', 2031, 2032, 'Ganjil', 0),
(8, '2032/2033', 2032, 2033, 'Ganjil', 0),
(9, '2033/2034', 2033, 2034, 'Ganjil', 0),
(10, '2034/2035', 2034, 2035, 'Ganjil', 0),
(11, '2035/2036', 2035, 2036, 'Ganjil', 0),
(12, '2036/2037', 2036, 2037, 'Ganjil', 0),
(13, '2037/2038', 2037, 2038, 'Ganjil', 0),
(14, '2038/2039', 2038, 2039, 'Ganjil', 0),
(15, '2039/2040', 2039, 2040, 'Ganjil', 0),
(16, '2040/2041', 2040, 2041, 'Ganjil', 0),
(17, '2041/2042', 2041, 2042, 'Ganjil', 0),
(18, '2042/2043', 2042, 2043, 'Ganjil', 0),
(19, '2043/2044', 2043, 2044, 'Ganjil', 0),
(20, '2044/2045', 2044, 2045, 'Ganjil', 0),
(21, '2045/2046', 2045, 2046, 'Ganjil', 0),
(22, '2046/2047', 2046, 2047, 'Ganjil', 0),
(23, '2047/2048', 2047, 2048, 'Ganjil', 0),
(24, '2048/2049', 2048, 2049, 'Ganjil', 0),
(25, '2049/2050', 2049, 2050, 'Ganjil', 0);

-- 3. USERS (ADMIN, KEPSEK, BENDAHARA, WALIKELAS, GURU, ORTU)
CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(60) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `nama_lengkap` VARCHAR(120) NOT NULL,
  `role` ENUM('admin','kepsek','bendahara','walikelas','guru','ortu') NOT NULL,
  `jabatan` VARCHAR(100) DEFAULT NULL,
  `no_hp` VARCHAR(30) DEFAULT NULL,
  `email` VARCHAR(100) DEFAULT NULL,
  `tipe_kerja` ENUM('fulltime','parttime') DEFAULT 'fulltime',
  `hari_kerja` VARCHAR(30) DEFAULT '1,2,3,4,5',
  `jam_masuk_standar` TIME DEFAULT '07:30:00',
  `jam_pulang_standar` TIME DEFAULT '13:30:00',
  `gaji_pokok` DECIMAL(12,2) DEFAULT 0,
  `tarif_harian` DECIMAL(12,2) DEFAULT 0,
  `tarif_per_jam` DECIMAL(12,2) DEFAULT 0,
  `tunjangan` DECIMAL(12,2) DEFAULT 0,
  `potongan_terlambat` DECIMAL(12,2) DEFAULT 10000,
  `potongan_alpha` DECIMAL(12,2) DEFAULT 50000,
  `is_aktif` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `users` (`id`, `username`, `password`, `nama_lengkap`, `role`, `jabatan`, `no_hp`, `email`, `tipe_kerja`, `hari_kerja`, `jam_masuk_standar`, `jam_pulang_standar`, `gaji_pokok`, `tarif_harian`, `tarif_per_jam`, `tunjangan`, `potongan_terlambat`, `potongan_alpha`) VALUES
(1, 'admin', '8d969eef6ecad3c29a3a629280e686cf0c3f5d5a86aff3ca12020c923adc6c92', 'Operator Utama PAUD', 'admin', 'Operator & Admin Utama', '081234567890', 'admin@paudceria.sch.id', 'fulltime', '1,2,3,4,5,6', '07:30:00', '14:00:00', 2500000, 50000, 15000, 400000, 10000, 50000),
(2, 'kepsek', '8d969eef6ecad3c29a3a629280e686cf0c3f5d5a86aff3ca12020c923adc6c92', 'Bunda Hj. Siti Rahmawati, S.Pd.AUD', 'kepsek', 'Kepala Sekolah', '081234567891', 'kepsek@paudceria.sch.id', 'fulltime', '1,2,3,4,5', '07:30:00', '14:00:00', 3500000, 60000, 20000, 750000, 0, 0),
(3, 'bendahara', '8d969eef6ecad3c29a3a629280e686cf0c3f5d5a86aff3ca12020c923adc6c92', 'Bunda Dewi Kusuma, S.E.', 'bendahara', 'Bendahara Sekolah', '081234567892', 'bendahara@paudceria.sch.id', 'fulltime', '1,2,3,4,5', '07:30:00', '14:00:00', 2400000, 45000, 15000, 350000, 10000, 45000),
(4, 'walikelas', '8d969eef6ecad3c29a3a629280e686cf0c3f5d5a86aff3ca12020c923adc6c92', 'Bunda Anisa Fitriani, S.Pd.', 'walikelas', 'Wali Kelas TK A Bintang', '081234567893', 'anisa@paudceria.sch.id', 'fulltime', '1,2,3,4,5', '07:30:00', '13:30:00', 2000000, 50000, 15000, 300000, 10000, 50000),
(5, 'guru1', '8d969eef6ecad3c29a3a629280e686cf0c3f5d5a86aff3ca12020c923adc6c92', 'Bunda Rina Marlina, S.Pd.', 'guru', 'Guru Kelas KB Ceria (Fulltime)', '081234567894', 'rina@paudceria.sch.id', 'fulltime', '1,2,3,4,5', '07:30:00', '13:30:00', 1800000, 45000, 12500, 250000, 10000, 45000),
(6, 'guru_parttime', '8d969eef6ecad3c29a3a629280e686cf0c3f5d5a86aff3ca12020c923adc6c92', 'Ustadz Farhan Hakim (Guru Tahfidz & Ekskul)', 'guru', 'Guru Part-Time (Selasa & Kamis)', '081234567895', 'farhan@paudceria.sch.id', 'parttime', '2,4', '08:00:00', '11:00:00', 500000, 100000, 35000, 100000, 10000, 50000),
(7, 'ortu_aisyah', '8d969eef6ecad3c29a3a629280e686cf0c3f5d5a86aff3ca12020c923adc6c92', 'Bapak Ahmad Fauzi (Ortu Aisyah)', 'ortu', 'Orang Tua Siswa', '081234567801', 'fauzi@mail.com', 'fulltime', '', '07:30:00', '13:30:00', 0, 0, 0, 0, 0, 0),
(8, 'ortu_rayyan', '8d969eef6ecad3c29a3a629280e686cf0c3f5d5a86aff3ca12020c923adc6c92', 'Bapak Budi Santoso (Ortu Rayyan)', 'ortu', 'Orang Tua Siswa', '081234567802', 'budi@mail.com', 'fulltime', '', '07:30:00', '13:30:00', 0, 0, 0, 0, 0, 0);

-- 4. KELAS / ROMBEL
CREATE TABLE `kelas` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_kelas` VARCHAR(80) NOT NULL,
  `tingkat` INT NOT NULL DEFAULT 1 COMMENT '1=KB, 2=TK A, 3=TK B',
  `wali_kelas_id` INT NULL,
  `tahun_ajaran_id` INT NULL,
  FOREIGN KEY (`wali_kelas_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`tahun_ajaran_id`) REFERENCES `tahun_ajaran`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `kelas` (`id`, `nama_kelas`, `tingkat`, `wali_kelas_id`, `tahun_ajaran_id`) VALUES
(1, 'KB Ceria', 1, 5, 2),
(2, 'TK A Bintang', 2, 4, 2),
(3, 'TK B Pelangi', 3, 4, 2);

-- 5. SISWA
CREATE TABLE `siswa` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nis` VARCHAR(30) NOT NULL UNIQUE,
  `nisn` VARCHAR(30) DEFAULT NULL,
  `nama_siswa` VARCHAR(120) NOT NULL,
  `jenis_kelamin` ENUM('L','P') DEFAULT 'L',
  `tempat_lahir` VARCHAR(80) DEFAULT NULL,
  `tanggal_lahir` DATE DEFAULT NULL,
  `kelas_id` INT NULL,
  `nama_ayah` VARCHAR(100) DEFAULT NULL,
  `nama_ibu` VARCHAR(100) DEFAULT NULL,
  `no_hp_ortu` VARCHAR(30) DEFAULT NULL,
  `alamat` TEXT,
  `ortu_user_id` INT NULL,
  `status` ENUM('aktif','lulus','mutasi_keluar') DEFAULT 'aktif',
  `tahun_masuk` INT DEFAULT 2026,
  `tahun_lulus` INT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`kelas_id`) REFERENCES `kelas`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`ortu_user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `siswa` (`id`, `nis`, `nisn`, `nama_siswa`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `kelas_id`, `nama_ayah`, `nama_ibu`, `no_hp_ortu`, `alamat`, `ortu_user_id`, `status`, `tahun_masuk`) VALUES
(1, '2026001', '3201000001', 'Aisyah Humaira Putri', 'P', 'Malang', '2021-05-12', 2, 'Ahmad Fauzi', 'Siti Aminah', '081234567801', 'Jl. Mawar No. 10 Malang', 7, 'aktif', 2025),
(2, '2026002', '3201000002', 'Muhammad Rayyan Alfarizi', 'L', 'Malang', '2020-08-21', 3, 'Budi Santoso', 'Rina Kartika', '081234567802', 'Jl. Melati No. 5 Malang', 8, 'aktif', 2024),
(3, '2026003', '3201000003', 'Kanza Azzahra', 'P', 'Batu', '2022-02-14', 1, 'Dedi Kurniawan', 'Lestari Dewi', '081234567803', 'Perum Griya Indah Blok B2', NULL, 'aktif', 2026),
(4, '2026004', '3201000004', 'Arsakha Virendra', 'L', 'Malang', '2021-09-03', 2, 'Hendra Wijaya', 'Nadia Putri', '081234567804', 'Jl. Cempaka No. 18 Malang', NULL, 'aktif', 2025),
(5, '2026005', '3201000005', 'Nayla Azzahra', 'P', 'Malang', '2020-11-19', 3, 'Rizki Pratama', 'Dian Sari', '081234567805', 'Jl. Anggrek No. 22 Malang', NULL, 'aktif', 2024);

-- 6. RIWAYAT KENAIKAN / KELULUSAN / MUTASI
CREATE TABLE `riwayat_mutasi` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `siswa_id` INT NOT NULL,
  `jenis` ENUM('naik_kelas','lulus','mutasi_masuk','mutasi_keluar') NOT NULL,
  `kelas_asal` VARCHAR(80) DEFAULT NULL,
  `kelas_tujuan` VARCHAR(80) DEFAULT NULL,
  `tahun_ajaran` VARCHAR(20) DEFAULT NULL,
  `sekolah_asal_tujuan` VARCHAR(150) DEFAULT NULL,
  `tanggal_mutasi` DATE NOT NULL,
  `no_surat` VARCHAR(80) DEFAULT NULL,
  `keterangan` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`siswa_id`) REFERENCES `siswa`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. PRESENSI SISWA
CREATE TABLE `presensi_siswa` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `siswa_id` INT NOT NULL,
  `kelas_id` INT NOT NULL,
  `tanggal` DATE NOT NULL,
  `status` ENUM('H','I','S','A','T','P') NOT NULL DEFAULT 'H' COMMENT 'H=Hadir, I=Izin, S=Sakit, A=Alpha, T=Terlambat, P=Pulang Mendahului',
  `keterangan` VARCHAR(255) DEFAULT NULL,
  `input_by` INT NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `uniq_siswa_tgl` (`siswa_id`, `tanggal`),
  FOREIGN KEY (`siswa_id`) REFERENCES `siswa`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `presensi_siswa` (`siswa_id`, `kelas_id`, `tanggal`, `status`, `keterangan`, `input_by`) VALUES
(1, 2, CURDATE(), 'H', 'Hadir ceria', 4),
(2, 3, CURDATE(), 'H', 'Hadir tepat waktu', 4),
(3, 1, CURDATE(), 'S', 'Demam ringan', 5),
(4, 2, CURDATE(), 'H', '', 4),
(5, 3, CURDATE(), 'I', 'Acara keluarga', 4);

-- 8. QR TOKENS GTK
CREATE TABLE `qr_tokens` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `tipe` ENUM('datang','pulang') NOT NULL UNIQUE,
  `token` VARCHAR(100) NOT NULL,
  `generated_by` VARCHAR(120) DEFAULT 'Operator Utama PAUD',
  `generated_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `qr_tokens` (`tipe`, `token`, `generated_by`, `generated_at`) VALUES
('datang', 'PAUD-DATANG-2026-A8K9X2', 'Operator Utama PAUD', NOW()),
('pulang', 'PAUD-PULANG-2026-P4M7Z9', 'Operator Utama PAUD', NOW());

-- 9. IZIN / SAKIT GTK
CREATE TABLE `izin_gtk` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `jenis` ENUM('Izin','Sakit','Cuti') NOT NULL,
  `tanggal_mulai` DATE NOT NULL,
  `tanggal_selesai` DATE NOT NULL,
  `alasan` TEXT NOT NULL,
  `bukti_file` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('pending','disetujui','ditolak') DEFAULT 'pending',
  `approved_by` INT NULL,
  `approved_at` DATETIME NULL,
  `catatan_approver` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 10. PRESENSI GTK
CREATE TABLE `presensi_gtk` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `tanggal` DATE NOT NULL,
  `jam_datang` TIME NULL,
  `jam_pulang` TIME NULL,
  `status` ENUM('Hadir','Izin','Sakit','Alpha','Terlambat','Pulang Awal') DEFAULT 'Hadir',
  `lat_datang` DECIMAL(11,8) NULL,
  `lng_datang` DECIMAL(11,8) NULL,
  `jarak_meter` INT NULL,
  `keterangan` VARCHAR(255) DEFAULT NULL,
  `izin_id` INT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uniq_gtk_tgl` (`user_id`, `tanggal`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `presensi_gtk` (`user_id`, `tanggal`, `jam_datang`, `jam_pulang`, `status`, `jarak_meter`, `keterangan`) VALUES
(2, CURDATE(), '07:15:00', '14:05:00', 'Hadir', 12, 'Presensi QR Tepat Waktu'),
(3, CURDATE(), '07:20:00', '14:00:00', 'Hadir', 18, 'Presensi QR Tepat Waktu'),
(4, CURDATE(), '07:25:00', '13:40:00', 'Hadir', 24, 'Presensi QR Tepat Waktu'),
(5, CURDATE(), '07:45:00', '13:35:00', 'Terlambat', 15, 'Terlambat 15 menit');

-- 11. KALENDER PENDIDIKAN (KALDIK)
CREATE TABLE `kaldik` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `tahun_ajaran_id` INT NOT NULL,
  `tanggal_mulai` DATE NOT NULL,
  `tanggal_selesai` DATE NOT NULL,
  `judul` VARCHAR(180) NOT NULL,
  `kategori` ENUM('masuk','libur','kegiatan') DEFAULT 'kegiatan',
  `warna` VARCHAR(20) DEFAULT '#2563EB',
  `keterangan` TEXT,
  FOREIGN KEY (`tahun_ajaran_id`) REFERENCES `tahun_ajaran`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `kaldik` (`tahun_ajaran_id`, `tanggal_mulai`, `tanggal_selesai`, `judul`, `kategori`, `warna`, `keterangan`) VALUES
(2, '2026-07-13', '2026-07-17', 'MPLS & Orientasi Anak PAUD Ceria', 'kegiatan', '#F59E0B', 'Masa Pengenalan Lingkungan Sekolah Ramah Anak'),
(2, '2026-08-17', '2026-08-17', 'Hari Kemerdekaan RI ke-81', 'libur', '#EF4444', 'Libur Nasional'),
(2, '2026-09-10', '2026-09-10', 'Outing Class Kebun Edukasi', 'kegiatan', '#10B981', 'Sekolah Masuk - Kegiatan Luar Kelas'),
(2, '2026-12-07', '2026-12-11', 'Evaluasi & Pameran Karya Semester Ganjil', 'masuk', '#2563EB', 'Asesmen Perkembangan PAUD'),
(2, '2026-12-19', '2026-12-19', 'Pembagian Rapor Semester Ganjil', 'kegiatan', '#8B5CF6', 'Pengambilan Rapor bersama Orang Tua'),
(2, '2026-12-21', '2027-01-02', 'Libur Semester Ganjil', 'libur', '#EF4444', 'Libur Akhir Semester'),
(2, '2027-01-04', '2027-01-04', 'Hari Pertama Masuk Semester Genap', 'masuk', '#10B981', 'Sekolah Masuk'),
(2, '2027-06-18', '2027-06-18', 'Pentas Seni & Pelepasan TK B', 'kegiatan', '#EC4899', 'Wisuda PAUD & Pembagian Rapor');

-- 12. ARSIP DOKUMEN PDF (RKT, RKAT, JURNAL, KURIKULUM)
CREATE TABLE `dokumen_pdf` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `judul` VARCHAR(180) NOT NULL,
  `kategori` ENUM('RKT','RKAT','Jurnal Mengajar','Dokumen Kurikulum','Lainnya') NOT NULL,
  `tahun_ajaran` VARCHAR(20) DEFAULT '2026/2027',
  `deskripsi` TEXT,
  `nama_file` VARCHAR(255) NOT NULL,
  `uploaded_by` INT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`uploaded_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 13. LMS PAPAN KARYA SISWA
CREATE TABLE `lms_tugas` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `judul` VARCHAR(180) NOT NULL,
  `kelas_id` INT NULL,
  `deskripsi` TEXT,
  `tanggal_deadline` DATE NULL,
  `created_by` INT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`kelas_id`) REFERENCES `kelas`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `lms_tugas` (`id`, `judul`, `kelas_id`, `deskripsi`, `tanggal_deadline`, `created_by`) VALUES
(1, 'Kolase Daun Kering Bentuk Kupu-Kupu', 2, 'Ajak ananda mengumpulkan daun kering di sekitar rumah dan menempelkannya menjadi bentuk kupu-kupu cantik. Foto hasilnya dan unggah di Papan Karya!', DATE_ADD(CURDATE(), INTERVAL 7 DAY), 4),
(2, 'Menggambar Keluarga Bahagiaku', 3, 'Ananda menggambar anggota keluarga dengan krayon atau pensil warna, lalu ceritakan singkat di kolom keterangan.', DATE_ADD(CURDATE(), INTERVAL 10 DAY), 4);

CREATE TABLE `lms_karya` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `tugas_id` INT NULL,
  `siswa_id` INT NOT NULL,
  `judul_karya` VARCHAR(180) NOT NULL,
  `deskripsi` TEXT,
  `file_karya` VARCHAR(255) NOT NULL,
  `uploaded_by` INT NULL,
  `likes_count` INT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`tugas_id`) REFERENCES `lms_tugas`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`siswa_id`) REFERENCES `siswa`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 14. EKSTRAKURIKULER & NILAI EKSKUL
CREATE TABLE `ekskul` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_ekskul` VARCHAR(120) NOT NULL,
  `pembina_id` INT NULL,
  `jadwal` VARCHAR(100) DEFAULT 'Sabtu, 08:00 - 09:30',
  `deskripsi` TEXT,
  FOREIGN KEY (`pembina_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `ekskul` (`id`, `nama_ekskul`, `pembina_id`, `jadwal`, `deskripsi`) VALUES
(1, 'Tari Kreasi Anak', 4, 'Rabu, 10:00 - 11:00', 'Melatih kelenturan motorik kasar dan rasa percaya diri.'),
(2, 'Mewarnai & Melukis Ceria', 5, 'Kamis, 10:00 - 11:00', 'Mengasah imajinasi dan motorik halus anak.'),
(3, 'Tahfidz & Doa Harian Cilik', 6, 'Selasa & Kamis, 09:00 - 10:00', 'Hafalan surat pendek dan doa sehari-hari.'),
(4, 'Drumband PAUD', 4, 'Jumat, 08:30 - 09:30', 'Melatih kekompakan, irama, dan keberanian tampil.');

CREATE TABLE `nilai_ekskul` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `siswa_id` INT NOT NULL,
  `ekskul_id` INT NOT NULL,
  `tahun_ajaran_id` INT NOT NULL,
  `semester` ENUM('Ganjil','Genap') DEFAULT 'Ganjil',
  `predikat` ENUM('BSB','BSH','MB','BB') DEFAULT 'BSH' COMMENT 'BSB=Berkembang Sangat Baik, BSH=Berkembang Sesuai Harapan, MB=Mulai Berkembang, BB=Belum Berkembang',
  `catatan` TEXT,
  UNIQUE KEY `uniq_nilai_ekskul` (`siswa_id`,`ekskul_id`,`tahun_ajaran_id`,`semester`),
  FOREIGN KEY (`siswa_id`) REFERENCES `siswa`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`ekskul_id`) REFERENCES `ekskul`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `nilai_ekskul` (`siswa_id`, `ekskul_id`, `tahun_ajaran_id`, `semester`, `predikat`, `catatan`) VALUES
(1, 1, 2, 'Ganjil', 'BSB', 'Aisyah sangat lincah, antusias mengikuti irama musik, dan berani tampil di depan teman-temannya.'),
(1, 3, 2, 'Ganjil', 'BSH', 'Sudah hafal 6 surat pendek dengan makhraj yang semakin jelas.'),
(2, 4, 2, 'Ganjil', 'BSB', 'Rayyan sangat kompak dalam barisan drumband dan memiliki ketukan irama yang kuat.');

-- 15. RAPOR NILAI SIMPEL PAUD
CREATE TABLE `rapor_paud` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `siswa_id` INT NOT NULL,
  `tahun_ajaran_id` INT NOT NULL,
  `semester` ENUM('Ganjil','Genap') DEFAULT 'Ganjil',
  `nilai_agama` ENUM('BSB','BSH','MB','BB') DEFAULT 'BSH',
  `nilai_jati_diri` ENUM('BSB','BSH','MB','BB') DEFAULT 'BSH',
  `nilai_literasi` ENUM('BSB','BSH','MB','BB') DEFAULT 'BSH',
  `nilai_motorik` ENUM('BSB','BSH','MB','BB') DEFAULT 'BSH',
  `nilai_sosial` ENUM('BSB','BSH','MB','BB') DEFAULT 'BSH',
  `tinggi_badan` VARCHAR(20) DEFAULT '105 cm',
  `berat_badan` VARCHAR(20) DEFAULT '17 kg',
  `catatan_guru` TEXT,
  `saran_ortu` TEXT,
  `updated_by` INT NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `uniq_rapor` (`siswa_id`,`tahun_ajaran_id`,`semester`),
  FOREIGN KEY (`siswa_id`) REFERENCES `siswa`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `rapor_paud` (`siswa_id`, `tahun_ajaran_id`, `semester`, `nilai_agama`, `nilai_jati_diri`, `nilai_literasi`, `nilai_motorik`, `nilai_sosial`, `tinggi_badan`, `berat_badan`, `catatan_guru`, `saran_ortu`, `updated_by`) VALUES
(1, 2, 'Ganjil', 'BSB', 'BSB', 'BSH', 'BSB', 'BSH', '104 cm', '16.5 kg', 'Alhamdulillah, Ananda Aisyah berkembang sangat ceria! Mandiri dalam merapikan mainan, suka berbagi bekal, dan senang bercerita di depan kelas.', 'Terus dampingi ananda membacakan buku cerita bergambar 10 menit sebelum tidur ya Ayah/Bunda.', 4),
(2, 2, 'Ganjil', 'BSH', 'BSB', 'BSB', 'BSH', 'BSB', '112 cm', '19 kg', 'Rayyan menunjukkan rasa ingin tahu tinggi dalam kegiatan STEAM dan berhitung benda. Sangat ramah dan mudah bekerja sama dalam kelompok.', 'Ajak ananda bermain puzzle atau menyusun balok untuk terus mengasah kreativitasnya.', 4);

-- 16. TABUNGAN SISWA
CREATE TABLE `tabungan_siswa` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `siswa_id` INT NOT NULL,
  `tanggal` DATE NOT NULL,
  `jenis` ENUM('setor','tarik') NOT NULL DEFAULT 'setor',
  `nominal` DECIMAL(12,2) NOT NULL,
  `keterangan` VARCHAR(255) DEFAULT NULL,
  `input_by` INT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`siswa_id`) REFERENCES `siswa`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`input_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `tabungan_siswa` (`siswa_id`, `tanggal`, `jenis`, `nominal`, `keterangan`, `input_by`) VALUES
(1, DATE_SUB(CURDATE(), INTERVAL 14 DAY), 'setor', 50000, 'Tabungan awal bulan', 3),
(1, DATE_SUB(CURDATE(), INTERVAL 7 DAY), 'setor', 25000, 'Tabungan mingguan ceria', 3),
(1, CURDATE(), 'setor', 30000, 'Setoran tabungan Jumat berkah', 3),
(2, DATE_SUB(CURDATE(), INTERVAL 10 DAY), 'setor', 100000, 'Setoran tabungan outing class', 3),
(2, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'tarik', 20000, 'Penarikan untuk beli buku mewarnai', 3);
