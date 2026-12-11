<?php
require_once __DIR__.'/koneksi.php';
require_once __DIR__.'/fungsi.php';
ini_set('session.use_strict_mode','1');
session_name('KEDAI_YETTYNYS_14');
session_set_cookie_params(['lifetime'=>0,'path'=>rtrim(dirname($_SERVER['SCRIPT_NAME']??'/pertemuan14/index.php'),'/').'/','secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off','httponly'=>true,'samesite'=>'Lax']);
session_start();
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
$page=is_string($_GET['page']??null)?$_GET['page']:'dashboard';
$action=is_string($_POST['action']??null)?$_POST['action']:'';
$user=$_SESSION['user']??null;
if ($user) {
    $fresh=fetch_one($pdo,'SELECT id,nama,username,role FROM users WHERE id=? AND aktif=1',[$user['id']]);
    if (!$fresh) { unset($_SESSION['user']); $user=null; } else { $_SESSION['user']=$user=$fresh; }
}
if ($_SERVER['REQUEST_METHOD']==='POST') {
    check_csrf();
    if ($action==='login') {
        if ($user) redirect('dashboard');
        $attempts=$_SESSION['login_attempts']??0;
        if ($attempts>=5 && time()-($_SESSION['login_time']??0)<60) { flash('Terlalu banyak percobaan. Coba lagi setelah satu menit.','error'); redirect('login'); }
        if(time()-($_SESSION['login_time']??0)>=60) $_SESSION['login_attempts']=0;
        $name=is_string($_POST['username']??null)?trim($_POST['username']):'';
        $pass=is_string($_POST['password']??null)?$_POST['password']:'';
        $row=fetch_one($pdo,'SELECT id,nama,username,role,password_hash FROM users WHERE username=? AND aktif=1',[$name]);
        if (!$row || !password_verify($pass,$row['password_hash'])) { $_SESSION['login_attempts']=($_SESSION['login_attempts']??0)+1; $_SESSION['login_time']=time(); flash('Username atau password salah.','error'); redirect('login'); }
        session_regenerate_id(true); unset($row['password_hash']); $_SESSION['user']=$row; unset($_SESSION['csrf'],$_SESSION['login_attempts'],$_SESSION['login_time']); redirect('dashboard');
    }
    if (!$user) redirect('login');
    if ($action==='logout') { $_SESSION=[]; session_regenerate_id(true); redirect('login'); }
    $back=match($action){'menu_save','menu_delete','menu_restore'=>'menu','sale'=>'kasir','password'=>'akun',default=>'dashboard'};
    try {
        switch($action) {
            case 'menu_save':
                require_role(['admin']);
                $id=get_int($_POST['id']??0,0,2147483647);
                $name=get_text($_POST['nama_menu']??null,100,'Nama menu');
                $category=$_POST['kategori']??'';
                if(!in_array($category,['Kopi','Non-Kopi','Makanan'],true)) throw new DomainException('Kategori tidak valid.');
                $price=get_int($_POST['harga']??null,1,10000000); $stock=get_int($_POST['stok']??null,0,1000000); $img=menu_image();
                if ($id) {
                    if(!fetch_one($pdo,'SELECT id FROM menus WHERE id=?',[$id])) throw new DomainException('Menu tidak ditemukan.');
                    if($img) $pdo->prepare('UPDATE menus SET nama_menu=?,kategori=?,harga=?,stok=?,gambar_mime=?,gambar_data=? WHERE id=?')->execute([$name,$category,$price,$stock,$img[0],$img[1],$id]);
                    else $pdo->prepare('UPDATE menus SET nama_menu=?,kategori=?,harga=?,stok=? WHERE id=?')->execute([$name,$category,$price,$stock,$id]);
                } else $pdo->prepare('INSERT INTO menus (nama_menu,kategori,harga,stok,gambar_mime,gambar_data) VALUES (?,?,?,?,?,?)')->execute([$name,$category,$price,$stock,$img[0]??null,$img[1]??null]);
                flash('Menu berhasil disimpan.'); redirect('menu');
            case 'menu_delete':
            case 'menu_restore':
                require_role(['admin']); $id=get_int($_POST['id']??null,1,2147483647);
                // Arsipkan agar semua nota lama tetap memiliki relasi yang sah.
                $pdo->prepare('UPDATE menus SET aktif=? WHERE id=?')->execute([$action==='menu_restore'?1:0,$id]);
                flash($action==='menu_restore'?'Menu diaktifkan kembali.':'Menu dihapus dari daftar aktif. Riwayat nota tetap tersimpan.'); redirect('menu');
            case 'sale':
                require_role(['kasir']); $id=save_sale($pdo,$user); flash('Transaksi berhasil. Stok telah diperbarui.'); redirect('nota',['id'=>$id]);
            case 'password':
                $old=$_POST['password_lama']??''; $new=$_POST['password_baru']??''; $confirm=$_POST['konfirmasi']??'';
                $row=fetch_one($pdo,'SELECT password_hash FROM users WHERE id=?',[$user['id']]);
                if(!is_string($old)||!$row||!password_verify($old,$row['password_hash'])) throw new DomainException('Password lama tidak sesuai.');
                if(!is_string($new)||strlen($new)<10||strlen($new)>72||$new!==$confirm) throw new DomainException('Password baru harus 10–72 byte dan konfirmasi harus sama.');
                $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($new,PASSWORD_DEFAULT),$user['id']]); session_regenerate_id(true); unset($_SESSION['csrf']); flash('Password berhasil diganti.'); redirect('akun');
            default: http_response_code(400); exit('Tindakan tidak dikenal.');
        }
    } catch(DomainException $ex) { flash($ex->getMessage(),'error'); redirect($back); }
    catch(Throwable $ex) { error_log('Kedai Yettynys: '.$ex->getMessage()); flash('Operasi gagal. Tidak ada transaksi parsial yang disimpan. Silakan coba kembali.','error'); redirect($back); }
}
if (!$user && $page!=='login') redirect('login');
if ($user && $page==='login') redirect('dashboard');
$roles=[
    'dashboard'=>['owner','admin','kasir'],'menu'=>['owner','admin','kasir'],
    'kasir'=>['kasir'],'riwayat'=>['owner','kasir'],'nota'=>['owner','kasir'],
    'laporan'=>['owner'],'akun'=>['owner','admin','kasir'],'gambar'=>['owner','admin','kasir']
];
if ($page!=='login') { if(!isset($roles[$page])) { http_response_code(404); exit('Halaman tidak ditemukan.'); } require_role($roles[$page]); }
if ($page==='gambar') {
    $id=filter_var($_GET['id']??null,FILTER_VALIDATE_INT); $m=$id?fetch_one($pdo,'SELECT kategori,gambar_mime,gambar_data,gambar_default FROM menus WHERE id=?',[$id]):null;
    if (!$m) { http_response_code(404); exit; }
    if($m['gambar_data'] && in_array($m['gambar_mime'],['image/jpeg','image/png','image/webp'],true)) { header('Content-Type: '.$m['gambar_mime']); echo $m['gambar_data']; exit; }
    $allowed=['espresso','latte','aren','matcha','coklat','teh','croissant','roti','kentang'];
    $file=in_array($m['gambar_default'],$allowed,true)?$m['gambar_default']:match($m['kategori']){'Kopi'=>'latte','Makanan'=>'roti',default=>'teh'};
    header('Content-Type: image/svg+xml'); readfile(__DIR__.'/assets/'.$file.'.svg'); exit;
}
$titles=['login'=>'Login','dashboard'=>'Dashboard','menu'=>'Daftar Menu','kasir'=>'Transaksi Kasir','riwayat'=>'Riwayat Transaksi','nota'=>'Detail Nota','laporan'=>'Laporan Penjualan','akun'=>'Pengaturan Akun'];
try {
    ob_start(); require __DIR__.'/halaman/'.$page.'.php'; $content=ob_get_clean();
} catch(Throwable $ex) {
    if(ob_get_level()) ob_end_clean(); error_log('Kedai Yettynys: '.$ex->getMessage()); http_response_code(500);
    $content='<section class="panel"><h2>Halaman belum dapat dimuat</h2><p>Periksa apakah semua tabel database.sql telah diimpor. Kode: '.e($ex instanceof PDOException?($ex->errorInfo[1]??$ex->getCode()):'PHP').'</p></section>';
}
require __DIR__.'/header.php'; echo $content; require __DIR__.'/footer.php';
