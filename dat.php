<?php
require 'config.php'; need();
$id = (int)($_GET['id'] ?? 0);
$q = $pdo->prepare('SELECT b.*, c.ten AS khach, c.dien_thoai, c.cccd, r.ten AS phong, r.tinh_trang, t.ten AS hang, t.gia_gio, t.gia_ngay, t.gia_dem, t.phu_thu_som, t.phu_thu_muon
    FROM bookings b JOIN customers c ON c.id=b.customer_id JOIN rooms r ON r.id=b.room_id JOIN room_types t ON t.id=r.type_id WHERE b.id=?');
$q->execute([$id]);
$b = $q->fetch();
if (!$b) { flash('Không tìm thấy phiếu đặt phòng.', true); go('bookings.php'); }

$admin = is_admin();
$st = $b['trang_thai'];
$live = in_array($st, ['da_dat', 'dang_o']);

$one = fn($sql) => ($s = $pdo->prepare($sql)) && $s->execute([$id]) ? $s->fetchAll() : [];
$items  = $one('SELECT bi.*, i.ten, i.loai FROM booking_items bi JOIN items i ON i.id=bi.item_id WHERE bi.booking_id=? ORDER BY bi.id');
$pays   = $one('SELECT * FROM cash_vouchers WHERE booking_id=? AND active=1 ORDER BY id');
$guests = $one('SELECT * FROM stay_guests WHERE booking_id=? ORDER BY id');

$dv = array_sum(array_map(fn($l) => $l['so_luong'] * $l['don_gia'], $items));
$fin = $st === 'dang_o' ? time() : ($st === 'da_tra' ? strtotime($b['ra_thuc'] ?? $b['ra']) : 0);
$vaoTinh = $b['vao_thuc'] ?: $b['vao'];
$raTinh  = date('Y-m-d H:i:s', max(strtotime($b['ra']), $fin));

[$sl, $dg, $tpAuto, $ptAuto, $ptNote] = tien_phong($b, $b['hinh_thuc'], $vaoTinh, $raTinh);
$tp = ($st === 'da_tra') ? (int)$b['gia_phong'] : $tpAuto;
$pt = ($st === 'da_tra') ? (int)$b['phu_thu'] : max((int)$b['phu_thu'], $ptAuto);
$gg = (int)$b['giam_gia'];

$tien = max(0, $tp + $pt + $dv - $gg);
$thuVao = 0; $chiRa = 0;
foreach ($pays as $p) {
    if ($p['loai'] === 'thu') $thuVao += (int)$p['gia_tri'];
    else $chiRa += (int)$p['gia_tri'];
}
$paidNet = $thuVao - $chiRa;
$con = max(0, $tien - $paidNet);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify();
    $a = $_POST['a'] ?? '';
    $to = "dat.php?id=$id";
    try {
        $pdo->beginTransaction();
        if ($a === 'checkin' && $st === 'da_dat') {
            $o = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE room_id=? AND trang_thai='dang_o'");
            $o->execute([$b['room_id']]);
            if ($o->fetchColumn() || in_array($b['tinh_trang'], ['chua_don', 'bao_tri'])) {
                throw new Exception('Phòng đang có khách, chưa dọn hoặc đang bảo trì nên chưa thể nhận phòng.');
            }
            $pdo->prepare("UPDATE bookings SET trang_thai='dang_o', vao_thuc=NOW() WHERE id=?")->execute([$id]);
            flash('Khách đã nhận phòng thành công.');
        } elseif ($a === 'adjust' && $live) {
            $ptNew = max(0, (int)($_POST['phu_thu'] ?? 0));
            $ggNew = max(0, (int)($_POST['giam_gia'] ?? 0));
            $lyDo  = trim($_POST['ly_do_dieu_chinh'] ?? '');
            $pdo->prepare('UPDATE bookings SET phu_thu=?, giam_gia=?, ly_do_dieu_chinh=? WHERE id=?')->execute([$ptNew, $ggNew, $lyDo ?: null, $id]);
            flash('Đã cập nhật phụ thu / giảm giá.');
        } elseif ($a === 'item' && $live) {
            $it = $pdo->prepare('SELECT * FROM items WHERE id=? AND active=1');
            $it->execute([(int)($_POST['item_id'] ?? 0)]);
            $it = $it->fetch();
            $n = max(1, (int)($_POST['so_luong'] ?? 1));
            if (!$it) throw new Exception('Vui lòng chọn sản phẩm hoặc dịch vụ.');
            if ($it['loai'] === 'hang') {
                $u = $pdo->prepare('UPDATE items SET ton_kho=ton_kho-? WHERE id=? AND ton_kho>=?');
                $u->execute([$n, $it['id'], $n]);
                if (!$u->rowCount()) throw new Exception("Không đủ tồn kho {$it['ten']} (hiện còn {$it['ton_kho']}).");
            }
            $pdo->prepare('INSERT INTO booking_items (booking_id, item_id, so_luong, don_gia) VALUES (?,?,?,?)')->execute([$id, $it['id'], $n, $it['gia_ban']]);
            flash('Đã thêm vào hóa đơn.');
        } elseif ($a === 'item_del' && $live) {
            foreach ($items as $l) {
                if ($l['id'] == (int)($_POST['lid'] ?? 0)) {
                    if (!$admin && $st === 'da_tra') throw new Exception('Không có quyền xóa dịch vụ sau khi trả phòng.');
                    if ($l['loai'] === 'hang') {
                        $pdo->prepare('UPDATE items SET ton_kho=ton_kho+? WHERE id=?')->execute([$l['so_luong'], $l['item_id']]);
                    }
                    $pdo->prepare('DELETE FROM booking_items WHERE id=?')->execute([$l['id']]);
                    flash('Đã xóa dịch vụ khỏi hóa đơn.');
                }
            }
        } elseif ($a === 'pay' && $live) {
            $t = (int)($_POST['so_tien'] ?? 0);
            if ($t <= 0) throw new Exception('Số tiền thu phải lớn hơn 0.');
            thu_tien($pdo, $id, $t, $_POST['quy'] ?? '', $b['khach'], 'Thu tiền ' . $b['ma']);
            flash('Đã ghi nhận phiếu thu.');
        } elseif ($a === 'guest' && $live) {
            $g = fn($k) => trim($_POST[$k] ?? '');
            if ($g('ho_ten') === '') throw new Exception('Vui lòng nhập họ tên người lưu trú.');
            $pdo->prepare('INSERT INTO stay_guests (booking_id, room_id, ho_ten, gioi_tinh, ngay_sinh, quoc_tich, dia_chi, loai_giay_to, so_giay_to, ly_do, vao, ra) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([$id, $b['room_id'], $g('ho_ten'), in_array($g('gioi_tinh'), ['nam', 'nu', 'khac']) ? $g('gioi_tinh') : 'nam', $g('ngay_sinh') ?: null, $g('quoc_tich') ?: 'Việt Nam', $g('dia_chi') ?: null, $g('loai_giay_to') ?: null, $g('so_giay_to') ?: null, $g('ly_do') ?: 'Du lịch', $vaoTinh, $b['ra']]);
            flash('Đã thêm người lưu trú.');
        } elseif ($a === 'checkout' && $st === 'dang_o') {
            if ($con > 0) {
                thu_tien($pdo, $id, $con, $_POST['quy'] ?? '', $b['khach'], 'Thanh toán trả phòng ' . $b['ma']);
            }
            $pdo->prepare("UPDATE bookings SET trang_thai='da_tra', ra_thuc=NOW(), gia_phong=?, phu_thu=? WHERE id=?")->execute([$tp, $pt, $id]);
            $pdo->prepare("UPDATE rooms SET tinh_trang='chua_don' WHERE id=?")->execute([$b['room_id']]);
            $pdo->prepare('UPDATE stay_guests SET ra=NOW() WHERE booking_id=?')->execute([$id]);
            flash('Đã hoàn tất trả phòng. Phòng chuyển sang trạng thái Chưa dọn.');
        } elseif ($a === 'cancel' && $st === 'da_dat') {
            $hoan = max(0, min($paidNet, (int)($_POST['tien_hoan'] ?? 0)));
            if ($hoan > 0) {
                $tc = $pdo->query("SELECT id FROM cash_types WHERE loai='chi' AND ten LIKE '%Hoàn cọc%' LIMIT 1")->fetchColumn() ?: null;
                ghi_so_quy($pdo, 'chi', $hoan, $_POST['quy_hoan'] ?? 'tien_mat', $b['khach'], 'Hoàn cọc hủy đặt phòng ' . $b['ma'], $id, null, $tc ?: null);
            }
            $pdo->prepare("UPDATE bookings SET trang_thai='da_huy' WHERE id=?")->execute([$id]);
            flash($hoan > 0 ? 'Đã hủy đặt phòng và lập phiếu chi hoàn cọc ' . vnd($hoan) . ' ₫.' : 'Đã hủy đặt phòng.');
        } elseif ($a === 'delete' && $admin) {
            foreach ($items as $l) {
                if ($l['loai'] === 'hang') {
                    $pdo->prepare('UPDATE items SET ton_kho=ton_kho+? WHERE id=?')->execute([$l['so_luong'], $l['item_id']]);
                }
            }
            $pdo->prepare('UPDATE cash_vouchers SET active=0 WHERE booking_id=?')->execute([$id]);
            $pdo->prepare('DELETE FROM bookings WHERE id=?')->execute([$id]);
            flash('Đã xóa hoàn toàn phiếu đặt phòng.');
            $to = 'bookings.php';
        }
        $pdo->commit();
    } catch (Exception $x) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash($x instanceof PDOException ? 'Lỗi cơ sở dữ liệu.' : $x->getMessage(), true);
    }
    go($to);
}

$all = $pdo->query('SELECT id, ten, loai, gia_ban, ton_kho FROM items WHERE active=1 ORDER BY loai, ten')->fetchAll();
$quy = '<select name="quy"><option value="tien_mat">Tiền mặt</option><option value="ngan_hang">Chuyển khoản</option></select>';
ltop($b['ma'] . ' – Chi tiết', 'ds'); ?>

<div class="bar no-print">
  <h1><?= e($b['ma']) ?> · <?= e($b['khach']) ?></h1>
  <span class="tag <?= $st === 'dang_o' ? 'cs' : ($st === 'da_dat' ? 'cd' : 'ct') ?>"><?= BT[$st] ?></span>
  <span class="sp"></span>
  <button type="button" class="gy" onclick="window.print()">In hóa đơn</button>
  <?php if ($st === 'da_dat'): ?>
    <form method="post"><?= csrf() ?><button class="g" name="a" value="checkin">Nhận phòng (Check-in)</button></form>
    <button type="button" class="rd" onclick="dlgCancel.showModal()">Hủy đặt phòng</button>
  <?php endif; ?>
  <?php if ($admin): ?>
    <form method="post"><?= csrf() ?><button class="rd" name="a" value="delete" onclick="return confirm('Xóa hẳn đặt phòng này và hủy các phiếu thu liên quan?')">Xóa phiếu</button></form>
  <?php endif; ?>
</div>

<div class="two">
<div>
  <div class="card print-area">
    <div class="print-only" style="text-align:center;border-bottom:1px dashed #999;padding-bottom:8px;margin-bottom:8px">
      <strong style="font-size:1.2rem"><?= e(setting('ten_ks', 'KHÁCH SẠN BEARMIN')) ?></strong><br>
      <small><?= e(setting('dia_chi_ks')) ?> · ĐT: <?= e(setting('sdt_ks')) ?></small><br>
      <b>HÓA ĐƠN THANH TOÁN (<?= e($b['ma']) ?>)</b>
    </div>

    <div>Phòng: <b><?= e($b['phong']) ?></b> (<?= e($b['hang']) ?>) · <?= HT_T[$b['hinh_thuc']] ?? '' ?></div>
    <div>Khách hàng: <b><?= e($b['khach']) ?></b> · ĐT: <?= e($b['dien_thoai'] ?: '—') ?></div>
    <div>Nhận phòng: <b><?= date('d/m/Y H:i', strtotime($vaoTinh)) ?></b> <?= $b['vao_thuc'] ? '<small class="mu">(thực tế)</small>' : '' ?></div>
    <div>Trả phòng: <b><?= date('d/m/Y H:i', strtotime($b['ra_thuc'] ?: $b['ra'])) ?></b> <?= $b['ra_thuc'] ? '<small class="mu">(thực tế)</small>' : '<small class="mu">(dự kiến)</small>' ?></div>
    <?php if ($b['ghi_chu']): ?><div class="mu">Ghi chú: <?= e($b['ghi_chu']) ?></div><?php endif; ?>
  </div>

  <div class="card tw print-area">
    <table>
      <tr><th>Nội dung</th><th>SL</th><th>Đơn giá</th><th>Thành tiền</th><th class="no-print"></th></tr>
      <tr>
        <td>Tiền phòng (<?= HT_T[$b['hinh_thuc']] ?? '' ?>)</td>
        <td><?= $sl ?></td>
        <td><?= vnd($dg) ?></td>
        <td><?= vnd($tp) ?></td>
        <td class="no-print"></td>
      </tr>
      <?php if ($pt > 0): ?>
      <tr>
        <td>Phụ thu <?= ($b['ly_do_dieu_chinh'] ?: $ptNote) ? '(' . e($b['ly_do_dieu_chinh'] ?: $ptNote) . ')' : '' ?></td>
        <td>1</td><td><?= vnd($pt) ?></td><td><?= vnd($pt) ?></td><td class="no-print"></td>
      </tr>
      <?php endif; ?>
      <?php foreach ($items as $l): ?>
      <tr>
        <td><?= e($l['ten']) ?></td>
        <td><?= $l['so_luong'] ?></td>
        <td><?= vnd($l['don_gia']) ?></td>
        <td><?= vnd($l['so_luong'] * $l['don_gia']) ?></td>
        <td class="no-print"><?php if ($live): ?><form method="post"><?= csrf() ?><input type="hidden" name="a" value="item_del"><input type="hidden" name="lid" value="<?= $l['id'] ?>"><button class="rd" style="padding:3px 8px">×</button></form><?php endif; ?></td>
      </tr>
      <?php endforeach; ?>
      <?php if ($gg > 0): ?>
      <tr><td colspan="3">Giảm giá <?= $b['ly_do_dieu_chinh'] ? '(' . e($b['ly_do_dieu_chinh']) . ')' : '' ?></td><td>-<?= vnd($gg) ?></td><td class="no-print"></td></tr>
      <?php endif; ?>
      <tr><th colspan="3">Tổng thanh toán</th><th><?= vnd($tien) ?> ₫</th><th class="no-print"></th></tr>
      <tr><td colspan="3">Đã thu (thực nhận)</td><td><?= vnd($paidNet) ?> ₫</td><td class="no-print"></td></tr>
      <tr><th colspan="3">Còn phải thu</th><th style="color:#c62828"><?= vnd($con) ?> ₫</th><th class="no-print"></th></tr>
    </table>
  </div>

  <div class="card no-print">
    <b>Lịch sử thu / chi của phiếu này</b>
    <?php foreach ($pays as $p): ?>
      <div>
        <span class="tag <?= $p['loai'] === 'thu' ? 'cs' : 'bad' ?>"><?= $p['loai'] === 'thu' ? 'Thu' : 'Chi' ?></span>
        <?= e($p['ma']) ?> · <?= date('d/m H:i', strtotime($p['thoi_gian'])) ?> · <?= $p['quy'] === 'tien_mat' ? 'Tiền mặt' : 'Chuyển khoản' ?> · <b><?= vnd($p['gia_tri']) ?> ₫</b>
        <?php if ($p['ghi_chu']): ?><small class="mu">(<?= e($p['ghi_chu']) ?>)</small><?php endif; ?>
      </div>
    <?php endforeach; if (!$pays): ?><span class="mu">Chưa phát sinh giao dịch tiền.</span><?php endif; ?>
  </div>
</div>

<div class="no-print">
  <?php if ($live): ?>
  <form method="post" class="card"><?= csrf() ?><input type="hidden" name="a" value="item">
    <b>Thêm sản phẩm / dịch vụ</b>
    <label>Sản phẩm / Dịch vụ
      <select name="item_id">
        <?php foreach ($all as $i): ?>
          <option value="<?= $i['id'] ?>"><?= e($i['ten']) ?> – <?= vnd($i['gia_ban']) ?> ₫<?= $i['loai'] === 'hang' ? ' (tồn ' . $i['ton_kho'] . ')' : '' ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Số lượng<input type="number" name="so_luong" min="1" value="1"></label>
    <div><button class="g">Thêm vào hóa đơn</button></div>
  </form>

  <form method="post" class="card"><?= csrf() ?><input type="hidden" name="a" value="pay">
    <b>Thu thêm tiền / Đặt cọc</b>
    <div class="two">
      <label>Số tiền (₫)<input type="number" name="so_tien" min="1" value="<?= $con ?>"></label>
      <label>Hình thức<?= $quy ?></label>
    </div>
    <div><button class="g">Lập phiếu thu</button></div>
  </form>

  <details class="card">
    <summary style="cursor:pointer;font-weight:700;color:#0f5c57">Điều chỉnh phụ thu / giảm giá</summary>
    <form method="post" style="display:grid;gap:10px;margin-top:10px"><?= csrf() ?><input type="hidden" name="a" value="adjust">
      <div class="two">
        <label>Phụ thu (₫)<input type="number" name="phu_thu" min="0" value="<?= $pt ?>"></label>
        <label>Giảm giá (₫)<input type="number" name="giam_gia" min="0" value="<?= $gg ?>"></label>
      </div>
      <label>Lý do điều chỉnh<input name="ly_do_dieu_chinh" value="<?= e($b['ly_do_dieu_chinh'] ?: $ptNote) ?>" placeholder="VD: Nhận sớm 2h, khách thân thiết..."></label>
      <div><button class="gy">Lưu điều chỉnh</button></div>
    </form>
  </details>
  <?php endif; ?>

  <?php if ($st === 'dang_o'): ?>
  <form method="post" class="card" style="border-color:#0a6fd0"><?= csrf() ?><input type="hidden" name="a" value="checkout">
    <b>Trả phòng (Check-out)</b>
    <p style="margin:0">Hệ thống sẽ thu nốt <b><?= vnd($con) ?> ₫</b> và chuyển phòng sang trạng thái <b>Chưa dọn</b>.</p>
    <label>Hình thức thu tiền<?= $quy ?></label>
    <div><button class="bl" onclick="return confirm('Xác nhận trả phòng và thanh toán <?= vnd($con) ?> ₫?')">Hoàn tất trả phòng</button></div>
  </form>
  <?php endif; ?>

  <div class="card">
    <b>Người lưu trú (khai báo tạm trú: <?= count($guests) ?>)</b>
    <?php foreach ($guests as $g): ?>
      <div><?= e($g['ho_ten']) ?> · <span class="mu"><?= e(trim($g['loai_giay_to'] . ' ' . $g['so_giay_to'])) ?></span> · <span class="tag <?= $g['active'] ? '' : 'cs' ?>"><?= $g['active'] ? 'Chưa khai báo' : 'Đã khai báo' ?></span></div>
    <?php endforeach; ?>
    <?php if ($live): ?>
    <details><summary style="cursor:pointer;color:#0a6fd0">+ Thêm người ở cùng phòng</summary>
      <form method="post" style="display:grid;gap:8px;margin-top:8px"><?= csrf() ?><input type="hidden" name="a" value="guest">
        <input name="ho_ten" placeholder="Họ và tên *" required>
        <div class="two">
          <select name="gioi_tinh"><option value="nam">Nam</option><option value="nu">Nữ</option><option value="khac">Khác</option></select>
          <input name="ngay_sinh" type="date" title="Ngày sinh">
        </div>
        <input name="quoc_tich" value="Việt Nam" placeholder="Quốc tịch">
        <input name="dia_chi" placeholder="Địa chỉ thường trú">
        <div class="two">
          <select name="loai_giay_to"><option>CCCD</option><option>Hộ chiếu</option><option>CMND</option><option>Khác</option></select>
          <input name="so_giay_to" placeholder="Số giấy tờ">
        </div>
        <input name="ly_do" value="Du lịch" placeholder="Lý do lưu trú">
        <div><button class="g">Lưu người lưu trú</button></div>
      </form>
    </details>
    <?php endif; ?>
  </div>
</div>
</div>

<?php if ($st === 'da_dat'): ?>
<dialog id="dlgCancel">
  <form method="post"><?= csrf() ?><input type="hidden" name="a" value="cancel">
    <h3>Hủy đặt phòng <?= e($b['ma']) ?></h3>
    <p style="margin:0">Khách đã thanh toán/cọc: <b><?= vnd($paidNet) ?> ₫</b>.</p>
    <label>Số tiền hoàn lại cho khách (nhập 0 nếu giữ cọc)
      <input type="number" name="tien_hoan" min="0" max="<?= $paidNet ?>" value="<?= $paidNet ?>">
    </label>
    <label>Quỹ chi hoàn tiền
      <select name="quy_hoan"><option value="tien_mat">Tiền mặt</option><option value="ngan_hang">Chuyển khoản</option></select>
    </label>
    <div class="bt">
      <button class="rd">Xác nhận hủy đặt</button>
      <button type="button" class="gy" onclick="dlgCancel.close()">Đóng</button>
    </div>
  </form>
</dialog>
<?php endif; ?>
<?php bottom();
