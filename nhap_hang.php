<?php
require 'config.php'; need(true);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify();
    try {
        $pdo->beginTransaction();
        if (($_POST['a'] ?? '') === 'save') {
            $L = [];
            foreach ($_POST['item_id'] ?? [] as $i => $iid) {
                $n = (int)($_POST['so_luong'][$i] ?? 0);
                $g = max(0, (int)($_POST['don_gia'][$i] ?? 0));
                if ((int)$iid > 0 && $n > 0) $L[] = [(int)$iid, $n, $g];
            }
            if (!$L) throw new Exception('Vui lòng chọn ít nhất một sản phẩm và số lượng lớn hơn 0.');
            $tong = array_sum(array_map(fn($l) => $l[1] * $l[2], $L));
            $supId = (int)($_POST['supplier_id'] ?? 0) ?: null;
            $tt = in_array($_POST['thanh_toan'] ?? '', ['tien_mat', 'ngan_hang']) ? $_POST['thanh_toan'] : 'chua';

            $pdo->prepare('INSERT INTO purchases (thoi_gian, supplier_id, tong, thanh_toan, ghi_chu, nguoi_tao) VALUES (NOW(),?,?,?,?,?)')
                ->execute([$supId, $tong, $tt, trim($_POST['ghi_chu'] ?? '') ?: null, $_SESSION['u']['id']]);
            $pid = (int)$pdo->lastInsertId();
            $maPn = 'PN' . str_pad((string)$pid, 6, '0', STR_PAD_LEFT);
            $pdo->prepare('UPDATE purchases SET ma=? WHERE id=?')->execute([$maPn, $pid]);

            foreach ($L as [$iid, $n, $g]) {
                $pdo->prepare('INSERT INTO purchase_lines (purchase_id, item_id, so_luong, don_gia) VALUES (?,?,?,?)')->execute([$pid, $iid, $n, $g]);
                $pdo->prepare('UPDATE items SET ton_kho=ton_kho+?, gia_von=? WHERE id=?')->execute([$n, $g, $iid]);
            }

            if ($tt !== 'chua' && $tong > 0) {
                $nccName = '';
                if ($supId) {
                    $sn = $pdo->prepare('SELECT ten FROM suppliers WHERE id=?');
                    $sn->execute([$supId]);
                    $nccName = (string)$sn->fetchColumn();
                }
                $tc = $pdo->query("SELECT id FROM cash_types WHERE loai='chi' AND ten LIKE '%NCC%' LIMIT 1")->fetchColumn() ?: null;
                ghi_so_quy($pdo, 'chi', $tong, $tt, $nccName ?: 'Nhà cung cấp', "Chi nhập hàng $maPn", null, $pid, $tc ?: null);
            }
            flash("Đã lưu phiếu nhập $maPn và cập nhật tồn kho.");
        } elseif (($_POST['a'] ?? '') === 'del') {
            $id = (int)($_POST['id'] ?? 0);
            $sl = $pdo->prepare('SELECT item_id, so_luong FROM purchase_lines WHERE purchase_id=?');
            $sl->execute([$id]);
            foreach ($sl->fetchAll() as $l) {
                $pdo->prepare('UPDATE items SET ton_kho=GREATEST(0,ton_kho-?) WHERE id=?')->execute([$l['so_luong'], $l['item_id']]);
            }
            $pdo->prepare('UPDATE cash_vouchers SET active=0 WHERE purchase_id=?')->execute([$id]);
            $pdo->prepare('DELETE FROM purchases WHERE id=?')->execute([$id]);
            flash('Đã xóa phiếu nhập, hoàn tồn kho và hủy phiếu chi liên quan.');
        }
        $pdo->commit();
    } catch (Exception $x) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash($x instanceof PDOException ? 'Lỗi cơ sở dữ liệu.' : $x->getMessage(), true);
    }
    go('nhap_hang.php');
}

$items = $pdo->query("SELECT id, ten, gia_von, ton_kho FROM items WHERE active=1 AND loai='hang' ORDER BY ten")->fetchAll();
$sup = $pdo->query('SELECT id, ten FROM suppliers WHERE active=1 ORDER BY ten')->fetchAll(PDO::FETCH_KEY_PAIR);
$hist = $pdo->query("SELECT p.*, s.ten AS ncc, (SELECT GROUP_CONCAT(CONCAT(i.ten,' ×',l.so_luong) SEPARATOR ', ') FROM purchase_lines l JOIN items i ON i.id=l.item_id WHERE l.purchase_id=p.id) AS dong
  FROM purchases p LEFT JOIN suppliers s ON s.id=p.supplier_id ORDER BY p.id DESC LIMIT 100")->fetchAll();
top('Nhập hàng kho', 'gd'); ?>
<h1>Nhập hàng kho</h1>
<form method="post" class="card"><?= csrf() ?><input type="hidden" name="a" value="save">
  <div class="two">
    <label>Nhà cung cấp<select name="supplier_id"><option value="">-- Nhập lẻ / Không chọn --</option><?php foreach ($sup as $k => $v): ?><option value="<?= $k ?>"><?= e($v) ?></option><?php endforeach; ?></select></label>
    <label>Thanh toán sổ quỹ<select name="thanh_toan"><option value="tien_mat">Chi tiền mặt ngay</option><option value="ngan_hang">Chuyển khoản ngân hàng ngay</option><option value="chua">Công nợ (chưa chi tiền)</option></select></label>
  </div>
  <label>Ghi chú<input name="ghi_chu" placeholder="Số hóa đơn NCC, ghi chú giao nhận..."></label>
  <table id="ln"><tr><th>Sản phẩm</th><th>Số lượng</th><th>Đơn giá nhập</th><th></th></tr></table>
  <div class="bt" style="justify-content:flex-start"><button type="button" class="gy" onclick="addRow()">+ Thêm dòng hàng</button><button class="g">Hoàn thành nhập hàng</button></div>
</form>

<template id="tp"><tr>
  <td><select name="item_id[]" onchange="this.closest('tr').querySelector('input[name^=don]').value=this.selectedOptions[0].dataset.g||0"><option value="">-- Chọn hàng hóa --</option>
  <?php foreach ($items as $i): ?><option value="<?= $i['id'] ?>" data-g="<?= $i['gia_von'] ?>"><?= e($i['ten']) ?> (tồn <?= $i['ton_kho'] ?>)</option><?php endforeach; ?></select></td>
  <td><input type="number" name="so_luong[]" min="1" value="1"></td>
  <td><input type="number" name="don_gia[]" min="0" value="0"></td>
  <td><button type="button" class="rd" onclick="this.closest('tr').remove()">×</button></td>
</tr></template>
<script>function addRow(){ln.appendChild(tp.content.cloneNode(true))}addRow()</script>

<h2>Lịch sử nhập hàng</h2>
<div class="card tw"><table><tr><th>Mã</th><th>Thời gian</th><th>Nhà cung cấp</th><th>Chi tiết hàng nhập</th><th>Tổng tiền</th><th>Thanh toán</th><th></th></tr>
<?php foreach ($hist as $h): ?>
<tr>
  <td><b><?= e($h['ma']) ?></b></td>
  <td><?= date('d/m/Y H:i', strtotime($h['thoi_gian'])) ?></td>
  <td><?= e($h['ncc'] ?: '—') ?></td>
  <td><?= e($h['dong']) ?></td>
  <td><?= vnd($h['tong']) ?> ₫</td>
  <td><?= ['tien_mat' => 'Tiền mặt', 'ngan_hang' => 'Ngân hàng', 'chua' => 'Công nợ'][$h['thanh_toan']] ?? '' ?></td>
  <td><form method="post"><?= csrf() ?><input type="hidden" name="a" value="del"><input type="hidden" name="id" value="<?= $h['id'] ?>"><button class="rd" onclick="return confirm('Xóa phiếu nhập và trừ lại tồn kho?')">Xóa</button></form></td>
</tr>
<?php endforeach; if (!$hist): ?><tr><td colspan="7" class="mu">Chưa có phiếu nhập hàng nào.</td></tr><?php endif; ?>
</table></div>
<?php bottom();
