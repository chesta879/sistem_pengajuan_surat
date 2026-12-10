<?php
require_once __DIR__.'/../config/app.php';
$u=require_role(['siswa','tu','pejabat'],'../login.php');
$a=application((int)($_GET['id']??0));
$previewAllowed=$a&&$a['status']==='menunggu_finalisasi_tu'&&$u['role']==='tu';
if(!$a||!can_view_application($u,$a)||($a['status']!=='selesai'&&!$previewAllowed)||empty($a['logo_file'])||!preg_match('/^[a-f0-9]{32}\.jpg$/',$a['logo_file'])){http_response_code(404);exit;}
$path=realpath(__DIR__.'/../uploads/private/logos/'.$a['logo_file']);
$base=realpath(__DIR__.'/../uploads/private/logos');
if(!$path||!$base||!str_starts_with($path,$base.DIRECTORY_SEPARATOR)||!is_file($path)){http_response_code(404);exit;}
header('Content-Type: image/jpeg');header('Content-Length: '.filesize($path));header('Cache-Control: private, max-age=300');header('X-Content-Type-Options: nosniff');readfile($path);
