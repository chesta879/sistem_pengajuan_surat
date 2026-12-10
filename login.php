<?php
require_once __DIR__ . '/config/app.php';
if (user()) go('index.php');
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();
    $q=$pdo->prepare('SELECT id,nama,username,password,role FROM users WHERE username=? AND aktif=1 LIMIT 1');
    $q->execute([trim((string)($_POST['username']??''))]); $row=$q->fetch();
    if ($row && password_verify((string)($_POST['password']??''),$row['password'])) {
        session_regenerate_id(true); unset($row['password']); $_SESSION['user']=$row; go('index.php');
    }
    $error='Username atau kata sandi tidak sesuai.';
}
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Masuk · Sistem Surat Siswa</title><link rel="stylesheet" href="assets/css/app.css"></head><body class="login-page">
<section class="login-aside"><div class="login-aside-content"><img class="brand-mark brand-logo" src="assets/img/logo-surat-siswa.svg" alt="Logo Surat Siswa"><p class="eyebrow">PORTAL ADMINISTRASI SEKOLAH</p><h1>Urus surat sekolah,<br><em>lebih mudah.</em></h1><p>Ajukan, pantau proses, dan dapatkan surat resmi dalam satu tempat.</p></div><p class="login-aside-foot">Alur transparan | Dokumen tersimpan aman | Siap cetak</p></section><main class="login-main"><section class="login-box"><p class="eyebrow">SELAMAT DATANG</p><h2>Masuk ke akun</h2><p>Gunakan akun yang sudah diberikan sekolah.</p><?php if($error):?><div class="alert alert-error"><?=e($error)?></div><?php endif?><form method="post" class="form-stack"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><label>Username<input name="username" autocomplete="username" required autofocus placeholder="Masukkan username"></label><label>Kata sandi<input type="password" name="password" autocomplete="current-password" required placeholder="Masukkan kata sandi"></label><button class="btn btn-primary btn-wide">Masuk</button></form><p class="login-foot">Sistem Pengajuan Surat Siswa | <?=date('Y')?></p></section></main></body></html>
