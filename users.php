<?php
require_once __DIR__.'/../config/app.php';
$actor=require_role(['tu']);

if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();
    $id=(int)($_POST['id']??0);
    $action=(string)($_POST['action']??'save');
    if(in_array($action,['activate','deactivate'],true)){
        if($id===(int)$actor['id']){flash('Akun yang sedang digunakan tidak dapat dinonaktifkan.','error');go('users.php');}
        try{
            $pdo->beginTransaction();
            $q=$pdo->prepare('SELECT role,aktif FROM users WHERE id=? FOR UPDATE');$q->execute([$id]);$target=$q->fetch();
            if(!$target)throw new RuntimeException('Akun tidak ditemukan.');
            if($action==='deactivate'&&in_array($target['role'],['tu','pejabat'],true)){
                $q=$pdo->prepare('SELECT COUNT(*) FROM users WHERE role=? AND aktif=1');$q->execute([$target['role']]);
                if((int)$q->fetchColumn()<=1)throw new RuntimeException('Akun aktif terakhir untuk peran ini tidak dapat dinonaktifkan.');
            }
            $q=$pdo->prepare('UPDATE users SET aktif=? WHERE id=?');$q->execute([$action==='activate'?1:0,$id]);
            $pdo->commit();flash($action==='activate'?'Akun berhasil diaktifkan.':'Akun dinonaktifkan.');
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();flash($e instanceof RuntimeException?$e->getMessage():'Status akun gagal diubah.','error');}
        go('users.php');
    }

    $name=trim((string)($_POST['nama']??''));$username=trim((string)($_POST['username']??''));
    $password=(string)($_POST['password']??'');$role=(string)($_POST['role']??'');
    $nis=trim((string)($_POST['nis']??''));$kelas=trim((string)($_POST['kelas']??''));
    if(mb_strlen($name)<2||mb_strlen($name)>100||!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/',$username)||!in_array($role,['siswa','tu','pejabat'],true)||($id===0&&mb_strlen($password)<8)||($password!==''&&mb_strlen($password)<8)||($role==='siswa'&&($nis===''||$kelas===''))){
        flash('Periksa kembali data. Username 3–50 karakter, kata sandi minimal 8 karakter, dan akun siswa wajib memiliki NIS serta kelas.','error');
        go($id?'users.php?edit='.$id:'users.php');
    }
    if($id===(int)$actor['id']&&$role!==$actor['role']){flash('Peran akun yang sedang digunakan tidak dapat diubah.','error');go('users.php?edit='.$id);}
    try{
        $pdo->beginTransaction();
        if($id){
            $q=$pdo->prepare('SELECT role FROM users WHERE id=? FOR UPDATE');$q->execute([$id]);$oldRole=$q->fetchColumn();
            if(!$oldRole)throw new RuntimeException('Akun tidak ditemukan.');
            if($id===(int)$actor['id']&&$role!==$oldRole)throw new RuntimeException('Peran akun sendiri tidak dapat diubah.');
            if($role!==$oldRole){$q=$pdo->prepare('SELECT COUNT(*) FROM pengajuan_surat WHERE user_id=?');$q->execute([$id]);if((int)$q->fetchColumn()>0)throw new RuntimeException('Peran akun dengan riwayat pengajuan tidak dapat diubah agar data surat lama tetap benar.');}
            if($password!==''){$q=$pdo->prepare('UPDATE users SET nama=?,username=?,password=?,role=? WHERE id=?');$q->execute([$name,$username,password_hash($password,PASSWORD_DEFAULT),$role,$id]);}
            else{$q=$pdo->prepare('UPDATE users SET nama=?,username=?,role=? WHERE id=?');$q->execute([$name,$username,$role,$id]);}
            if($role==='siswa'){$q=$pdo->prepare('SELECT user_id FROM profil_siswa WHERE nis=? AND user_id<>?');$q->execute([$nis,$id]);if($q->fetch())throw new RuntimeException('NIS tersebut sudah terdaftar pada akun lain.');$q=$pdo->prepare('SELECT user_id FROM profil_siswa WHERE user_id=?');$q->execute([$id]);if($q->fetch()){$q=$pdo->prepare('UPDATE profil_siswa SET nis=?,kelas=? WHERE user_id=?');$q->execute([$nis,$kelas,$id]);}else{$q=$pdo->prepare('INSERT INTO profil_siswa (user_id,nis,kelas) VALUES (?,?,?)');$q->execute([$id,$nis,$kelas]);}}
            else{$pdo->prepare('DELETE FROM profil_siswa WHERE user_id=?')->execute([$id]);}
            flash('Perubahan akun berhasil disimpan.');
        }else{
            $q=$pdo->prepare('INSERT INTO users (nama,username,password,role) VALUES (?,?,?,?)');$q->execute([$name,$username,password_hash($password,PASSWORD_DEFAULT),$role]);$new=(int)$pdo->lastInsertId();
            if($role==='siswa')$pdo->prepare('INSERT INTO profil_siswa (user_id,nis,kelas) VALUES (?,?,?)')->execute([$new,$nis,$kelas]);
            flash('Akun pengguna berhasil dibuat.');
        }
        $pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();flash($e instanceof RuntimeException?$e->getMessage():'Username atau NIS sudah digunakan.','error');go($id?'users.php?edit='.$id:'users.php');}
    go('users.php');
}

$editId=(int)($_GET['edit']??0);$editing=null;
if($editId){$q=$pdo->prepare('SELECT u.*,p.nis,p.kelas FROM users u LEFT JOIN profil_siswa p ON p.user_id=u.id WHERE u.id=?');$q->execute([$editId]);$editing=$q->fetch()?:null;if(!$editing){flash('Akun tidak ditemukan.','error');go('users.php');}}
$rows=$pdo->query('SELECT u.id,u.nama,u.username,u.role,u.aktif,p.nis,p.kelas FROM users u LEFT JOIN profil_siswa p ON p.user_id=u.id ORDER BY u.role,u.nama')->fetchAll();
require_once __DIR__.'/../includes/layout.php';page_start('Kelola pengguna','users');
?>
<div class="detail-grid type-admin-grid">
 <section class="panel form-panel">
  <div class="panel-header"><div><h2><?=$editing?'Edit akun pengguna':'Tambah akun'?></h2><p><?=$editing?'Perbarui profil, hak akses, atau atur ulang kata sandi.':'Buat akun siswa atau petugas sekolah.'?></p></div></div>
  <form method="post" class="form-stack form-panel-inner">
   <input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="id" value="<?=e($editing['id']??'')?>">
   <label>Nama lengkap<input name="nama" required maxlength="100" value="<?=e($editing['nama']??'')?>"></label>
   <label>Username<input name="username" required minlength="3" maxlength="50" value="<?=e($editing['username']??'')?>"></label>
   <label><?=$editing?'Kata sandi baru (opsional)':'Kata sandi awal'?><input type="password" name="password" <?=$editing?'':'required'?> minlength="8" autocomplete="new-password" placeholder="<?=$editing?'Kosongkan jika tidak diubah':''?>"></label>
   <label>Hak akses<select name="role" id="user-role"><option value="siswa" <?=($editing['role']??'siswa')==='siswa'?'selected':''?>>Siswa</option><option value="tu" <?=($editing['role']??'')==='tu'?'selected':''?>>Staf TU</option><option value="pejabat" <?=($editing['role']??'')==='pejabat'?'selected':''?>>Pejabat</option></select></label>
   <div id="student-fields"><label>NIS<input name="nis" maxlength="30" value="<?=e($editing['nis']??'')?>"></label><label>Kelas<input name="kelas" maxlength="40" value="<?=e($editing['kelas']??'')?>"></label></div>
   <div class="form-actions"><?php if($editing):?><a class="btn btn-secondary" href="users.php">Batal</a><?php endif?><button class="btn btn-primary"><?=$editing?'Simpan perubahan':'Simpan pengguna'?></button></div>
  </form>
 </section>
 <section class="panel"><div class="panel-header"><div><h2>Daftar akun</h2><p><?=count($rows)?> pengguna terdaftar.</p></div></div><div class="table-wrap"><table class="data-table"><thead><tr><th>Nama</th><th>Username</th><th>Peran</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
 <?php foreach($rows as $r):?><tr><td><strong><?=e($r['nama'])?></strong><?php if($r['nis']):?><small class="table-sub"><?=e($r['nis'].' · '.$r['kelas'])?></small><?php endif?></td><td class="mono"><?=e($r['username'])?></td><td><?=e(strtoupper($r['role']))?></td><td><?=$r['aktif']?'Aktif':'Nonaktif'?></td><td class="type-actions"><a class="btn btn-secondary btn-sm" href="users.php?edit=<?=$r['id']?>">Edit</a><?php if((int)$r['id']!==(int)$actor['id']):?><form method="post" onsubmit="return confirm('<?=$r['aktif']?'Nonaktifkan':'Aktifkan'?> akun ini?')"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="id" value="<?=$r['id']?>"><input type="hidden" name="action" value="<?=$r['aktif']?'deactivate':'activate'?>"><button class="btn <?=$r['aktif']?'btn-danger':'btn-primary'?> btn-sm"><?=$r['aktif']?'Nonaktifkan':'Aktifkan'?></button></form><?php endif?></td></tr><?php endforeach?>
 </tbody></table></div></section>
</div>
<script>document.getElementById('user-role').addEventListener('change',e=>document.getElementById('student-fields').hidden=e.target.value!=='siswa');document.getElementById('student-fields').hidden=document.getElementById('user-role').value!=='siswa';</script>
<?php page_end();
