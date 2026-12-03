<?php
require 'config.php'; need();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify();
    $a = $_POST['a'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    if (in_array($a, ['don', 'chua', 'baotri'])) {
        $map = ['don' => 'sach', 'chua' => 'chua_don', 'baotri' => 'bao_tri'];
        $pdo->prepare('UPDATE rooms SET tinh_trang=? WHERE id=?')->execute([$map[$a], $id]);
        flash(['don' => 'Đã đánh dấu phòng sạch, sẵn sàng đón khách.', 'chua' => 'Đã chuyển phòng sang chưa dọn.', 'baotri' => 'Đã chuyển phòng sang trạng thái bảo trì.'][$a]);
    }
    go($_SERVER['REQUEST_URI']);
}
$tab = in_array($_GET['t'] ?? '', ['sach', 'baotri']) ? $_GET['t'] : 'chua_don';
$targetTt = ['chua_don' => 'chua_don', 'sach' => 'trong', 'baotri' => 'bao_tri'][$tab];
$all = ds_phong($pdo);
$cnt = array_count_values(array_column($all, 'tt'));
$rows = array_filter($all, fn($r) => $r['tt'] === $targetTt);

ltop('Buồng phòng', 'bp'); ?>
<div class="bar">
  <h1>Quản lý buồng phòng</h1>
  <a class="tab <?= $tab === 'chua_don' ? 'on' : '' ?>" href="?t=chua_don">Cần dọn (<?= $cnt['chua_don'] ?? 0 ?>)</a>
  <a class="tab <?= $tab === 'sach' ? 'on' : '' ?>" href="?t=sach">Sạch / Trống (<?= $cnt['trong'] ?? 0 ?>)</a>
  <a class="tab <?= $tab === 'baotri' ? 'on' : '' ?>" href="?t=baotri">Đang bảo trì (<?= $cnt['bao_tri'] ?? 0 ?>)</a>
</div>

<div class="rooms">
<?php foreach ($rows as $r): ?>
  <div class="rm tt-<?= $r['tt'] ?>">
    <div style="display:flex;justify-content:space-between;align-items:center">
      <b><?= e($r['ten']) ?></b>
      <span class="tag"><?= TT_P[$r['tt']] ?></span>
    </div>
    <div class="mu"><?= e($r['khu']) ?> · <?= e($r['hang']) ?></div>
    <?php if ($r['last_out']): ?><small class="mu">Khách rời lúc <?= date('d/m H:i', strtotime($r['last_out'])) ?></small><?php endif; ?>
    <form method="post" class="acts"><?= csrf() ?><input type="hidden" name="id" value="<?= $r['id'] ?>">
      <?php if ($tab === 'chua_don'): ?>
        <button class="g" name="a" value="don">Đã dọn xong</button>
        <button class="gy" name="a" value="baotri">Báo bảo trì</button>
      <?php elseif ($tab === 'sach'): ?>
        <button class="gy" name="a" value="chua">Báo chưa dọn</button>
        <button class="rd" name="a" value="baotri">Bảo trì</button>
      <?php else: ?>
        <button class="g" name="a" value="don">Hoàn tất bảo trì</button>
      <?php endif; ?>
    </form>
  </div>
<?php endforeach; if (!$rows): ?><p class="mu">Không có phòng nào ở mục này.</p><?php endif; ?>
</div>
<?php bottom();
