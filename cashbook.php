<?php
require 'config.php'; need(true);
$quy = in_array($_GET['quy'] ?? '', ['ngan_hang', 'all']) ? $_GET['quy'] : 'tien_mat';
$tg  = in_array($_GET['tg'] ?? '', ['hom_nay', 'tat_ca']) ? $_GET['tg'] : 'thang';
$huy = !empty($_GET['huy']);
$m   = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $_GET['m'] ?? '') ? $_GET['m'] : date('Y-m');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify();
    if (($_POST['a'] ?? '') === 'save') {
        $ty = $pdo->prepare('SELECT id, loai FROM cash_types WHERE id=? AND active=1');
        $ty->execute([(int)($_POST['type_id'] ?? 0)]);
        $ty = $ty->fetch();
        $gt = (int)($_POST['gia_tri'] ?? 0);
        $d  = DateTime::createFromFormat('Y-m-d H:i', str_replace('T', ' ', $_POST['thoi_gian'] ?? ''));
        if (!$ty || $gt <= 0 || !$d) {
            flash('Vui lòng chọn loại thu chi, nhập giá trị lớn hơn 0 và thời gian hợp lệ.', true);
        } else {
            $qTarget = ($_POST['quy'] ?? '') === 'ngan_hang' ? 'ngan_hang' : 'tien_mat';
            $pdo->prepare('INSERT INTO cash_vouchers (thoi_gian, loai, type_id, gia_tri, quy, doi_tuong, ghi_chu, nguoi_tao) VALUES (?,?,?,?,?,?,?,?)')
                ->execute([$d->format('Y-m-d H:i:00'), $ty['loai'], $ty['id'], $gt, $qTarget, trim($_POST['doi_tuong'] ?? '') ?: null, trim($_POST['ghi_chu'] ?? '') ?: null, $_SESSION['u']['id']]);
            $pdo->prepare("UPDATE cash_vouchers SET ma=CONCAT(IF(loai='thu','PT','PC'),IF(quy='tien_mat','TM','NH'),LPAD(id,6,'0')) WHERE id=?")->execute([$pdo->lastInsertId()]);
            flash('Đã lập phiếu thu/chi.');
        }
    } elseif (($_POST['a'] ?? '') === 'huy') {
        $pdo->prepare('UPDATE cash_vouchers SET active=0 WHERE id=?')->execute([(int)($_POST['id'] ?? 0)]);
        flash('Đã hủy phiếu.');
    }
    go($_SERVER['REQUEST_URI']);
}

$mt = strtotime("$m-01");
[$from, $to] = [
    'thang'   => [date('Y-m-01 00:00:00', $mt), date('Y-m-01 00:00:00', strtotime('+1 month', $mt))],
    'hom_nay' => [date('Y-m-d 00:00:00'), date('Y-m-d 00:00:00', strtotime('+1 day'))],
    'tat_ca'  => ['1970-01-01 00:00:00', '9999-12-31 00:00:00']
][$tg];

$qs = $quy === 'all' ? '' : ' AND quy=?';
$qp = $quy === 'all' ? [] : [$quy];
$sum = function ($cond, $par) use ($pdo, $qs, $qp) {
    $s = $pdo->prepare("SELECT COALESCE(SUM(IF(loai='thu',gia_tri,0)),0) thu, COALESCE(SUM(IF(loai='chi',gia_tri,0)),0) chi FROM cash_vouchers WHERE active=1 $qs AND $cond");
    $s->execute([...$qp, ...$par]);
    return $s->fetch();
};
$a = $sum('thoi_gian < ?', [$from]);
$b = $sum('thoi_gian >= ? AND thoi_gian < ?', [$from, $to]);
$dau = $a['thu'] - $a['chi'];

$s = $pdo->prepare('SELECT v.*, t.ten AS loai_ten, u.ho_ten AS nguoi_lap FROM cash_vouchers v LEFT JOIN cash_types t ON t.id=v.type_id LEFT JOIN users u ON u.id=v.nguoi_tao WHERE v.thoi_gian >= ? AND v.thoi_gian < ?' . $qs . ($huy ? '' : ' AND v.active=1') . ' ORDER BY v.thoi_gian DESC, v.id DESC LIMIT 300');
$s->execute([$from, $to, ...$qp]);
$rows = $s->fetchAll();

$types = $pdo->query('SELECT id, ten, loai FROM cash_types WHERE active=1 ORDER BY ten')->fetchAll();
$tab = ['tien_mat' => 'Tiền mặt', 'ngan_hang' => 'Ngân hàng', 'all' => 'Tổng hợp quỹ'];

top('Sổ quỹ', 'sq'); ?>
<div class="bar"><?php foreach ($tab as $k => $l): ?><a class="tab <?= $k === $quy ? 'on' : '' ?>" href="?quy=<?= $k ?>&tg=<?= $tg ?>&m=<?= $m ?>"><?= $l ?></a><?php endforeach; ?></div>
<div class="lay"><aside>
<form class="card"><input type="hidden" name="quy" value="<?= $quy ?>"><b>Kỳ báo cáo</b>
<?php foreach (['thang' => 'Theo tháng', 'hom_nay' => 'Hôm nay', 'tat_ca' => 'Toàn thời gian'] as $k => $l): ?>
<label class="ra"><input type="radio" name="tg" value="<?= $k ?>" <?= $k === $tg ? 'checked' : '' ?> onchange="this.form.submit()"><?= $l ?></label><?php endforeach; ?>
<select name="m" title="Chọn tháng" onchange="this.form.tg.value='thang';this.form.submit()"><?php for ($i = 0; $i < 36; $i++): $mm = date('Y-m', strtotime("first day of -$i month")); ?><option value="<?= $mm ?>" <?= $mm === $m ? 'selected' : '' ?>>Tháng <?= substr($mm, 5) ?>/<?= substr($mm, 0, 4) ?></option><?php endfor; ?></select>
<label class="ra"><input type="checkbox" name="huy" value="1" <?= $huy ? 'checked' : '' ?> onchange="this.form.submit()">Hiện cả phiếu đã hủy</label></form>
</aside><section>
<div class="bar"><h1>Sổ quỹ <?= mb_strtolower($tab[$quy]) ?></h1><span class="sp"></span>
<button class="g" onclick="openV('thu')">+ Lập phiếu thu</button><button class="rd" onclick="openV('chi')">+ Lập phiếu chi</button><a class="tab" href="cash_types.php">Loại thu chi</a></div>

<?php if ($tg === 'thang'): ?><div class="bar"><a class="b gy" href="?quy=<?= $quy ?>&tg=thang&m=<?= date('Y-m', strtotime('-1 month', $mt)) ?>">« Tháng trước</a><b>Tháng <?= date('m/Y', $mt) ?></b>
<a class="b gy" href="?quy=<?= $quy ?>&tg=thang&m=<?= date('Y-m', strtotime('+1 month', $mt)) ?>">Tháng sau »</a></div><?php endif; ?>

<div class="st"><?php foreach (['Tồn đầu kỳ' => $dau, 'Tổng thu' => $b['thu'], 'Tổng chi' => -$b['chi'], 'Tồn cuối kỳ' => $dau + $b['thu'] - $b['chi']] as $l => $v): ?>
<div class="card"><span class="mu"><?= $l ?></span><b><?= vnd($v) ?> ₫</b></div><?php endforeach; ?></div>

<div class="card tw"><table><tr><th>Mã phiếu</th><th>Thời gian</th><th>Loại thu chi</th><th>Quỹ</th><th>Người nộp/nhận</th><th>Giá trị</th><th>Người lập</th><th></th></tr>
<?php foreach ($rows as $r): ?><tr style="<?= $r['active'] ? '' : 'opacity:.5;text-decoration:line-through' ?>">
<td><b><?= e($r['ma']) ?></b></td><td><?= date('d/m/Y H:i', strtotime($r['thoi_gian'])) ?></td>
<td><?= e($r['loai_ten']) ?><?= $r['ghi_chu'] ? '<br><small class="mu">' . e($r['ghi_chu']) . '</small>' : '' ?></td>
<td><?= $r['quy'] === 'tien_mat' ? 'Tiền mặt' : 'Ngân hàng' ?></td><td><?= e($r['doi_tuong']) ?></td>
<td style="font-weight:700;color:<?= $r['loai'] === 'chi' ? '#c62828' : '#1b8a4b' ?>"><?= $r['loai'] === 'chi' ? '-' : '+' ?><?= vnd($r['gia_tri']) ?></td>
<td><small class="mu"><?= e($r['nguoi_lap'] ?? '') ?></small></td>
<td><?php if ($r['active']): ?><form method="post"><?= csrf() ?><input type="hidden" name="a" value="huy"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="rd" onclick="return confirm('Hủy phiếu thu/chi này?')">Hủy</button></form><?php endif; ?></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="8" class="mu">Chưa có phiếu thu/chi nào trong khoảng thời gian này.</td></tr><?php endif; ?></table></div>

<dialog id="dlg"><form method="post"><h3 id="ttl"></h3><?= csrf() ?><input type="hidden" name="a" value="save">
<label>Thời gian<input type="datetime-local" name="thoi_gian" value="<?= date('Y-m-d\TH:i') ?>" required></label>
<label>Loại thu chi<select name="type_id" id="ty" required></select></label>
<label>Giá trị (₫)<input type="number" name="gia_tri" min="1" required></label>
<label>Quỹ<select name="quy"><option value="tien_mat" <?= $quy !== 'ngan_hang' ? 'selected' : '' ?>>Tiền mặt</option><option value="ngan_hang" <?= $quy === 'ngan_hang' ? 'selected' : '' ?>>Ngân hàng</option></select></label>
<label>Người nộp / nhận<input name="doi_tuong"></label><label>Ghi chú<input name="ghi_chu"></label>
<div class="bt"><button class="g">Lưu phiếu</button><button type="button" class="gy" onclick="dlg.close()">Bỏ qua</button></div></form></dialog>
<script>
const T=<?= json_encode($types, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
function openV(l){ttl.textContent=l=='thu'?'Lập phiếu thu':'Lập phiếu chi';ty.length=0;T.filter(t=>t.loai==l).forEach(t=>ty.add(new Option(t.ten,t.id)));dlg.showModal()}
</script></section></div>
<?php bottom();
