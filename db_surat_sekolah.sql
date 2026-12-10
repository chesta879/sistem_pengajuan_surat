-- File SQL tunggal untuk instalasi baru atau pembaruan database project lama.
-- Impor file ini melalui phpMyAdmin. Aman dijalankan ulang: data pengguna tidak ditimpa.
CREATE DATABASE IF NOT EXISTS db_surat_sekolah CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_surat_sekolah;

CREATE TABLE IF NOT EXISTS users (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 nama VARCHAR(100) NOT NULL,
 username VARCHAR(50) NOT NULL UNIQUE,
 password VARCHAR(255) NOT NULL,
 role ENUM('siswa','tu','pejabat') NOT NULL,
 aktif TINYINT(1) NOT NULL DEFAULT 1,
 dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS profil_siswa (
 user_id BIGINT UNSIGNED PRIMARY KEY,
 nis VARCHAR(30) NOT NULL UNIQUE,
 kelas VARCHAR(40) NOT NULL,
 CONSTRAINT fk_profil_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS jenis_surat (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 nama VARCHAR(100) NOT NULL UNIQUE,
 kode_klasifikasi VARCHAR(20) NOT NULL DEFAULT '421.3',
 deskripsi TEXT NULL,
 template_isi TEXT NULL,
 aktif TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pengajuan_surat (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 kode_registrasi VARCHAR(30) NOT NULL UNIQUE,
 user_id BIGINT UNSIGNED NOT NULL,
 jenis_surat_id INT UNSIGNED NOT NULL,
 keperluan TEXT NOT NULL,
 lampiran VARCHAR(255) NULL,
 status VARCHAR(40) NOT NULL DEFAULT 'menunggu_tu',
 catatan_tu TEXT NULL,
 catatan_pejabat TEXT NULL,
 tanggal_pengajuan DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 diperbarui_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX idx_pengajuan_status_tanggal (status,tanggal_pengajuan),
 INDEX idx_pengajuan_tanggal (tanggal_pengajuan),
 CONSTRAINT fk_pengajuan_user FOREIGN KEY (user_id) REFERENCES users(id),
 CONSTRAINT fk_pengajuan_jenis FOREIGN KEY (jenis_surat_id) REFERENCES jenis_surat(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS nomor_surat_sequence (
 tahun YEAR PRIMARY KEY,
 nomor_urut INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS nomor_surat (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 tahun YEAR NOT NULL,
 nomor_urut INT UNSIGNED NOT NULL,
 nomor_lengkap VARCHAR(100) NOT NULL UNIQUE,
 isi_surat TEXT NULL,
 token_verifikasi CHAR(32) NULL UNIQUE,
 logo_file VARCHAR(100) NULL,
 pengajuan_id BIGINT UNSIGNED NOT NULL UNIQUE,
 dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_nomor_tahun_urut (tahun,nomor_urut),
 CONSTRAINT fk_nomor_pengajuan FOREIGN KEY (pengajuan_id) REFERENCES pengajuan_surat(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS riwayat_pengajuan (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 pengajuan_id BIGINT UNSIGNED NOT NULL,
 user_id BIGINT UNSIGNED NOT NULL,
 status_sebelumnya VARCHAR(40) NULL,
 status_baru VARCHAR(40) NOT NULL,
 catatan TEXT NULL,
 waktu DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_riwayat_pengajuan_waktu (pengajuan_id,waktu),
 CONSTRAINT fk_riwayat_pengajuan FOREIGN KEY (pengajuan_id) REFERENCES pengajuan_surat(id) ON DELETE CASCADE,
 CONSTRAINT fk_riwayat_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pengaturan_sekolah (
 id TINYINT UNSIGNED PRIMARY KEY,
 yayasan VARCHAR(150) NOT NULL DEFAULT 'Yayasan Pendidikan',
 nama_sekolah VARCHAR(150) NOT NULL DEFAULT 'SMK PGRI 2',
 alamat VARCHAR(255) NOT NULL DEFAULT 'Jl. Pendidikan No. 12',
 telepon VARCHAR(50) NOT NULL DEFAULT '(021) 555-0100',
 kota VARCHAR(100) NOT NULL DEFAULT 'Jakarta',
 nama_kepala VARCHAR(120) NOT NULL DEFAULT 'Nama Kepala Sekolah',
 nip_kepala VARCHAR(40) NOT NULL DEFAULT '',
 kode_instansi VARCHAR(40) NOT NULL DEFAULT 'SMK-PGRI2',
 url_aplikasi VARCHAR(255) NULL,
 diperbarui_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Tambahkan kolom fitur bila database lama belum memilikinya.
SET @has_column=(SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='pengaturan_sekolah' AND column_name='url_aplikasi');
SET @ddl=IF(@has_column=0,'ALTER TABLE pengaturan_sekolah ADD COLUMN url_aplikasi VARCHAR(255) NULL','SELECT 1');
PREPARE app_stmt FROM @ddl; EXECUTE app_stmt; DEALLOCATE PREPARE app_stmt;

SET @has_column=(SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='jenis_surat' AND column_name='template_isi');
SET @ddl=IF(@has_column=0,'ALTER TABLE jenis_surat ADD COLUMN template_isi TEXT NULL','SELECT 1');
PREPARE app_stmt FROM @ddl; EXECUTE app_stmt; DEALLOCATE PREPARE app_stmt;

SET @has_column=(SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='nomor_surat' AND column_name='isi_surat');
SET @ddl=IF(@has_column=0,'ALTER TABLE nomor_surat ADD COLUMN isi_surat TEXT NULL','SELECT 1');
PREPARE app_stmt FROM @ddl; EXECUTE app_stmt; DEALLOCATE PREPARE app_stmt;

SET @has_column=(SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='nomor_surat' AND column_name='token_verifikasi');
SET @ddl=IF(@has_column=0,'ALTER TABLE nomor_surat ADD COLUMN token_verifikasi CHAR(32) NULL','SELECT 1');
PREPARE app_stmt FROM @ddl; EXECUTE app_stmt; DEALLOCATE PREPARE app_stmt;

SET @has_column=(SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='nomor_surat' AND column_name='logo_file');
SET @ddl=IF(@has_column=0,'ALTER TABLE nomor_surat ADD COLUMN logo_file VARCHAR(100) NULL','SELECT 1');
PREPARE app_stmt FROM @ddl; EXECUTE app_stmt; DEALLOCATE PREPARE app_stmt;

-- Data awal memakai INSERT IGNORE agar tidak mengganti data yang sudah ada.
INSERT IGNORE INTO pengaturan_sekolah (id) VALUES (1);
INSERT IGNORE INTO users (nama,username,password,role) VALUES
 ('Alya Putri','siswa','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','siswa'),
 ('Petugas Tata Usaha','tu','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','tu'),
 ('Kepala Sekolah','pejabat','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','pejabat');
INSERT IGNORE INTO profil_siswa (user_id,nis,kelas)
 SELECT id,'2024001','XII RPL 2' FROM users WHERE username='siswa';
INSERT IGNORE INTO jenis_surat (nama,kode_klasifikasi,deskripsi) VALUES
 ('Surat Keterangan Kelakuan Baik','421.3','Surat keterangan perilaku siswa.'),
 ('Surat Izin Kegiatan','421.3','Surat izin untuk mengikuti kegiatan.'),
 ('Surat Pengantar Magang/PKL','421.3','Surat pengantar pelaksanaan praktik kerja lapangan.'),
 ('Surat Keterangan Aktif Siswa','421.3','Surat yang menerangkan status siswa aktif.');

-- Isi template bawaan untuk jenis surat yang belum memiliki format.
UPDATE jenis_surat SET template_isi=CASE
 WHEN nama LIKE '%Aktif%' THEN 'Dengan ini menerangkan bahwa siswa tersebut benar terdaftar dan aktif belajar di {nama_sekolah}.\n\nSurat keterangan ini dibuat atas permohonan yang bersangkutan untuk keperluan: {keperluan}.\n\nDemikian surat keterangan ini dibuat agar dapat dipergunakan sebagaimana mestinya.'
 WHEN nama LIKE '%Kelakuan Baik%' THEN 'Dengan ini menerangkan bahwa siswa tersebut berkelakuan baik dan menaati tata tertib sekolah selama menjadi peserta didik di {nama_sekolah}.\n\nSurat keterangan ini dibuat untuk keperluan: {keperluan}.\n\nDemikian surat keterangan ini dibuat dengan sebenarnya.'
 WHEN nama LIKE '%Izin Kegiatan%' THEN 'Dengan ini memberikan izin kepada siswa tersebut untuk mengikuti kegiatan dengan keperluan: {keperluan}.\n\nSiswa diharapkan mengikuti kegiatan dengan tertib dan menjaga nama baik {nama_sekolah}.\n\nDemikian surat izin ini dibuat untuk dipergunakan sebagaimana mestinya.'
 WHEN nama LIKE '%Magang%' OR nama LIKE '%PKL%' THEN 'Dengan ini menerangkan bahwa siswa tersebut merupakan peserta didik {nama_sekolah} dan akan melaksanakan Praktik Kerja Lapangan.\n\nAdapun keperluan atau tempat pelaksanaan yang diajukan adalah: {keperluan}.\n\nKami mengharapkan pihak terkait dapat memberikan bimbingan selama kegiatan berlangsung.'
 ELSE 'Dengan ini menerangkan bahwa siswa tersebut merupakan peserta didik {nama_sekolah}.\n\nSurat ini dibuat untuk keperluan: {keperluan}.\n\nDemikian surat keterangan ini dibuat agar dapat dipergunakan sebagaimana mestinya.'
END WHERE template_isi IS NULL;

-- Buat token untuk surat lama dan simpan salinan isi surat lama satu kali.
UPDATE nomor_surat SET token_verifikasi=SUBSTRING(SHA2(CONCAT(UUID(),RAND(),nomor_lengkap),256),1,32) WHERE token_verifikasi IS NULL;
UPDATE nomor_surat n
 JOIN pengajuan_surat p ON p.id=n.pengajuan_id
 JOIN jenis_surat j ON j.id=p.jenis_surat_id
 JOIN users u ON u.id=p.user_id
 LEFT JOIN profil_siswa sp ON sp.user_id=u.id
 JOIN pengaturan_sekolah s ON s.id=1
 SET n.isi_surat=REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(j.template_isi,''),'{nama}',u.nama),'{nis}',COALESCE(sp.nis,'-')),'{kelas}',COALESCE(sp.kelas,'-')),'{nama_sekolah}',s.nama_sekolah),'{keperluan}',p.keperluan),'{tanggal}',DATE_FORMAT(n.dibuat_pada,'%d-%m-%Y'))
 WHERE n.isi_surat IS NULL;

-- Pastikan token surat unik pada database lama.
SET @has_index=(SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name='nomor_surat' AND column_name='token_verifikasi' AND non_unique=0);
SET @ddl=IF(@has_index=0,'ALTER TABLE nomor_surat ADD UNIQUE KEY uq_nomor_token_verifikasi (token_verifikasi)','SELECT 1');
PREPARE app_stmt FROM @ddl; EXECUTE app_stmt; DEALLOCATE PREPARE app_stmt;
