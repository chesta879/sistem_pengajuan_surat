<?php
require_once __DIR__.'/../config/app.php';
$u=require_role(['siswa','tu','pejabat'],'../login.php');
$a=application((int)($_GET['id']??0));
$previewAllowed=$a&&$a['status']==='menunggu_finalisasi_tu'&&$u['role']==='tu';
if(!$a||!can_view_application($u,$a)||($a['status']!=='selesai'&&!$previewAllowed)||!$a['nomor_lengkap']){http_response_code(403);exit('Surat belum tersedia atau Anda tidak memiliki akses.');}
$school=school_settings();
$logoSrc=!empty($a['logo_file'])?'logo.php?id='.$a['id']:'../assets/img/logo-surat-siswa.svg';
$paragraphs=preg_split('/\R\s*\R/u',trim(render_letter_body($a,$school))) ?: [];
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Surat | <?=e($a['nomor_lengkap'])?></title><link rel="stylesheet" href="../assets/css/app.css"></head><body class="letter-page"><div class="letter-toolbar"><a class="btn btn-secondary" href="../index.php">Kembali ke aplikasi</a><div><a class="btn btn-secondary" href="unduh-pdf.php?id=<?=$a['id']?>">Unduh PDF</a> <button class="btn" onclick="window.print()">Cetak surat</button></div></div>
<article class="letter-paper"><header class="letter-head"><img class="letter-logo-image" src="<?=e($logoSrc)?>" alt="Logo surat sekolah"><div><p><?=e($school['yayasan'])?></p><h2><?=e(mb_strtoupper($school['nama_sekolah']))?></h2><p><?=e($school['alamat'])?> | Telp. <?=e($school['telepon'])?></p><p><?=e($school['kota'])?></p></div><div></div></header>
<div class="letter-title"><h1><?=e(mb_strtoupper($a['nama_jenis']))?></h1><p>Nomor: <?=e($a['nomor_lengkap'])?></p></div><div class="letter-body"><p>Yang bertanda tangan di bawah ini menerangkan bahwa:</p><table class="letter-data"><tr><td>Nama</td><td>:</td><td><?=e($a['nama'])?></td></tr><tr><td>NIS</td><td>:</td><td><?=e($a['nis']??'-')?></td></tr><tr><td>Kelas</td><td>:</td><td><?=e($a['kelas']??'-')?></td></tr></table><?php foreach($paragraphs as $paragraph):?><p><?=nl2br(e(trim($paragraph)))?></p><?php endforeach?></div>
<div class="letter-end-grid"><div class="letter-verify"><img src="qr.php?id=<?=$a['id']?>" alt="QR verifikasi surat"><small>Pindai untuk memeriksa keaslian surat</small></div><div class="letter-sign"><p><?=e($school['kota'])?>, <?=date('d F Y')?><br>Kepala Sekolah</p><div class="signature-space"></div><strong><?=e($school['nama_kepala'])?></strong><?php if($school['nip_kepala']):?><p>NIP. <?=e($school['nip_kepala'])?></p><?php endif?></div></div><p class="draft-note">Dokumen ini adalah draf siap tanda tangan dan bukan tanda tangan elektronik resmi.</p></article></body></html>
