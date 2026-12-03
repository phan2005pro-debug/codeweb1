<?php
require 'config.php'; need(true);
$r = ds_phong($pdo);
$n = array_count_values(array_column($r, 'tt'));
$tongPhong = max(1, count($r));
$congSuat = round((($n['co_khach'] ?? 0) / $tongPhong) * 100);

$one = fn($sql, $p = []) => ($s = $pdo->prepare($sql)) && $s->execute($p) ? $s->fetchColumn() : 0;

$thuNay = (int)$one("SELECT COALESCE(SUM(gia_tri),0) FROM cash_vouchers WHERE active=1 AND loai='thu' AND DATE(thoi_gian)=CURDATE()");
$chiNay = (int)$one("SELECT COALESCE(SUM(gia_tri),0) FROM cash_vouchers WHERE active=1 AND loai='chi' AND DATE(thoi_gian)=CURDATE()");
$thuThang = (int)$one("SELECT COALESCE(SUM(gia_tri),0) FROM cash_vouchers WHERE active=1 AND loai='thu' AND DATE_FORMAT(thoi_gian,'%Y-%m')=DATE_FORMAT(NOW(),'%Y-%m')");
$chiThang = (int)$one("SELECT COALESCE(SUM(gia_tri),0) FROM cash_vouchers WHERE active=1 AND loai='chi' AND DATE_FORMAT(thoi_gian,'%Y-%m')=DATE_FORMAT(NOW(),'%Y-%m')");

$cards = [
    'Công suất phòng' => $congSuat . '% (' . ($n['co_khach'] ?? 0) . '/' . count($r) . ')',
    'Phòng trống sẵn sàng' => $n['trong'] ?? 0,
    'Phòng chưa dọn / Bảo trì' => ($n['chua_don'] ?? 0) . ' / ' . ($n['bao_tri'] ?? 0),
    'Chưa khai báo tạm trú' => $one('SELECT COUNT(*) FROM stay_guests WHERE active=1'),
    'Thu / Chi hôm nay' => vnd($thuNay) . ' / ' . vnd($chiNay),
    'Lợi nhuận dòng hôm nay' => vnd($thuNay - $chiNay) . ' ₫',
    'Thu / Chi tháng này' => vnd($thuThang) . ' / ' . vnd($chiThang),
    'Lợi nhuận dòng tháng này' => vnd($thuThang - $chiThang) . ' ₫',
];

$arrivals = $pdo->query("SELECT b.id, b.ma, b.vao, b.ra, c.ten, c.dien_thoai, r.ten AS phong
    FROM bookings b JOIN customers c ON c.id=b.customer_id JOIN rooms r ON r.id=b.room_id
    WHERE b.trang_thai='da_dat' AND DATE(b.vao)<=CURDATE() ORDER BY b.vao ASC LIMIT 10")->fetchAll();

$departures = $pdo->query("SELECT b.id, b.ma, b.vao, b.ra, c.ten, c.dien_thoai, r.ten AS phong
    FROM bookings b JOIN customers c ON c.id=b.customer_id JOIN rooms r ON r.id=b.room_id
    WHERE b.trang_thai='dang_o' AND DATE(b.ra)<=CURDATE() ORDER BY b.ra ASC LIMIT 10")->fetchAll();

top('Tổng quan quản trị', 'index'); ?>
<div class="bar"><h1>Tổng quan vận hành</h1><span class="sp"></span>
<a class="b bl" href="letan.php">Sơ đồ Lễ tân</a>
<a class="b" href="datphong.php">+ Đặt phòng mới</a>
<a class="b o" href="tamtru.php">Tạm trú (<?= (int)$cards['Chưa khai báo tạm trú'] ?>)</a></div>

<div class="st"><?php foreach ($cards as $l => $v): ?><div class="card"><b><?= e($v) ?></b><span class="mu"><?= e($l) ?></span></div><?php endforeach; ?></div>

<div class="two">
<div class="card tw"><b>Khách dự kiến nhận phòng hôm nay (<?= count($arrivals) ?>)</b>
<table><tr><th>Mã</th><th>Khách</th><th>Phòng</th><th>Giờ nhận</th></tr>
<?php foreach ($arrivals as $a): ?><tr><td><a href="dat.php?id=<?= $a['id'] ?>"><?= e($a['ma']) ?></a></td><td><?= e($a['ten']) ?><br><small class="mu"><?= e($a['dien_thoai']) ?></small></td><td><?= e($a['phong']) ?></td><td><?= date('d/m H:i', strtotime($a['vao'])) ?></td></tr>
<?php endforeach; if (!$arrivals): ?><tr><td colspan="4" class="mu">Không có khách chờ nhận hôm nay.</td></tr><?php endif; ?></table></div>

<div class="card tw"><b>Khách đang ở cần trả hôm nay / quá giờ (<?= count($departures) ?>)</b>
<table><tr><th>Mã</th><th>Khách</th><th>Phòng</th><th>Giờ trả</th></tr>
<?php foreach ($departures as $d): $late = strtotime($d['ra']) < time(); ?>
<tr><td><a href="dat.php?id=<?= $d['id'] ?>"><?= e($d['ma']) ?></a></td><td><?= e($d['ten']) ?></td><td><?= e($d['phong']) ?></td>
<td><?= date('d/m H:i', strtotime($d['ra'])) ?> <?= $late ? '<span class="tag bad">Quá giờ</span>' : '' ?></td></tr>
<?php endforeach; if (!$departures): ?><tr><td colspan="4" class="mu">Không có phòng đến hạn trả hôm nay.</td></tr><?php endif; ?></table></div>
</div>
<?php bottom();
