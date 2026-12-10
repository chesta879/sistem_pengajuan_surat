# Sistem Pengajuan Surat Siswa

Aplikasi PHP dan MySQL untuk pengajuan surat siswa, verifikasi TU, persetujuan pejabat, finalisasi isi dan logo surat, pemeriksaan QR, serta unduhan PDF dan cetak dari browser.

## Instalasi di XAMPP

1. Simpan folder project di direktori `htdocs` XAMPP.
2. Jalankan Apache dan MySQL dari XAMPP Control Panel.
3. Buka `http://localhost/phpmyadmin`, pilih **Import**, lalu pilih **satu file** `database/db_surat_sekolah.sql`.
4. Sesuaikan koneksi MySQL di `config/database.php` bila tidak memakai pengaturan standar XAMPP (`root` tanpa password).
5. Buka `http://localhost/Sistem_Pengajuan_Surat%20Siswa_Ardhiano/` atau sesuaikan alamat dengan nama folder project.

File SQL tunggal ini membuat database dan tabel yang belum ada, menambahkan kolom fitur yang belum tersedia, serta menyiapkan akun dan jenis surat demo. File dapat diimpor untuk pemasangan baru maupun memperbarui database project lama; data pengguna dan pengaturan yang sudah ada tidak ditimpa. Tetap buat cadangan database sebelum memperbarui.

## Akun demo

| Peran | Username | Kata sandi awal |
| --- | --- | --- |
| Siswa | `siswa` | `password` |
| Tata Usaha | `tu` | `password` |
| Pejabat | `pejabat` | `password` |

Semua role dapat mengganti username, kata sandi, atau keduanya dari menu **Akun saya**. Perubahan meminta kata sandi saat ini. Ganti kata sandi demo sebelum menggunakan aplikasi untuk data nyata.

## Alur surat

1. Siswa mengajukan surat dan mengunggah lampiran jika diperlukan. Lampiran PDF/JPG/PNG maksimal 2 MB.
2. TU memeriksa pengajuan, lalu meneruskan ke pejabat, meminta perbaikan, atau menolak.
3. Pejabat menyetujui atau menolak pengajuan yang sudah diperiksa TU. Persetujuan membuat nomor surat dan mengirimkannya ke antrean **Finalisasi surat**.
4. TU memeriksa isi, mengganti logo bila perlu, melihat pratinjau, lalu memilih **Terbitkan ke siswa**.
5. Setelah diterbitkan, siswa dapat membuka **Cetak surat** atau **Unduh PDF**. Sebelum itu, surat tidak dapat diakses siswa.
6. QR pada surat membuka halaman pemeriksaan nomor surat di arsip sekolah.

TU dapat mengatur format awal surat di menu **Jenis surat**. Placeholder yang tersedia: `{nama}`, `{nis}`, `{kelas}`, `{nama_sekolah}`, `{keperluan}`, dan `{tanggal}`. Isi surat yang dibuat saat persetujuan disimpan sebagai salinan; TU mengedit salinan itu saat finalisasi.

Logo pengganti diunggah saat finalisasi sebagai JPG/JPEG RGB, maksimal 2 MB dan 2.000 × 2.000 piksel. Logo dan lampiran disimpan di `uploads/private/` dan dilayani melalui pemeriksaan akses aplikasi.

## QR untuk verifikasi

QR mengikuti alamat yang digunakan saat surat dibuka. Agar dapat dipindai dari ponsel di jaringan lokal, TU perlu mengisi **Alamat aplikasi untuk QR verifikasi** di menu **Identitas sekolah** dengan alamat IP atau domain server yang dapat dibuka dari ponsel. Jangan gunakan `localhost` untuk perangkat lain.

Halaman QR memeriksa apakah nomor tercatat di arsip sekolah. QR bukan tanda tangan elektronik. Surat yang dicetak tetap memiliki keterangan sebagai draf siap tanda tangan.

## Isi database

Database bernama `db_surat_sekolah`. Tabel utama: `users`, `profil_siswa`, `jenis_surat`, `pengajuan_surat`, `nomor_surat_sequence`, `nomor_surat`, `riwayat_pengajuan`, dan `pengaturan_sekolah`.

- Format awal surat disimpan pada `jenis_surat.template_isi`.
- Isi, token QR, dan nama file logo surat disimpan pada `nomor_surat`.
- Berkas lampiran dan logo berada di `uploads/private/`.

## Struktur project

- `admin/` — pengguna, jenis surat, laporan, dan identitas sekolah.
- `siswa/`, `tu/`, `pejabat/` — halaman sesuai peran.
- `proses/` — pengajuan, perbaikan, pemeriksaan, dan persetujuan.
- `surat/` — pratinjau, PDF, QR, logo, dan verifikasi.
- `database/db_surat_sekolah.sql` — satu-satunya file SQL untuk impor.
- `evidence/` — contoh PDF dan catatan pengujian.

PDF contoh tersedia di `evidence/surat-contoh.pdf`.
