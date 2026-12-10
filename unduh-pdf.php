<?php
require_once __DIR__.'/../config/app.php';
require_once __DIR__.'/../includes/qr.php';
$u=require_role(['siswa','tu','pejabat'],'../login.php');
$a=application((int)($_GET['id']??0));
 $previewAllowed=$a&&$a['status']==='menunggu_finalisasi_tu'&&$u['role']==='tu';
if(!$a||!can_view_application($u,$a)||($a['status']!=='selesai'&&!$previewAllowed)||!$a['nomor_lengkap']){http_response_code(403);exit('Surat belum tersedia atau Anda tidak memiliki akses.');}
$school=school_settings();
$logoImage=null;
if(!empty($a['logo_file'])&&preg_match('/^[a-f0-9]{32}\.jpg$/',$a['logo_file'])){
    $logoPath=realpath(__DIR__.'/../uploads/private/logos/'.$a['logo_file']);$logoDirectory=realpath(__DIR__.'/../uploads/private/logos');
    if($logoPath&&$logoDirectory&&str_starts_with($logoPath,$logoDirectory.DIRECTORY_SEPARATOR)&&is_file($logoPath)){
        $imageInfo=@getimagesize($logoPath);
        if($imageInfo&&($imageInfo['mime']??'')==='image/jpeg'&&($imageInfo['channels']??0)===3)$logoImage=['data'=>file_get_contents($logoPath),'width'=>(int)$imageInfo[0],'height'=>(int)$imageInfo[1]];
    }
}
function pdf_normalize(string $text): string {
    $converted=@iconv('UTF-8','Windows-1252//TRANSLIT//IGNORE',$text);
    return $converted===false ? preg_replace('/[^\x20-\x7E]/','?',$text) : $converted;
}
function pdf_escape_encoded(string $text): string { return str_replace(['\\','(',')'],['\\\\','\\(','\\)'],$text); }
function pdf_text_encoded(int $x,int $y,string $text,int $size=12,string $font='F1'): string {
    return "BT /{$font} {$size} Tf 1 0 0 1 {$x} {$y} Tm (".pdf_escape_encoded($text).") Tj ET\n";
}
function pdf_text_op(int $x,int $y,string $text,int $size=12,string $font='F1'): string {
    return pdf_text_encoded($x,$y,pdf_normalize($text),$size,$font);
}
function pdf_center_op(string $text,int $y,int $size=12,string $font='F1'): string {
    $text=pdf_normalize($text);$x=max(40,(int)(306-(strlen($text)*$size*0.25)));
    return pdf_text_encoded($x,$y,$text,$size,$font);
}

$pages=[];$ops='';$y=0;$body=render_letter_body($a,$school);$qr=qr_matrix(verification_url((string)$a['token_verifikasi']));
$startPage=function(bool $continued=false) use (&$pages,&$ops,&$y,$school,$a,$logoImage): void {
    if($ops!=='')$pages[]=$ops;
    $ops='';
    if($logoImage){$scale=min(42/$logoImage['width'],42/$logoImage['height']);$width=$logoImage['width']*$scale;$height=$logoImage['height']*$scale;$x=48+(42-$width)/2;$bottom=719+(42-$height)/2;$ops.=sprintf("q %.3F 0 0 %.3F %.3F %.3F cm /Logo Do Q\n",$width,$height,$x,$bottom);}
    else{$ops.="q 0.086 0.196 0.310 rg 48 719 42 42 re f Q\n";$ops.="q 1 1 1 rg 58 726 20 27 re f Q\n";$ops.="q 0.059 0.463 0.431 rg 69 730 13 13 re f Q\n";}
    $ops.=pdf_center_op($school['yayasan'],755,10,'F1');
    $ops.=pdf_center_op(mb_strtoupper($school['nama_sekolah']),735,16,'F2');
    $ops.=pdf_center_op($school['alamat'].' | Telp. '.$school['telepon'],716,9,'F1');
    $ops.=pdf_center_op($school['kota'],701,9,'F1');
    $ops.="0.7 w 48 690 m 564 690 l S\n";
    if($continued){$ops.=pdf_center_op('SURAT (SAMBUNGAN)',658,12,'F2');$ops.=pdf_center_op('Nomor: '.$a['nomor_lengkap'],638,10,'F1');$y=610;}
    else{$y=666;}
};
$writeLine=function(string $text,int $size=12,string $font='F1',int $x=62,int $gap=18) use (&$ops,&$y,$startPage): void {
    if($y<95)$startPage(true);
    $ops.=pdf_text_op($x,$y,$text,$size,$font);$y-=$gap;
};
$writeEncodedLine=function(string $text) use (&$ops,&$y,$startPage): void {
    if($y<95)$startPage(true);
    $ops.=pdf_text_encoded(62,$y,$text,12,'F1');$y-=18;
};
$writeParagraph=function(string $text) use (&$writeEncodedLine,&$writeLine): void {
    $normalized=pdf_normalize($text);
    foreach(explode("\n",wordwrap($normalized,88,"\n",true)) as $line)$writeEncodedLine($line);
    $writeLine('',12,'F1',62,8);
};

$startPage(false);
$ops.=pdf_center_op(mb_strtoupper($a['nama_jenis']),655,13,'F2');
$ops.="0.5 w 170 650 m 442 650 l S\n";
$ops.=pdf_center_op('Nomor: '.$a['nomor_lengkap'],632,11,'F1');
$y=594;
$writeLine('Yang bertanda tangan di bawah ini menerangkan bahwa:',12,'F1');
$writeLine('Nama  : '.$a['nama'],12,'F1',110,22);
$writeLine('NIS     : '.($a['nis']??'-'),12,'F1',110,22);
$writeLine('Kelas : '.($a['kelas']??'-'),12,'F1',110,28);
foreach(preg_split('/\R\s*\R/u',trim($body)) ?: [] as $paragraph)$writeParagraph(trim($paragraph));
if($y<225)$startPage(true);
$ops.=pdf_text_op(360,$y-12,$school['kota'].', '.date('d F Y'),11,'F1');
$ops.=pdf_text_op(360,$y-32,'Kepala Sekolah',11,'F1');
$ops.=pdf_text_op(360,$y-112,$school['nama_kepala'],11,'F2');
if($school['nip_kepala']!=='')$ops.=pdf_text_op(360,$y-130,'NIP. '.$school['nip_kepala'],10,'F1');
$ops.="q 1 1 1 rg 48 61 90 90 re f Q\nq 0.086 0.196 0.310 rg\n";
foreach($qr as $qy=>$row)foreach($row as $qx=>$dark)if($dark)$ops.=sprintf("%.2F %.2F 2 2 re f\n",48+($qx+4)*2,61+($qy+4)*2);
$ops.="Q\n";
$ops.=pdf_text_op(48,155,'Pindai untuk memeriksa keaslian surat',8,'F1');
$ops.="0.5 w 48 45 m 564 45 l S\n";
$ops.=pdf_center_op('Draf siap tanda tangan - bukan tanda tangan elektronik resmi',29,8,'F1');
$pages[]=$ops;

$objects=[];$objects[1]='<< /Type /Catalog /Pages 2 0 R >>';
$kidIds=[];$next=5;$logoObjectId=$logoImage?$next+(count($pages)*2):null;
foreach($pages as $pageOps){
    $pageId=$next++;$contentId=$next++;$kidIds[]=$pageId.' 0 R';
    $resources=' /Font << /F1 3 0 R /F2 4 0 R >>';
    if($logoObjectId)$resources.=' /XObject << /Logo '.$logoObjectId.' 0 R >>';
    $objects[$pageId]='<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources <<'.$resources.' >> /Contents '.$contentId.' 0 R >>';
    $objects[$contentId]='<< /Length '.strlen($pageOps).">>\nstream\n".$pageOps."endstream";
}
$logoObjectId=$logoImage?$next:null;
if($logoImage)$objects[$logoObjectId]='<< /Type /XObject /Subtype /Image /Width '.$logoImage['width'].' /Height '.$logoImage['height'].' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length '.strlen($logoImage['data']).">>\nstream\n".$logoImage['data']."\nendstream";$objects[2]='<< /Type /Pages /Kids ['.implode(' ',$kidIds).'] /Count '.count($pages).' >>';
$objects[3]='<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
$objects[4]='<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
ksort($objects);$pdf="%PDF-1.4\n";$offsets=[0];$max=max(array_keys($objects));
for($i=1;$i<=$max;$i++){$offsets[$i]=strlen($pdf);$pdf.=$i." 0 obj\n".($objects[$i]??'null')."\nendobj\n";}
$xref=strlen($pdf);$pdf.="xref\n0 ".($max+1)."\n0000000000 65535 f \n";for($i=1;$i<=$max;$i++)$pdf.=sprintf("%010d 00000 n \n",$offsets[$i]);$pdf.="trailer\n<< /Size ".($max+1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
header('Content-Type: application/pdf');header('Content-Length: '.strlen($pdf));header('Content-Disposition: attachment; filename="surat-'.preg_replace('/[^A-Za-z0-9-]/','-',(string)$a['kode_registrasi']).'.pdf"');header('X-Content-Type-Options: nosniff');echo $pdf;
