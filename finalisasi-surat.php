<?php
require_once __DIR__.'/../config/app.php';
$u=require_role(['tu']);

if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();
    $id=(int)($_POST['id']??0);$action=(string)($_POST['action']??'save');
    $body=trim((string)($_POST['isi_surat']??''));
    if(!in_array($action,['save','publish'],true)||$id<1||$body===''||mb_strlen($body)>12000){flash('Isi surat wajib diisi dan maksimal 12.000 karakter.','error');go('finalisasi-surat.php?id='.$id);}
    $q=$pdo->prepare('SELECT p.status,n.logo_file FROM pengajuan_surat p JOIN nomor_surat n ON n.pengajuan_id=p.id WHERE p.id=?');$q->execute([$id]);$current=$q->fetch();
    if(!$current||$current['status']!=='menunggu_finalisasi_tu'){flash('Surat ini tidak lagi menunggu finalisasi.','error');go('finalisasi-surat.php');}
    $oldLogo=$current['logo_file'];$logo=$oldLogo;$newPath=null;
    $upload=$_FILES['logo']??null;
    if($upload&&$upload['error']!==UPLOAD_ERR_NO_FILE){
        if($upload['error']!==UPLOAD_ERR_OK||$upload['size']>2*1024*1024){flash('Logo gagal diunggah. Ukuran maksimal 2 MB.','error');go('finalisasi-surat.php?id='.$id);}
        $image=@getimagesize($upload['tmp_name']);$mime=(new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
        if(!$image||$mime!=='image/jpeg'||($image['mime']??'')!=='image/jpeg'||($image['channels']??0)!==3||$image[0]>2000||$image[1]>2000){flash('Gunakan logo JPG/JPEG RGB dengan ukuran maksimal 2.000 × 2.000 piksel.','error');go('finalisasi-surat.php?id='.$id);}
        $directory=__DIR__.'/../uploads/private/logos';
        if(!is_dir($directory)&&!mkdir($directory,0750,true)&&!is_dir($directory)){flash('Folder penyimpanan logo tidak dapat disiapkan.','error');go('finalisasi-surat.php?id='.$id);}
        $logo=bin2hex(random_bytes(16)).'.jpg';$newPath=$directory.'/'.$logo;
        if(!move_uploaded_file($upload['tmp_name'],$newPath)){flash('Logo gagal disimpan. Coba kembali.','error');go('finalisasi-surat.php?id='.$id);}
    }
    try{
        $pdo->beginTransaction();
        $q=$pdo->prepare('SELECT status FROM pengajuan_surat WHERE id=? FOR UPDATE');$q->execute([$id]);
        if($q->fetchColumn()!=='menunggu_finalisasi_tu')throw new RuntimeException('Surat sudah diproses oleh petugas lain.');
        $q=$pdo->prepare('UPDATE nomor_surat SET isi_surat=?,logo_file=? WHERE pengajuan_id=?');$q->execute([$body,$logo,$id]);
        if($action==='publish'){
            $q=$pdo->prepare("UPDATE pengajuan_surat SET status='selesai' WHERE id=? AND status='menunggu_finalisasi_tu'");$q->execute([$id]);
            if($q->rowCount()!==1)throw new RuntimeException('Surat tidak dapat diterbitkan. Muat ulang halaman.');
            record_status($pdo,$id,(int)$u['id'],'menunggu_finalisasi_tu','selesai','Tata Usaha menyelesaikan pemeriksaan isi dan logo surat.');
        }
        $pdo->commit();
        if($newPath&&$oldLogo&&preg_match('/^[a-f0-9]{32}\.jpg$/',$oldLogo))@unlink(__DIR__.'/../uploads/private/logos/'.$oldLogo);
        if($action==='publish'){flash('Surat sudah diterbitkan dan dapat dicetak siswa.');go('../surat/preview.php?id='.$id);}
        flash('Perubahan isi dan logo surat berhasil disimpan.');go('finalisasi-surat.php?id='.$id);
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();if($newPath&&is_file($newPath))@unlink($newPath);flash($e instanceof RuntimeException?$e->getMessage():'Perubahan surat gagal disimpan.','error');go('finalisasi-surat.php?id='.$id);}
}

require_once __DIR__.'/../includes/layout.php';
$id=(int)($_GET['id']??0);
if($id){
    $a=application($id);
    if(!$a||$a['status']!=='menunggu_finalisasi_tu'){http_response_code(404);exit('Surat tidak ditemukan di antrean finalisasi.');}
    $body=(string)($a['isi_surat']??'');
    page_start('Finalisasi surat','finalisasi');
    ?><div class="detail-grid final-letter-grid"><section class="panel form-panel"><div class="panel-header"><div><p class="eyebrow">NOMOR SURAT</p><h2 class="mono"><?=e($a['nomor_lengkap'])?></h2><p><?=e($a['nama'])?> | <?=e($a['nama_jenis'])?></p></div><?=status_badge($a['status'])?></div><form method="post" enctype="multipart/form-data" class="form-stack form-panel-inner"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="id" value="<?=$id?>"><label>Isi surat<textarea name="isi_surat" rows="16" maxlength="12000" required><?=e($body)?></textarea><small class="field-hint">Periksa ejaan, nama, keperluan, dan isi sebelum diberikan kepada siswa.</small></label><label>Logo pada surat <input type="file" name="logo" accept=".jpg,.jpeg,image/jpeg"><small class="field-hint">Unggah JPG/JPEG RGB, maksimal 2 MB dan 2.000 × 2.000 piksel. Kosongkan jika logo tidak diganti.</small></label><div class="final-letter-current-logo"><span>Logo yang digunakan</span><?php if($a['logo_file']):?><img src="../surat/logo.php?id=<?=$id?>" alt="Logo surat saat ini"><?php else:?><img src="../assets/img/logo-surat-siswa.svg" alt="Logo sistem saat ini"><?php endif?></div><div class="form-actions"><a class="btn btn-secondary" href="../surat/preview.php?id=<?=$id?>" target="_blank" rel="noopener">Pratinjau surat</a><button class="btn btn-secondary" name="action" value="save">Simpan draf</button><button class="btn btn-primary" name="action" value="publish" onclick="return confirm('Terbitkan surat ini untuk siswa? Setelah diterbitkan, surat dapat dicetak dan tidak bisa diubah dari halaman finalisasi.')">Terbitkan ke siswa</button></div></form></section><aside class="panel final-letter-aside"><div class="panel-header"><div><h2>Periksa sebelum terbit</h2><p>Persetujuan pejabat sudah selesai.</p></div></div><ul><li>Pastikan isi sesuai tujuan surat.</li><li>Periksa ejaan nama, kelas, dan nomor surat.</li><li>Pastikan logo sekolah terlihat jelas.</li></ul><p class="note-box">Siswa belum bisa melihat atau mencetak surat sebelum tombol <strong>Terbitkan ke siswa</strong> dipilih.</p></aside></div><?php page_end();exit;
}
$rows=$pdo->query("SELECT p.id,p.kode_registrasi,p.tanggal_pengajuan,u.nama,j.nama AS nama_jenis,n.nomor_lengkap FROM pengajuan_surat p JOIN users u ON u.id=p.user_id JOIN jenis_surat j ON j.id=p.jenis_surat_id JOIN nomor_surat n ON n.pengajuan_id=p.id WHERE p.status='menunggu_finalisasi_tu' ORDER BY p.tanggal_pengajuan ASC")->fetchAll();
page_start('Finalisasi surat','finalisasi');
?><section class="panel"><div class="panel-header"><div><h2>Surat menunggu finalisasi</h2><p>Periksa dan lengkapi isi serta logo sebelum surat diberikan kepada siswa.</p></div><span class="status status-review"><?=count($rows)?> antrean</span></div><?php if(!$rows):?><div class="empty-state"><h3>Tidak ada surat untuk difinalisasi</h3><p>Surat yang disetujui pejabat akan muncul di sini.</p></div><?php else:?><div class="table-wrap"><table class="data-table"><thead><tr><th>Siswa</th><th>Jenis surat</th><th>Nomor surat</th><th>Tanggal masuk</th><th></th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><strong><?=e($r['nama'])?></strong><small class="table-sub mono"><?=e($r['kode_registrasi'])?></small></td><td><?=e($r['nama_jenis'])?></td><td class="mono"><?=e($r['nomor_lengkap'])?></td><td><?=date('d M Y',strtotime($r['tanggal_pengajuan']))?></td><td><a class="btn btn-primary btn-sm" href="finalisasi-surat.php?id=<?=$r['id']?>">Periksa surat</a></td></tr><?php endforeach?></tbody></table></div><?php endif?></section><?php page_end();
