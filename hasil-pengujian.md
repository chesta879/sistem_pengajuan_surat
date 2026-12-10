# Hasil pengujian aplikasi

Pengujian dijalankan pada XAMPP lokal setelah fitur akun, pengaturan identitas, filter laporan, format surat per jenis, dan QR verifikasi ditambahkan.

| Skenario | Hasil |
| --- | --- |
| Pemeriksaan sintaks 31 berkas PHP | Lulus |
| Login siswa, TU, dan pejabat | Lulus; dashboard sesuai peran |
| Ganti kata sandi dan login ulang | Lulus; kata sandi akun uji dikembalikan ke semula setelah pengujian |
| TU menambah, mengedit, menonaktifkan, dan mengaktifkan akun siswa | Lulus |
| TU menambah, mengedit, lalu menghapus jenis surat uji yang belum dipakai | Lulus |
| Unggah lampiran PDF contoh saat mengajukan surat | Lulus; file tersimpan dengan nama acak di penyimpanan privat |
| TU memverifikasi pengajuan | Lulus; status berubah menjadi menunggu persetujuan pejabat |
| Pejabat menyetujui pengajuan | Lulus; surat dan nomor resmi dibuat |
| Penomoran surat | Lulus: `421.3/001/SMK-PGRI2/XII/2026` |
| Filter laporan berdasarkan status | Lulus untuk status menunggu persetujuan dan selesai |
| Simpan pengaturan identitas sekolah | Lulus; perubahan tampil pada preview surat, lalu nilai contoh dikembalikan |
| Preview surat | Lulus melalui halaman aplikasi |
| Unduh PDF | Lulus; file contoh valid berhasil dibuat di `evidence/surat-contoh.pdf` |
| Akses PDF oleh siswa lain | Ditolak dengan HTTP 403 |
| Pembatasan hak akses | Lulus; halaman TU menolak siswa dan lampiran privat tidak dapat dibuka melalui URL langsung |
| Pengaturan format surat per jenis | Lulus; editor TU menampilkan isi awal sesuai jenis dan placeholder data otomatis |
| Salinan isi surat lama | Lulus; isi surat terbit tersimpan di nomor surat agar perubahan template tidak mengubah arsip |
| QR pada preview surat | Lulus; endpoint menghasilkan SVG QR untuk token verifikasi surat |
| Pemeriksaan nomor melalui QR | Lulus; token yang terdaftar menampilkan nomor, jenis, nama siswa, dan tanggal terbit |
| QR pada PDF | Lulus; PDF surat tetap valid dan memuat pola QR serta label pemeriksaan |
| URL aplikasi QR | Lulus; disimpan, dipakai untuk membuat QR, lalu nilai awal dikembalikan |

Satu akun dan pengajuan contoh sengaja dibiarkan di database agar fitur surat selesai dapat dicoba. Login: `qa_student_20261210`, kata sandi: `Demo12345!`. Pengajuan contoh berstatus selesai dan dapat dilihat di **Riwayat pengajuan**.

## Bukti visual

File PDF contoh tersedia di `evidence/surat-contoh.pdf`. Screenshot belum dapat diambil dari lingkungan kerja ini: Chrome dan Edge gagal dijalankan oleh pembatasan Windows dengan pesan `Access is denied`. Aplikasi tetap merespons melalui Apache dan halaman preview surat sudah bisa dibuka. Screenshot yang diminta jobsheet dapat diambil dari halaman login, dashboard siswa, formulir, verifikasi TU, persetujuan pejabat, dan preview surat.

Untuk memindai QR dari ponsel pada jaringan lokal, isi alamat aplikasi di **Identitas sekolah** dengan alamat IP/domain server yang bisa dibuka dari ponsel. Jangan gunakan `localhost` untuk pemindaian dari perangkat lain.
