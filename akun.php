<?php
require_once __DIR__.'/config/app.php';
$u=require_role(['siswa','tu','pejabat'],'login.php');
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();
    $username=trim((string)($_POST['username']??''));
    $old=(string)($_POST['password_lama']??'');
    $new=(string)($_POST['password_baru']??'');
    $confirm=(string)($_POST['konfirmasi']??'');
    $q=$pdo->prepare('SELECT username,password FROM users WHERE id=?');$q->execute([$u['id']]);$current=$q->fetch();
    if(!$current||!password_verify($old,(string)$current['password']))$error='Kata sandi saat ini tidak benar.';
    elseif(!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/',$username))$error='Username harus 3–50 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.';
    elseif($new!==''&&strlen($new)<8)$error='Kata sandi baru minimal 8 karakter.';
    elseif($new!==$confirm)$error='Konfirmasi kata sandi baru belum sama.';
    elseif($new!==''&&password_verify($new,(string)$current['password']))$error='Gunakan kata sandi yang berbeda dari kata sandi saat ini.';
    elseif($username===$current['username']&&$new==='')$error='Tidak ada perubahan yang perlu disimpan.';
    else{
        try{
            $hash=$new!==''?password_hash($new,PASSWORD_DEFAULT):(string)$current['password'];
            $q=$pdo->prepare('UPDATE users SET username=?,password=? WHERE id=?');$q->execute([$username,$hash,$u['id']]);
            $_SESSION['user']['username']=$username;session_regenerate_id(true);
            flash($username!==$current['username']&&$new!==''?'Username dan kata sandi berhasil diperbarui.':($username!==$current['username']?'Username berhasil diperbarui.':'Kata sandi berhasil diperbarui.'));
            go('akun.php');
        }catch(PDOException $e){
            if($e->getCode()==='23000')$error='Username tersebut sudah digunakan. Pilih username lain.';
            else $error='Perubahan akun gagal disimpan. Coba kembali.';
        }
    }
}
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Akun saya | Surat Siswa</title><link rel="stylesheet" href="assets/css/app.css"></head><body class="login-page"><section class="login-aside"><div class="login-aside-content"><img class="brand-mark brand-logo" src="assets/img/logo-surat-siswa.svg" alt="Logo Surat Siswa"><p class="eyebrow">PENGATURAN AKUN</p><h1>Jaga akunmu<br><em>tetap aman.</em></h1><p>Perbarui username dan kata sandi akunmu.</p></div><p class="login-aside-foot">Sistem Pengajuan Surat Siswa</p></section><main class="login-main"><section class="login-box"><p class="eyebrow"><?=e($u['nama'])?></p><h2>Pengaturan akun</h2><p>Masukkan kata sandi saat ini untuk menyimpan perubahan.</p><?php if($error):?><div class="alert alert-error" role="alert"><?=e($error)?></div><?php endif?><?php if($m=$_SESSION['flash']??null):unset($_SESSION['flash']);?><div class="alert" role="status"><?=e($m[0])?></div><?php endif?><form method="post" class="form-stack"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><label>Username<input name="username" required minlength="3" maxlength="50" pattern="[a-zA-Z0-9_.-]{3,50}" autocomplete="username" value="<?=e($_POST['username']??$u['username']??'')?>"></label><label>Kata sandi saat ini<input type="password" name="password_lama" required autocomplete="current-password"></label><p class="field-hint">Untuk mengganti username saja, biarkan kolom kata sandi baru kosong.</p><label>Kata sandi baru <span class="field-hint">(opsional, minimal 8 karakter)</span><input type="password" name="password_baru" minlength="8" autocomplete="new-password"></label><label>Ulangi kata sandi baru<input type="password" name="konfirmasi" minlength="8" autocomplete="new-password"></label><button class="btn btn-primary btn-wide">Simpan perubahan akun</button></form><p class="login-foot"><a class="text-link" href="index.php">Kembali ke aplikasi</a></p></section></main></body></html>
