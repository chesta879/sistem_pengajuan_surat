<?php
require_once __DIR__.'/../config/app.php';
$token=strtolower(trim((string)($_GET['cek']??$_GET['token']??'')));
$valid=false;$letter=null;
if(preg_match('/^[a-f0-9]{32}$/',$token)){
    $q=$pdo->prepare('SELECT n.nomor_lengkap,n.dibuat_pada,p.kode_registrasi,u.nama,j.nama AS nama_jenis FROM nomor_surat n JOIN pengajuan_surat p ON p.id=n.pengajuan_id JOIN users u ON u.id=p.user_id JOIN jenis_surat j ON j.id=p.jenis_surat_id WHERE n.token_verifikasi=? AND p.status="selesai" LIMIT 1');
    $q->execute([$token]);$letter=$q->fetch()?:null;$valid=$letter!==null;
}
$school=school_settings();
$script=str_replace('\\','/',(string)($_SERVER['SCRIPT_NAME']??'/index.php'));
$appPath=basename($script)==='index.php'?dirname($script):dirname(dirname($script));
if($appPath==='/')$appPath='';
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Verifikasi surat | <?=e($school['nama_sekolah'])?></title><link rel="stylesheet" href="<?=e($appPath)?>/assets/css/app.css"></head><body class="app-page verification-page"><main class="verification-card"><img src="<?=e($appPath)?>/assets/img/logo-surat-siswa.svg" alt="Logo Surat Siswa"><p class="eyebrow">PEMERIKSAAN DOKUMEN</p><?php if($valid):?><div class="verification-status valid">Surat terdaftar</div><h1>Data surat cocok dengan arsip sekolah.</h1><dl><div><dt>Nomor surat</dt><dd class="mono"><?=e($letter['nomor_lengkap'])?></dd></div><div><dt>Jenis surat</dt><dd><?=e($letter['nama_jenis'])?></dd></div><div><dt>Nama siswa</dt><dd><?=e($letter['nama'])?></dd></div><div><dt>Tanggal diterbitkan</dt><dd><?=date('d F Y',strtotime($letter['dibuat_pada']))?></dd></div><div><dt>Sekolah</dt><dd><?=e($school['nama_sekolah'])?></dd></div></dl><p class="verification-help">Pemeriksaan ini memastikan nomor surat tercatat di sistem sekolah.</p><?php else:?><div class="verification-status invalid">Surat tidak ditemukan</div><h1>Data surat ini tidak cocok dengan arsip sekolah.</h1><p>Pastikan kode QR terlihat jelas atau hubungi Tata Usaha sekolah.</p><?php endif?></main></body></html>
