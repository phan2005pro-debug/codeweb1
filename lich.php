<?php
require 'config.php'; need();
$from = DateTime::createFromFormat('Y-m-d', $_GET['from'] ?? '') ?: new DateTime('today');
$from->setTime(0, 0);
$N = 14; $today = date('Y-m-d');
$days = [];
for ($i = 0; $i < $N; $i++) $days[] = (clone $from)->modify("+$i day");
$end = (clone $from)->modify("+$N day");

$s = $pdo->prepare("SELECT b.id, b.room_id, b.vao, b.ra, b.hinh_thuc, b.trang_thai, c.ten FROM bookings b JOIN customers c ON c.id=b.customer_id
  WHERE b.trang_thai<>'da_huy' AND b.vao < ? AND b.ra >= ?");
$s->execute([$end->format('Y-m-d H:i:s'), $from->format('Y-m-d H:i:s')]);
$m = [];
foreach ($s as $b) {
    $d1 = substr($b['vao'], 0, 10);
    $d2 = substr($b['ra'], 0, 10);
    if ($d2 > $d1 && $b['hinh_thuc'] !== 'gio' && substr($b['ra'], 11, 5) <= setting('ngay_den', '12:00')) {
        $d2 = date('Y-m-d', strtotime("$d2 -1 day"));
    }
    for ($d = $d1; $d <= $d2; $d = date('Y-m-d', strtotime("$d +1 day"))) {
        $m[$b['room_id']][$d][] = $b;
    }
}
$rooms = ds_phong($pdo);
$cls = ['da_dat' => 'cd', 'dang_o' => 'cs', 'da_tra' => 'ct'];
$w = ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'];
ltop('Lịch phòng 14 ngày', 'lich'); ?>
<form class="bar">
  <a class="b gy" href="?from=<?= (clone $from)->modify("-$N day")->format('Y-m-d') ?>">« 14 ngày trước</a>
  <label class="ra">Từ ngày <input type="date" name="from" value="<?= $from->format('Y-m-d') ?>" onchange="this.form.submit()" style="width:auto"></label>
  <a class="b gy" href="?from=<?= $end->format('Y-m-d') ?>">14 ngày sau »</a>
  <a class="b bl" href="lich.php">Hôm nay</a>
  <span class="mu"><span class="tag cd">Đã đặt</span> <span class="tag cs">Đang ở</span> <span class="tag ct">Đã trả</span> · bấm vào ô trống để đặt phòng</span>
</form>

<div class="card tw"><table class="cal">
<tr><th>Phòng</th><?php foreach ($days as $d): ?><th class="<?= $d->format('Y-m-d') === $today ? 'today' : '' ?>"><?= $d->format('d/m') ?><br><?= $w[$d->format('w')] ?></th><?php endforeach; ?></tr>
<?php foreach ($rooms as $r): ?>
<tr>
  <th style="text-align:left"><?= e($r['ten']) ?><br><small class="mu"><?= e($r['hang']) ?></small></th>
  <?php foreach ($days as $d):
      $dsStr = $d->format('Y-m-d');
      $bs = $m[$r['id']][$dsStr] ?? [];
      $b = $bs[0] ?? null;
      $bookUrl = 'datphong.php?room=' . $r['id'] . '&vao=' . $dsStr . 'T' . (setting('ngay_tu') ?: '14:00') . '&ra=' . date('Y-m-d', strtotime("$dsStr +1 day")) . 'T' . (setting('ngay_den') ?: '12:00');
  ?>
  <td class="<?= $b ? $cls[$b['trang_thai']] : '' ?>" title="<?= e($b ? implode(' | ', array_map(fn($x) => $x['ten'] . ' ' . date('d/m H:i', strtotime($x['vao'])) . '→' . date('d/m H:i', strtotime($x['ra'])), $bs)) : 'Trống - Bấm để đặt phòng') ?>">
    <?php if ($b): ?>
      <a href="dat.php?id=<?= $b['id'] ?>"><b><?= e(mb_substr($b['ten'], 0, 9)) ?></b><?= count($bs) > 1 ? ' (+' . (count($bs) - 1) . ')' : '' ?></a>
    <?php else: ?>
      <a href="<?= $bookUrl ?>" style="display:block;color:transparent">+</a>
    <?php endif; ?>
  </td>
  <?php endforeach; ?>
</tr>
<?php endforeach; ?>
</table></div>
<?php bottom();
