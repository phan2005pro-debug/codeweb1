<?php
require 'config.php'; need();
$f = $_GET['f'] ?? '';
$q = trim($_GET['q'] ?? '');
$rows = ds_phong($pdo);
$n = array_count_values(array_column($rows, 'tt'));
$g = [];
foreach ($rows as $r) {
    if ($f && $f !== $r['tt']) continue;
    if ($q !== '' && mb_stripos($r['ten'] . ' ' . $r['hang'] . ' ' . ($r['cur_khach'] ?? ''), $q) === false) continue;
    $g[$r['khu'] ?? 'Chưa phân khu'][] = $r;
}
ltop('Sơ đồ phòng', 'letan'); ?>
<div class="bar">
<a class="tab <?= $f ? '' : 'on' ?>" href="letan.php">Tất cả (<?= count($rows) ?>)</a>
<?php foreach (TT_P as $k => $l): ?><a class="tab <?= $f === $k ? 'on' : '' ?>" href="?f=<?= $k ?>"><?= $l ?> (<?= $n[$k] ?? 0 ?>)</a><?php endforeach; ?>
<span class="sp"></span>
<form style="display:flex;gap:6px"><input type="hidden" name="f" value="<?= e($f) ?>"><input name="q" value="<?= e($q) ?>" placeholder="Tìm số phòng, tên khách..." style="width:220px"><button class="bl">Tìm</button></form>
</div>

<?php foreach ($g as $khu => $ds): ?><h2><?= e($khu) ?></h2><div class="rooms">
<?php foreach ($ds as $r): ?>
<div class="rm tt-<?= $r['tt'] ?>">
  <div style="display:flex;justify-content:space-between;align-items:center;gap:6px">
    <b><?= e($r['ten']) ?></b>
    <span class="tag"><?= TT_P[$r['tt']] ?></span>
  </div>
  <div><strong><?= e($r['hang']) ?></strong> · <small class="mu">Tối đa <?= (int)$r['suc_chua'] ?> khách</small></div>
  <?php if ($r['cur_id']): ?>
    <div style="margin:6px 0;padding:6px 8px;background:#f4f8fc;border-radius:6px">
      <div><b><?= e($r['cur_khach']) ?></b> <small class="mu">(<?= HT_T[$r['cur_ht']] ?? '' ?>)</small></div>
      <small class="mu">Trả: <?= date('d/m H:i', strtotime($r['cur_ra'])) ?></small>
      <?php if ($r['qua_gio']): ?> <span class="tag bad">Quá giờ trả</span><?php endif; ?>
    </div>
  <?php endif; ?>
  <?php if ($r['den_nay']): ?><small style="color:#0a5fa8;font-weight:600">• Có khách đặt nhận hôm nay</small><br><?php endif; ?>
  <?php if ($r['ghi_chu']): ?><small class="mu">Ghi chú: <?= e($r['ghi_chu']) ?></small><br><?php endif; ?>
  <small class="mu"><?= vnd($r['gia_gio']) ?>/giờ · <?= vnd($r['gia_dem']) ?>/đêm · <?= vnd($r['gia_ngay']) ?>/ngày</small>
  <div class="acts">
    <?php if ($r['cur_id']): ?>
      <a class="b bl" href="dat.php?id=<?= $r['cur_id'] ?>">Chi tiết / Trả phòng</a>
    <?php elseif ($r['tt'] !== 'bao_tri'): ?>
      <a class="b" href="datphong.php?room=<?= $r['id'] ?>">Đặt / Nhận phòng</a>
    <?php endif; ?>
    <?php if ($r['tt'] === 'chua_don'): ?>
      <a class="b o" href="buongphong.php">Báo dọn</a>
    <?php endif; ?>
  </div>
</div>
<?php endforeach; ?></div><?php endforeach;
if (!$g): ?><div class="card mu">Không có phòng phù hợp với bộ lọc.</div><?php endif;
bottom();
