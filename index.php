<?php
require_once __DIR__ . '/config/app.php';
if (isset($_GET['cek'])) {
    require __DIR__ . '/surat/verifikasi.php';
    exit;
}
if (!user()) go('login.php');
go(match(user()['role']) {'siswa'=>'siswa/dashboard.php','tu'=>'tu/dashboard.php','pejabat'=>'pejabat/dashboard.php',default=>'login.php'});
