<?php if (!isset($titles,$page)) { http_response_code(403); exit; }
$role=$user['role']; $day=date('Y-m-d'); $next=(new DateTimeImmutable($day))->modify('+1 day')->format('Y-m-d');
$stats=[]; $cards=[];
if($role==='owner') {
 $r=fetch_one($pdo,'SELECT COUNT(*) AS nota, COALESCE(SUM(total_bayar),0) AS omzet FROM transaksi WHERE tanggal_transaksi>=? AND tanggal_transaksi<?',[$day,$next]);
 $stats=[['Transaksi hari ini',$r['nota']],['Omzet hari ini',rupiah($r['omzet'])],['Menu aktif',fetch_one($pdo,'SELECT COUNT(*) n FROM menus WHERE aktif=1')['n']]];
 $cards=[['laporan','Laporan Penjualan','Lihat omzet, rekap bulanan, harian dan produk terlaris.','01'],['riwayat','Riwayat Transaksi','Lihat semua nota beserta kasir yang memproses.','02'],['menu','Daftar Menu','Pantau katalog dan stok tanpa mengubah harga.','03']];
} elseif($role==='admin') {
 $r=fetch_one($pdo,'SELECT COUNT(*) AS jumlah, COALESCE(SUM(stok),0) AS stok, COALESCE(SUM(CASE WHEN stok<=5 THEN 1 ELSE 0 END),0) AS rendah FROM menus WHERE aktif=1');
 $stats=[['Menu aktif',$r['jumlah']],['Total stok',$r['stok']],['Menu stok ≤ 5',$r['rendah']]];
 $cards=[['menu','Manajemen Menu','Tambah, ubah harga, stok, gambar dan hapus menu dari katalog.','01']];
} else {
 $r=fetch_one($pdo,'SELECT COUNT(*) AS nota FROM transaksi WHERE kasir_id=? AND tanggal_transaksi>=? AND tanggal_transaksi<?',[$user['id'],$day,$next]);
 $stats=[['Nota saya hari ini',$r['nota']],['Menu tersedia',fetch_one($pdo,'SELECT COUNT(*) n FROM menus WHERE aktif=1 AND stok>0')['n']]];
 $cards=[['kasir','Transaksi Baru','Tambahkan beberapa menu dalam satu nota dan simpan pesanan.','01'],['riwayat','Riwayat Saya','Lihat dan cetak ulang nota yang Anda proses.','02'],['menu','Daftar Menu','Lihat harga, gambar dan stok yang tersedia.','03']];
}
?>
<section class="hero panel"><div><span class="eyebrow">DASHBOARD · <?= e(strtoupper($role)) ?></span><h1>Halo, <?= e($user['nama']) ?>!</h1><p>Selamat datang di Kedai Yettynys. Kelola operasional sesuai peran akun Anda.</p></div><div class="hero-date"><?= e(date('d/m/Y')) ?></div></section>
<div class="stat-grid"><?php foreach($stats as [$label,$value]): ?><div class="panel stat"><span><?= e($label) ?></span><strong><?= e($value) ?></strong></div><?php endforeach; ?></div>
<div class="section-title"><div><span class="eyebrow">MENU UTAMA</span><h2>Ruang kerja Anda</h2></div></div><div class="grid cards"><?php foreach($cards as [$key,$label,$desc,$n]): ?><article class="panel task-card"><span class="eyebrow"><?= e($n) ?> / <?= e(strtoupper($role)) ?></span><h3><?= e($label) ?></h3><p><?= e($desc) ?></p><a class="btn" href="<?= e(url($key)) ?>">Buka Menu →</a></article><?php endforeach; ?></div>
