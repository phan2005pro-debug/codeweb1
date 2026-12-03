<?php
require 'config.php'; need(true);
$k = [
    'ten_ks'     => ['Tên khách sạn / cơ sở lưu trú', 'text'],
    'dia_chi_ks' => ['Địa chỉ in trên hóa đơn', 'text'],
    'sdt_ks'     => ['Số điện thoại lễ tân', 'text'],
    'gio_qua'    => ['Thuê theo giờ: tính thêm 1 giờ khi dùng quá (phút)', 'number'],
    'dem_tu'     => ['Thuê qua đêm: giờ nhận chuẩn', 'time'],
    'dem_den'    => ['Thuê qua đêm: giờ trả chuẩn', 'time'],
    'ngay_tu'    => ['Thuê theo ngày: giờ nhận chuẩn', 'time'],
    'ngay_den'   => ['Thuê theo ngày: giờ trả chuẩn', 'time'],
    'ngay_qua'   => ['Thuê theo ngày: tính thêm 1 ngày khi dùng quá (giờ)', 'number'],
];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify();
    foreach ($k as $n => [$_, $ty]) {
        $v = trim($_POST[$n] ?? '');
        if ($ty === 'text' && $v !== '') {
            $pdo->prepare('REPLACE INTO settings VALUES (?,?)')->execute([$n, $v]);
        } elseif ($ty !== 'text' && preg_match('/^(\d{1,3}|\d\d:\d\d)$/', $v)) {
            $pdo->prepare('REPLACE INTO settings VALUES (?,?)')->execute([$n, $v]);
        }
    }
    flash('Đã lưu thiết lập hệ thống.');
    go('settings.php');
}
$s = $pdo->query('SELECT k, v FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR);
top('Thiết lập hệ thống', 'set'); ?>
<h1>Thiết lập khách sạn & quy tắc tính giờ</h1>
<form method="post" class="card" style="max-width:620px"><?= csrf() ?>
<?php foreach ($k as $n => [$l, $ty]): ?>
  <label><?= e($l) ?><input name="<?= $n ?>" type="<?= $ty ?>" value="<?= e($s[$n] ?? '') ?>" required></label>
<?php endforeach; ?>
<div><button class="g">Lưu thiết lập</button></div>
</form>
<?php bottom();
