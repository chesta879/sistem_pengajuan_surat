<?php
require_once __DIR__.'/../config/app.php';require_role(['tu']);require_once __DIR__.'/../includes/layout.php';
$year=(int)($_GET['tahun']??date('Y'));if($year<2000||$year>2100)$year=(int)date('Y');
$type=(int)($_GET['jenis']??0);$status=(string)($_GET['status']??'');$term=trim((string)($_GET['q']??''));
$allowedStatuses=['menunggu_tu','perlu_perbaikan','menunggu_pejabat','menunggu_finalisasi_tu','selesai','ditolak'];if(!in_array($status,$allowedStatuses,true))$status='';
$types=$pdo->query('SELECT id,nama FROM jenis_surat ORDER BY nama')->fetchAll();
$sql='SELECT p.*,u.nama,j.nama nama_jenis,n.nomor_lengkap FROM pengajuan_surat p JOIN users u ON u.id=p.user_id JOIN jenis_surat j ON j.id=p.jenis_surat_id LEFT JOIN nomor_surat n ON n.pengajuan_id=p.id WHERE YEAR(p.tanggal_pengajuan)=?';$args=[$year];
if($type){$sql.=' AND p.jenis_surat_id=?';$args[]=$type;}
if($status!==''){$sql.=' AND p.status=?';$args[]=$status;}
if($term!==''){$sql.=' AND (u.nama LIKE ? OR p.kode_registrasi LIKE ? OR n.nomor_lengkap LIKE ?)';array_push($args,"%$term%","%$term%","%$term%");}
$sql.=' ORDER BY p.tanggal_pengajuan DESC';$q=$pdo->prepare($sql);$q->execute($args);$rows=$q->fetchAll();
page_start('Laporan surat','laporan');
?>
<section class="panel">
 <form class="filter-bar" method="get">
  <label>Tahun<input type="number" name="tahun" value="<?=$year?>" min="2000" max="2100"></label>
  <label>Jenis surat<select name="jenis"><option value="0">Semua jenis</option><?php foreach($types as $t):?><option value="<?=$t['id']?>" <?=$type===(int)$t['id']?'selected':''?>><?=e($t['nama'])?></option><?php endforeach?></select></label>
  <label>Status<select name="status"><option value="">Semua status</option><?php foreach($allowedStatuses as $s):?><option value="<?=$s?>" <?=$status===$s?'selected':''?>><?=e(status_label($s))?></option><?php endforeach?></select></label>
  <label class="filter-search">Cari<input name="q" value="<?=e($term)?>" placeholder="Nama, registrasi, atau nomor surat"></label>
  <button class="btn btn-secondary">Terapkan filter</button><button class="btn btn-primary" type="button" onclick="window.print()">Cetak laporan</button>
 </form>
 <div class="table-wrap"><table class="data-table"><thead><tr><th>Registrasi</th><th>Siswa</th><th>Jenis surat</th><th>Tanggal pengajuan</th><th>Status</th><th>Nomor resmi</th></tr></thead><tbody>
 <?php foreach($rows as $r):?><tr><td class="mono"><?=e($r['kode_registrasi'])?></td><td><?=e($r['nama'])?></td><td><?=e($r['nama_jenis'])?></td><td><?=date('d M Y',strtotime($r['tanggal_pengajuan']))?></td><td><?=status_badge($r['status'])?></td><td class="mono"><?=e($r['nomor_lengkap']??'—')?></td></tr><?php endforeach?>
 </tbody></table><?php if(!$rows):?><div class="empty-state"><p>Tidak ada catatan yang sesuai dengan filter.</p></div><?php endif?></div>
 <p class="field-hint">Menampilkan <?=count($rows)?> catatan untuk tahun <?=$year?>.</p>
</section>
<?php page_end();
