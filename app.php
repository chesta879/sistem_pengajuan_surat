<?php
declare(strict_types=1);
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('surat_sekolah');
    session_set_cookie_params(['httponly' => true, 'secure' => !empty($_SERVER['HTTPS']), 'samesite' => 'Lax']);
    session_start();
}
require_once __DIR__ . '/database.php';

function e(mixed $v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function go(string $url): never { header('Location: ' . $url); exit; }
function csrf_token(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function verify_csrf(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) { http_response_code(419); exit('Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.'); }
}
function user(): ?array { return $_SESSION['user'] ?? null; }
function require_role(array $roles, string $loginPath='../login.php'): array {
    $u = user();
    if (!$u) go($loginPath);
    global $pdo;
    $check = $pdo->prepare('SELECT role,aktif FROM users WHERE id=?');
    $check->execute([$u['id']]);
    $current = $check->fetch();
    if (!$current || !(int)$current['aktif']) {
        $_SESSION = [];
        session_destroy();
        go($loginPath);
    }
    $u['role'] = $current['role'];
    $_SESSION['user']['role'] = $current['role'];
    if (!in_array($u['role'], $roles, true)) { http_response_code(403); exit('Anda tidak memiliki akses ke halaman ini.'); }
    return $u;
}
function flash(string $message, string $type = 'success'): void { $_SESSION['flash'] = [$message, $type]; }
function status_label(string $status): string {
    return ['menunggu_tu'=>'Menunggu verifikasi TU','perlu_perbaikan'=>'Perlu perbaikan','menunggu_pejabat'=>'Menunggu persetujuan','menunggu_finalisasi_tu'=>'Menunggu finalisasi TU','disetujui'=>'Disetujui','ditolak'=>'Ditolak','selesai'=>'Selesai'][$status] ?? $status;
}
function month_roman(int $m): string { return [1=>'I',2=>'II',3=>'III',4=>'IV',5=>'V',6=>'VI',7=>'VII',8=>'VIII',9=>'IX',10=>'X',11=>'XI',12=>'XII'][$m] ?? 'I'; }
function default_letter_template(string $name): string {
    if (mb_stripos($name, 'Aktif') !== false) return "Dengan ini menerangkan bahwa siswa tersebut benar terdaftar dan aktif belajar di {nama_sekolah}.\n\nSurat keterangan ini dibuat atas permohonan yang bersangkutan untuk keperluan: {keperluan}.\n\nDemikian surat keterangan ini dibuat agar dapat dipergunakan sebagaimana mestinya.";
    if (mb_stripos($name, 'Kelakuan Baik') !== false) return "Dengan ini menerangkan bahwa siswa tersebut berkelakuan baik dan menaati tata tertib sekolah selama menjadi peserta didik di {nama_sekolah}.\n\nSurat keterangan ini dibuat untuk keperluan: {keperluan}.\n\nDemikian surat keterangan ini dibuat dengan sebenarnya.";
    if (mb_stripos($name, 'Izin Kegiatan') !== false) return "Dengan ini memberikan izin kepada siswa tersebut untuk mengikuti kegiatan dengan keperluan: {keperluan}.\n\nSiswa diharapkan mengikuti kegiatan dengan tertib dan menjaga nama baik {nama_sekolah}.\n\nDemikian surat izin ini dibuat untuk dipergunakan sebagaimana mestinya.";
    if (mb_stripos($name, 'Magang') !== false || mb_stripos($name, 'PKL') !== false) return "Dengan ini menerangkan bahwa siswa tersebut merupakan peserta didik {nama_sekolah} dan akan melaksanakan Praktik Kerja Lapangan.\n\nAdapun keperluan atau tempat pelaksanaan yang diajukan adalah: {keperluan}.\n\nKami mengharapkan pihak terkait dapat memberikan bimbingan selama kegiatan berlangsung.";
    return "Dengan ini menerangkan bahwa siswa tersebut merupakan peserta didik {nama_sekolah}.\n\nSurat ini dibuat untuk keperluan: {keperluan}.\n\nDemikian surat keterangan ini dibuat agar dapat dipergunakan sebagaimana mestinya.";
}
function render_letter_body(array $a, array $school): string {
    $snapshot = trim((string)($a['isi_surat'] ?? ''));
    if ($snapshot !== '') return $snapshot;
    $template = trim((string)($a['template_isi'] ?? '')) ?: default_letter_template((string)($a['nama_jenis'] ?? 'Surat Keterangan'));
    return strtr($template, [
        '{nama}' => (string)($a['nama'] ?? ''),
        '{nis}' => (string)($a['nis'] ?? '-'),
        '{kelas}' => (string)($a['kelas'] ?? '-'),
        '{nama_sekolah}' => (string)$school['nama_sekolah'],
        '{keperluan}' => trim((string)($a['keperluan'] ?? '')),
        '{tanggal}' => date('d F Y'),
    ]);
}
function verification_url(string $token): string {
    $configured = trim((string)(school_settings()['url_aplikasi'] ?? ''));
    if ($configured !== '') return rtrim($configured, '/').'/?cek='.rawurlencode($token);
    $scheme = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') ? 'https' : 'http';
    $host = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
    if (!preg_match('/^[A-Za-z0-9.\-]+(?::[0-9]{1,5})?$/', $host)) $host = 'localhost';
    $scriptPath = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    $basePath = rtrim(dirname(dirname($scriptPath)), '/.');
    $basePath = implode('/', array_map(static fn(string $part): string => rawurlencode(rawurldecode($part)), explode('/', $basePath)));
    return $scheme.'://'.$host.($basePath === '' ? '' : $basePath).'/?cek='.rawurlencode($token);
}
function school_settings(): array {
    static $settings = null;
    if ($settings !== null) return $settings;
    $settings = ['yayasan'=>'Yayasan Pendidikan','nama_sekolah'=>'SMK PGRI 2','alamat'=>'Jl. Pendidikan No. 12','telepon'=>'(021) 555-0100','kota'=>'Jakarta','nama_kepala'=>'Nama Kepala Sekolah','nip_kepala'=>'','kode_instansi'=>'SMK-PGRI2','url_aplikasi'=>''];
    try {
        global $pdo;
        $row = $pdo->query('SELECT yayasan,nama_sekolah,alamat,telepon,kota,nama_kepala,nip_kepala,kode_instansi,url_aplikasi FROM pengaturan_sekolah WHERE id=1')->fetch();
        if ($row) $settings = array_merge($settings, $row);
    } catch (PDOException $e) {
        // Skema lama tetap dapat dibuka; jalankan database/upgrade_fitur_1_5.sql untuk menambahkan pengaturan sekolah.
    }
    return $settings;
}
function application(int $id): ?array {
    global $pdo;
    $q=$pdo->prepare('SELECT p.*,u.nama,u.username,sp.nis,sp.kelas,j.nama AS nama_jenis,j.template_isi,n.nomor_lengkap,n.isi_surat,n.token_verifikasi,n.logo_file FROM pengajuan_surat p JOIN users u ON u.id=p.user_id LEFT JOIN profil_siswa sp ON sp.user_id=u.id JOIN jenis_surat j ON j.id=p.jenis_surat_id LEFT JOIN nomor_surat n ON n.pengajuan_id=p.id WHERE p.id=?');
    $q->execute([$id]); return $q->fetch() ?: null;
}
function can_view_application(array $u, array $a): bool { return $u['role'] !== 'siswa' || (int)$a['user_id'] === (int)$u['id']; }
function record_status(PDO $pdo, int $id, int $actor, string $from, string $to, string $note=''): void {
    $q=$pdo->prepare('INSERT INTO riwayat_pengajuan (pengajuan_id,user_id,status_sebelumnya,status_baru,catatan) VALUES (?,?,?,?,?)');
    $q->execute([$id,$actor,$from,$to,$note]);
}
