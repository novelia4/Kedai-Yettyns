<?php if (!isset($titles,$page)) { http_response_code(403); exit; } ?>
<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= e($titles[$page]??'Kedai') ?> | Kedai Yettynys</title><link rel="stylesheet" href="assets/style.css"></head>
<body>
<header class="site-header"><div class="container header-inner"><a class="brand" href="index.php"><span class="brand-mark" aria-hidden="true">☕</span><span><strong>Kedai Yettynys</strong><small>JAVA WEB PROGRAMMING 2 · PERTEMUAN 14</small></span></a><a class="back" href="../index.php">← Halaman Utama</a></div></header>
<?php if($user): ?>
<nav class="nav" aria-label="Navigasi utama"><div class="container nav-inner">
<?php $links=['dashboard'=>'Dashboard','menu'=>'Menu & Stok','kasir'=>'Kasir','riwayat'=>'Riwayat','laporan'=>'Laporan','akun'=>'Akun']; foreach($links as $key=>$label): if(!in_array($user['role'],$roles[$key],true)) continue; ?>
<a class="<?= $page===$key?'active':'' ?>" href="<?= e(url($key)) ?>"><?= e($label) ?></a>
<?php endforeach; ?><div class="nav-account"><span><?= e($user['nama']) ?> · <?= e(ucfirst($user['role'])) ?></span><form method="post" action="index.php"><?= csrf_field() ?><input type="hidden" name="action" value="logout"><button class="btn outline small" type="submit">Logout</button></form></div></div></nav>
<?php endif; ?>
<main class="container main">
<?php if($f=take_flash()): ?><div class="notice <?= e($f['kind']) ?>" role="status"><?= e($f['message']) ?></div><?php endif; ?>
