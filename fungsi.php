<?php
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function rupiah($n): string { return 'Rp '.number_format((float)$n, 0, ',', '.'); }
function url(string $page, array $args=[]): string { return 'index.php?'.http_build_query(['page'=>$page]+$args); }
function redirect(string $page, array $args=[]): never { header('Location: '.url($page,$args), true, 303); exit; }
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="'.e(csrf()).'">'; }
function check_csrf(): void { if (!is_string($_POST['csrf']??null) || !hash_equals(csrf(),$_POST['csrf'])) { http_response_code(403); exit('Permintaan tidak valid. Muat ulang halaman.'); } }
function flash(string $msg, string $kind='ok'): void { $_SESSION['flash']=['message'=>$msg,'kind'=>$kind]; }
function take_flash(): ?array { $v=$_SESSION['flash']??null; unset($_SESSION['flash']); return $v; }
function require_role(array $roles): void { if (!in_array($_SESSION['user']['role']??'', $roles, true)) { http_response_code(403); exit('<!doctype html><meta charset="utf-8"><link rel="stylesheet" href="assets/style.css"><main class="container"><section class="panel"><h1>403 — Akses ditolak</h1><p>Peran Anda tidak mempunyai izin untuk halaman ini.</p><a class="btn" href="index.php">Kembali ke dashboard</a></section></main>'); } }
function get_int($v, int $min, int $max): int { if (!is_scalar($v) || ($n=filter_var($v,FILTER_VALIDATE_INT,['options'=>['min_range'=>$min,'max_range'=>$max]]))===false) throw new DomainException('Masukkan angka yang valid.'); return $n; }
function get_text($v, int $max, string $label): string { if (!is_string($v)) throw new DomainException($label.' tidak valid.'); $s=trim($v); if ($s==='' || (function_exists('mb_strlen')?mb_strlen($s,'UTF-8'):strlen($s))>$max) throw new DomainException($label.' wajib diisi dan maksimal '.$max.' karakter.'); return $s; }
function date_value($s, string $default): string { if (!is_string($s)) return $default; $d=DateTimeImmutable::createFromFormat('!Y-m-d',$s); return $d && $d->format('Y-m-d')===$s ? $s:$default; }
function period(): array { $start=date_value($_GET['awal']??null,date('Y-m-01')); $end=date_value($_GET['akhir']??null,date('Y-m-d')); if ($start>$end) [$start,$end]=[$end,$start]; return [$start,$end,$start.' 00:00:00',(new DateTimeImmutable($end))->modify('+1 day')->format('Y-m-d').' 00:00:00']; }
function fetch_all(PDO $pdo,string $sql,array $args=[]): array { $s=$pdo->prepare($sql); $s->execute($args); return $s->fetchAll(); }
function fetch_one(PDO $pdo,string $sql,array $args=[]): ?array { $s=$pdo->prepare($sql); $s->execute($args); $r=$s->fetch(); return $r===false?null:$r; }
function image_url(array $m): string { return url('gambar',['id'=>$m['id']]); }
function menu_image(): ?array {
    $f=$_FILES['gambar']??null;
    if (!$f || $f['error']===UPLOAD_ERR_NO_FILE) return null;
    if ($f['error']!==UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name']) || $f['size']>1024*1024) throw new DomainException('Gambar maksimal 1 MB.');
    $i=@getimagesize($f['tmp_name']);
    if (!$i || !in_array($i['mime'],['image/jpeg','image/png','image/webp'],true) || $i[0]>4000 || $i[1]>4000) throw new DomainException('Gunakan JPG, PNG atau WebP dengan ukuran maksimal 4000 × 4000 piksel.');
    $data=file_get_contents($f['tmp_name']); if ($data===false) throw new DomainException('Gambar gagal dibaca.');
    return [$i['mime'],$data];
}
function save_sale(PDO $pdo,array $user): int {
    $customer=get_text($_POST['nama_pelanggan']??null,100,'Nama pelanggan');
    $ids=$_POST['menu_id']??[]; $qtys=$_POST['jumlah']??[];
    if (!is_array($ids)||!is_array($qtys)||count($ids)!==count($qtys)||count($ids)<1||count($ids)>50||array_keys($ids)!==array_keys($qtys)) throw new DomainException('Tambahkan 1–50 baris menu yang valid.');
    $items=[];
    foreach ($ids as $i=>$id) { $id=get_int($id,1,2147483647); $qty=get_int($qtys[$i],1,10000); $items[$id]=($items[$id]??0)+$qty; if($items[$id]>10000) throw new DomainException('Jumlah satu menu maksimal 10.000.'); }
    ksort($items,SORT_NUMERIC); // Kunci baris selalu dalam urutan ID untuk mengurangi deadlock.
    $pdo->beginTransaction();
    try {
        $lock=$pdo->prepare('SELECT id,nama_menu,harga,stok,aktif FROM menus WHERE id=? FOR UPDATE');
        $details=[]; $total=0;
        foreach ($items as $id=>$qty) {
            $lock->execute([$id]); $m=$lock->fetch();
            if (!$m || !(int)$m['aktif']) throw new DomainException('Salah satu menu tidak tersedia.');
            if ($qty>(int)$m['stok']) throw new DomainException('Stok '.$m['nama_menu'].' tidak cukup (tersisa '.$m['stok'].'). Seluruh transaksi dibatalkan.');
            $subtotal=(int)$m['harga']*$qty; $total+=$subtotal;
            if ($total>2147483647) throw new DomainException('Total melebihi batas transaksi.');
            $details[]=[$id,$m['nama_menu'],(int)$m['harga'],$qty,$subtotal];
        }
        $code='TRX-'.date('Ymd').'-'.strtoupper(substr(bin2hex(random_bytes(4)),0,7));
        $stmt=$pdo->prepare('INSERT INTO transaksi (kode_transaksi,nama_pelanggan,total_bayar,tanggal_transaksi,kasir_id,nama_kasir) VALUES (?,?,?,?,?,?)');
        $stmt->execute([$code,$customer,$total,date('Y-m-d H:i:s'),$user['id'],$user['nama']]);
        $tid=(int)$pdo->lastInsertId();
        $detail=$pdo->prepare('INSERT INTO detail_transaksis (transaksi_id,menu_id,nama_menu_saat_transaksi,harga_satuan,jumlah,subtotal) VALUES (?,?,?,?,?,?)');
        $update=$pdo->prepare('UPDATE menus SET stok=stok-? WHERE id=? AND stok>=?');
        foreach($details as [$id,$name,$price,$qty,$subtotal]) {
            $detail->execute([$tid,$id,$name,$price,$qty,$subtotal]); $update->execute([$qty,$id,$qty]);
            if ($update->rowCount()!==1) throw new DomainException('Stok berubah. Silakan ulangi transaksi.');
        }
        $pdo->commit(); return $tid;
    } catch(Throwable $ex) { if($pdo->inTransaction()) $pdo->rollBack(); throw $ex; }
}
