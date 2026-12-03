<?php
require 'config.php'; need();
$st = $_GET['st'] ?? ''; $q = trim($_GET['q'] ?? ''); $w = []; $p = [];
if (isset(BT[$st])) { $w[] = 'b.trang_thai=?'; $p[] = $st; }
$s = $pdo->prepare('SELECT b.*, c.ten, c.dien_thoai, r.ten AS phong,
  (SELECT COALESCE(SUM(so_luong*don_gia),0) FROM booking_items WHERE booking_id=b.id) AS dv,
  (SELECT COALESCE(SUM(gia_tri),0) FROM cash_vouchers WHERE booking_id=b.id AND active=1) AS da_thu
  FROM bookings b JOIN customers c ON c.id=b.customer_id JOIN rooms r ON r.id=b.room_id' . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY b.vao DESC LIMIT 300');
$s->execute($p); $rows = $s->fetchAll();
if ($q !== '') {
    $rows = array_values(array_filter($rows, function ($r) use ($q) {
        return fuzzy_match(($r['ma'] ?? '') . ' ' . ($r['ten'] ?? '') . ' ' . ($r['dien_thoai'] ?? '') . ' ' . ($r['phong'] ?? ''), $q);
    }));
}
ltop('Danh sách đặt phòng', 'ds'); ?>
<div class="bar"><h1>Danh sách đặt phòng</h1><span class="sp"></span><a class="b" href="datphong.php">+ Đặt phòng</a></div>
<form class="bar"><input name="q" value="<?= e($q) ?>" placeholder="Mã, tên khách, điện thoại, phòng" style="width:280px">
<select name="st" onchange="this.form.submit()" style="width:auto"><option value="">Mọi trạng thái</option><?php foreach (BT as $k => $l): ?><option value="<?= $k ?>" <?= $st === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select><button class="bl">Tìm</button></form>
<div class="card tw"><table><tr><th>Mã</th><th>Khách</th><th>Phòng</th><th>Thời gian</th><th>Tổng</th><th>Đã thu</th><th>Trạng thái</th></tr>
<?php foreach ($rows as $r): ?><tr><td><a href="dat.php?id=<?= $r['id'] ?>"><?= e($r['ma']) ?></a></td><td><?= e($r['ten']) ?><br><small class="mu"><?= e($r['dien_thoai']) ?></small></td><td><?= e($r['phong']) ?></td>
<td><?= $r['hinh_thuc'] === 'gio' ? 'Theo giờ' : 'Theo ngày' ?><br><small><?= date('d/m H:i', strtotime($r['vao'])) ?> → <?= date('d/m H:i', strtotime($r['ra'])) ?></small></td>
<td><?= vnd($r['gia_phong'] + $r['dv']) ?></td><td><?= vnd($r['da_thu']) ?></td><td><span class="tag"><?= BT[$r['trang_thai']] ?></span></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="7" class="mu">Chưa có đặt phòng nào.</td></tr><?php endif; ?></table></div>
<?php bottom();