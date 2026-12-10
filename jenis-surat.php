<?php
require_once __DIR__.'/../config/app.php';
require_role(['tu']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $action = (string)($_POST['action'] ?? 'save');

    if ($action === 'delete') {
        try {
            $pdo->beginTransaction();
            $q = $pdo->prepare('SELECT id FROM jenis_surat WHERE id=? FOR UPDATE');
            $q->execute([$id]);
            if (!$q->fetch()) {
                throw new RuntimeException('Jenis surat tidak ditemukan.');
            }
            $q = $pdo->prepare('SELECT COUNT(*) FROM pengajuan_surat WHERE jenis_surat_id=?');
            $q->execute([$id]);
            if ((int)$q->fetchColumn() > 0) {
                $q = $pdo->prepare('UPDATE jenis_surat SET aktif=0 WHERE id=?');
                $q->execute([$id]);
                $pdo->commit();
                flash('Jenis surat sudah pernah dipakai, jadi dinonaktifkan agar riwayat pengajuan tetap tersimpan.');
            } else {
                $q = $pdo->prepare('DELETE FROM jenis_surat WHERE id=?');
                $q->execute([$id]);
                $pdo->commit();
                flash('Jenis surat berhasil dihapus.');
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash($e instanceof RuntimeException ? $e->getMessage() : 'Jenis surat gagal dihapus. Coba kembali.', 'error');
        }
        go('jenis-surat.php');
    }

    $name = trim((string)($_POST['nama'] ?? ''));
    $code = trim((string)($_POST['kode_klasifikasi'] ?? ''));
    $desc = trim((string)($_POST['deskripsi'] ?? ''));
    $template = trim((string)($_POST['template_isi'] ?? ''));

    if (mb_strlen($name) < 4 || mb_strlen($name) > 100 || !preg_match('/^[0-9.]{1,20}$/', $code) || mb_strlen($template) > 6000) {
        flash('Nama, kode klasifikasi, atau format surat belum valid. Format maksimal 6.000 karakter.', 'error');
        go($id ? 'jenis-surat.php?edit='.$id : 'jenis-surat.php');
    }

    try {
        if ($id > 0) {
            $q = $pdo->prepare('UPDATE jenis_surat SET nama=?, kode_klasifikasi=?, deskripsi=?, template_isi=? WHERE id=?');
            $q->execute([$name, $code, $desc ?: null, $template ?: null, $id]);
            flash('Perubahan jenis surat dan format surat berhasil disimpan.');
        } else {
            $q = $pdo->prepare('INSERT INTO jenis_surat (nama,kode_klasifikasi,deskripsi,template_isi) VALUES (?,?,?,?)');
            $q->execute([$name, $code, $desc ?: null, $template ?: null]);
            flash('Jenis surat berhasil ditambahkan.');
        }
    } catch (PDOException $e) {
        flash('Nama jenis surat sudah digunakan. Pilih nama yang berbeda.', 'error');
        go($id ? 'jenis-surat.php?edit='.$id : 'jenis-surat.php');
    }
    go('jenis-surat.php');
}

$editId = (int)($_GET['edit'] ?? 0);
$editing = null;
if ($editId > 0) {
    $q = $pdo->prepare('SELECT * FROM jenis_surat WHERE id=?');
    $q->execute([$editId]);
    $editing = $q->fetch() ?: null;
}
$rows = $pdo->query('SELECT * FROM jenis_surat ORDER BY aktif DESC,nama')->fetchAll();
require_once __DIR__.'/../includes/layout.php';
page_start('Jenis surat', 'jenis');
?>
<div class="detail-grid type-admin-grid">
    <section class="panel form-panel">
        <div class="panel-header"><div>
            <h2><?=$editing ? 'Edit jenis surat' : 'Tambah jenis surat'?></h2>
            <p><?=$editing ? 'Ubah nama, kode, deskripsi, dan isi surat yang akan diterbitkan.' : 'Jenis aktif akan muncul di formulir siswa.'?></p>
        </div></div>
        <form method="post" class="form-stack form-panel-inner">
            <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
            <input type="hidden" name="id" value="<?=e($editing['id'] ?? '')?>">
            <label>Nama surat<input name="nama" required maxlength="100" value="<?=e($editing['nama'] ?? '')?>" placeholder="Contoh: Surat Keterangan Aktif"></label>
            <label>Kode klasifikasi<input name="kode_klasifikasi" value="<?=e($editing['kode_klasifikasi'] ?? '421.3')?>" required maxlength="20"></label>
            <label>Deskripsi<textarea name="deskripsi" rows="4" placeholder="Jelaskan kegunaan surat ini."><?=e($editing['deskripsi'] ?? '')?></textarea></label>
            <label>Isi surat<textarea name="template_isi" rows="9" maxlength="6000" placeholder="Tulis isi surat. Gunakan {nama}, {nis}, {kelas}, {nama_sekolah}, {keperluan}, dan {tanggal} untuk mengisi data otomatis."><?=e($editing['template_isi'] ?? default_letter_template($editing['nama'] ?? $name ?? 'Surat Keterangan'))?></textarea><small class="field-hint">Isi ini menjadi draf surat dan disimpan sebagai salinan saat pejabat menyetujui. Placeholder: {nama}, {nis}, {kelas}, {nama_sekolah}, {keperluan}, {tanggal}.</small></label>
            <div class="form-actions">
                <?php if($editing):?><a class="btn btn-secondary" href="jenis-surat.php">Batal</a><?php endif?>
                <button class="btn btn-primary"><?=$editing ? 'Simpan perubahan' : 'Tambah jenis surat'?></button>
            </div>
        </form>
    </section>
    <section class="panel">
        <div class="panel-header"><div><h2>Jenis surat tersedia</h2><p><?=count($rows)?> jenis surat.</p></div></div>
        <div class="table-wrap"><table class="data-table">
            <thead><tr><th>Nama surat</th><th>Klasifikasi</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody><?php foreach($rows as $r):?>
                <tr>
                    <td class="type-name"><strong><?=e($r['nama'])?></strong><small class="table-sub"><?=e($r['deskripsi'] ?? '')?></small></td>
                    <td class="mono"><?=e($r['kode_klasifikasi'])?></td>
                    <td><?=$r['aktif'] ? 'Aktif' : 'Nonaktif'?></td>
                    <td class="type-actions">
                        <a class="btn btn-secondary btn-sm" href="jenis-surat.php?edit=<?=$r['id']?>">Edit</a>
                        <form method="post" onsubmit="return confirm('Hapus jenis surat ini? Jika sudah dipakai, jenis surat akan dinonaktifkan agar riwayat tetap tersimpan.')">
                            <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
                            <input type="hidden" name="id" value="<?=$r['id']?>">
                            <input type="hidden" name="action" value="delete">
                            <button class="btn btn-danger btn-sm">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach?></tbody>
        </table></div>
    </section>
</div>
<?php page_end();
