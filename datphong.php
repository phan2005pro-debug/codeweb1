<?php
require 'config.php'; need();

$vao0 = $_GET['vao'] ?? date('Y-m-d\TH:i');
$ra0  = $_GET['ra']  ?? (date('Y-m-d', strtotime('+1 day')) . 'T' . (setting('ngay_den') ?: '12:00'));

$rooms = $pdo->query('SELECT rooms.id, rooms.ten, rooms.tinh_trang, areas.ten AS khu, room_types.ten AS hang, room_types.gia_gio, room_types.gia_ngay, room_types.gia_dem, room_types.phu_thu_som, room_types.phu_thu_muon FROM rooms LEFT JOIN areas ON areas.id=rooms.area_id JOIN room_types ON room_types.id=rooms.type_id WHERE rooms.active=1 ORDER BY rooms.ten')->fetchAll();
$khach = $pdo->query('SELECT id, ma, ten, dien_thoai, dia_chi, ngay_sinh, cccd, gioi_tinh, quoc_tich, loai_giay_to FROM customers WHERE active=1 ORDER BY id DESC LIMIT 500')->fetchAll();

// Kiểm tra phòng nào đang bận trong khoảng [vao0, ra0] để đánh dấu trên dropdown
$busyIds = [];
$dVaoCheck = DateTime::createFromFormat('Y-m-d\TH:i', $vao0);
$dRaCheck  = DateTime::createFromFormat('Y-m-d\TH:i', $ra0);
if ($dVaoCheck && $dRaCheck && $dRaCheck > $dVaoCheck) {
    $sb = $pdo->prepare("SELECT DISTINCT room_id FROM bookings WHERE trang_thai IN ('da_dat','dang_o') AND ? < GREATEST(ra, IF(trang_thai='dang_o', NOW(), ra)) AND ? > vao");
    $sb->execute([$dVaoCheck->format('Y-m-d H:i:00'), $dRaCheck->format('Y-m-d H:i:00')]);
    $busyIds = array_map('intval', $sb->fetchAll(PDO::FETCH_COLUMN));
}

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify();
    $p = fn($k) => trim($_POST[$k] ?? '');
    $rid = (int)$p('room_id');
    $mode = isset(HT_T[$p('hinh_thuc')]) ? $p('hinh_thuc') : 'ngay';
    $vao = DateTime::createFromFormat('Y-m-d\TH:i', $p('vao'));
    $ra  = DateTime::createFromFormat('Y-m-d\TH:i', $p('ra'));
    $room = null;
    foreach ($rooms as $r) if ($r['id'] == $rid) $room = $r;

    if ($p('ten') === '' || !$room || !$vao || !$ra || $ra <= $vao) {
        $err = 'Vui lòng nhập tên khách, chọn phòng và thời gian hợp lệ (giờ trả phải sau giờ nhận).';
    } else {
        $v = $vao->format('Y-m-d H:i:00');
        $o = $ra->format('Y-m-d H:i:00');
        $now = !empty($_POST['nhan_ngay']);
        try {
            $pdo->beginTransaction();
            $t = $pdo->prepare('SELECT tinh_trang FROM rooms WHERE id=? FOR UPDATE');
            $t->execute([$rid]);
            $tt = $t->fetchColumn();
            if ($tt === 'bao_tri') throw new Exception('Phòng này đang bảo trì, chưa thể nhận đặt phòng.');

            // Kiểm tra trùng lịch bao gồm cả khách đang ở quá giờ chưa trả
            $c = $pdo->prepare("SELECT c.ten, b.vao, b.ra, b.trang_thai FROM bookings b JOIN customers c ON c.id=b.customer_id
                WHERE b.room_id=? AND b.trang_thai IN ('da_dat','dang_o')
                AND ? < GREATEST(b.ra, IF(b.trang_thai='dang_o', NOW(), b.ra)) AND ? > b.vao LIMIT 1");
            $c->execute([$rid, $v, $o]);
            $x = $c->fetch();
            if ($x) {
                throw new Exception("Trùng lịch: {$room['ten']} đã có khách {$x['ten']} (" . BT[$x['trang_thai']] . ") từ " . date('d/m H:i', strtotime($x['vao'])) . ' đến ' . date('d/m H:i', strtotime($x['ra'])) . '.');
            }

            $oc = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE room_id=? AND trang_thai='dang_o'");
            $oc->execute([$rid]);
            if ($now && ($oc->fetchColumn() || $tt === 'chua_don')) {
                throw new Exception('Phòng đang có khách hoặc chưa dọn vệ sinh nên chưa thể nhận phòng ngay.');
            }

            $cid = false;
            if ($p('so_giay_to') !== '' || $p('dien_thoai') !== '') {
                $s = $pdo->prepare("SELECT id FROM customers WHERE (cccd<>'' AND cccd=?) OR (dien_thoai<>'' AND dien_thoai=?) LIMIT 1");
                $s->execute([$p('so_giay_to'), $p('dien_thoai')]);
                $cid = $s->fetchColumn();
            }
            $gt = in_array($p('gioi_tinh'), ['nam', 'nu', 'khac']) ? $p('gioi_tinh') : 'nam';
            $kv = [$p('ten'), $p('dien_thoai') ?: null, $p('dia_chi') ?: null, $p('ngay_sinh') ?: null, $p('so_giay_to') ?: null, $gt, $p('quoc_tich') ?: 'Việt Nam', $p('loai_giay_to') ?: null];
            if ($cid) {
                $pdo->prepare('UPDATE customers SET ten=?, dien_thoai=COALESCE(?,dien_thoai), dia_chi=COALESCE(?,dia_chi), ngay_sinh=COALESCE(?,ngay_sinh), cccd=COALESCE(?,cccd), gioi_tinh=?, quoc_tich=?, loai_giay_to=COALESCE(?,loai_giay_to) WHERE id=?')->execute([...$kv, $cid]);
            } else {
                $pdo->prepare('INSERT INTO customers (ten, dien_thoai, dia_chi, ngay_sinh, cccd, gioi_tinh, quoc_tich, loai_giay_to) VALUES (?,?,?,?,?,?,?,?)')->execute($kv);
                $cid = (int)$pdo->lastInsertId();
                $pdo->prepare("UPDATE customers SET ma=CONCAT('KH',LPAD(id,6,'0')) WHERE id=?")->execute([$cid]);
            }

            [$sl, $dg, $tp, $pt, $ptNote] = tien_phong($room, $mode, $v, $o);
            $tongDuKien = $tp + $pt;
            $pdo->prepare('INSERT INTO bookings (customer_id, room_id, hinh_thuc, vao, vao_thuc, ra, gia_phong, phu_thu, ly_do_dieu_chinh, ghi_chu, trang_thai, nguoi_tao) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([$cid, $rid, $mode, $v, $now ? date('Y-m-d H:i:s') : null, $o, $tp, $pt, $ptNote ?: null, $p('ghi_chu') ?: null, $now ? 'dang_o' : 'da_dat', $_SESSION['u']['id']]);
            $bid = (int)$pdo->lastInsertId();
            $maDp = 'DP' . str_pad((string)$bid, 6, '0', STR_PAD_LEFT);
            $pdo->prepare('UPDATE bookings SET ma=? WHERE id=?')->execute([$maDp, $bid]);

            $pdo->prepare('INSERT INTO stay_guests (booking_id, room_id, ho_ten, gioi_tinh, ngay_sinh, quoc_tich, dia_chi, loai_giay_to, so_giay_to, ly_do, vao, ra) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([$bid, $rid, $kv[0], $gt, $kv[3], $kv[6], $kv[2], $kv[7], $kv[4], $p('ly_do') ?: 'Du lịch', $v, $o]);

            $tra = ['coc' => intdiv($tongDuKien, 2), 'het' => $tongDuKien][$p('thanh_toan')] ?? 0;
            thu_tien($pdo, $bid, $tra, $p('quy'), $kv[0], ($p('thanh_toan') === 'coc' ? 'Cọc 50% ' : 'Thanh toán ') . $maDp);

            $pdo->commit();
            flash("Đã tạo phiếu đặt phòng $maDp.");
            go('dat.php?id=' . $bid);
        } catch (Exception $x) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $err = $x instanceof PDOException ? 'Lỗi cơ sở dữ liệu, vui lòng thử lại.' : $x->getMessage();
        }
    }
}

$v = fn($k, $d = '') => e($_POST[$k] ?? $d);
ltop('Đặt phòng mới', 'dat'); ?>
<h1>Đặt phòng / Nhận phòng</h1>
<?php if ($err): ?><p class="msg bad"><?= e($err) ?></p><?php endif; ?>

<form method="post" id="fm"><?= csrf() ?>
<div class="card"><b>1. Thông tin khách hàng</b>
  <div class="two">
    <label>Tìm nhanh khách cũ (nhập tên, SĐT hoặc CCCD)
      <input id="custSearch" placeholder="Gõ để lọc khách đã lưu..." oninput="filterCust(this.value)">
    </label>
    <label>Chọn khách từ danh sách
      <select id="custSel" onchange="fill(this.value)">
        <option value="">-- Khách mới --</option>
        <?php foreach ($khach as $k): ?>
          <option value="<?= $k['id'] ?>"><?= e($k['ten'] . ($k['dien_thoai'] ? ' · ' . $k['dien_thoai'] : '') . ($k['cccd'] ? ' · ' . $k['cccd'] : '')) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
  </div>
  <div class="two">
    <label>Họ và tên *<input name="ten" required value="<?= $v('ten') ?>"></label>
    <label>Điện thoại<input name="dien_thoai" type="tel" value="<?= $v('dien_thoai') ?>"></label>
    <label>Giới tính<select name="gioi_tinh"><option value="nam">Nam</option><option value="nu">Nữ</option><option value="khac">Khác</option></select></label>
    <label>Ngày sinh<input name="ngay_sinh" type="date" value="<?= $v('ngay_sinh') ?>"></label>
    <label>Quốc tịch<input name="quoc_tich" value="<?= $v('quoc_tich', 'Việt Nam') ?>"></label>
    <label>Địa chỉ thường trú<input name="dia_chi" value="<?= $v('dia_chi') ?>"></label>
    <label>Loại giấy tờ<select name="loai_giay_to"><option>CCCD</option><option>Hộ chiếu</option><option>CMND</option><option>Khác</option></select></label>
    <label>Số giấy tờ<input name="so_giay_to" value="<?= $v('so_giay_to') ?>"></label>
    <label>Lý do lưu trú<input name="ly_do" value="<?= $v('ly_do', 'Du lịch') ?>"></label>
    <label>Ghi chú đặt phòng<input name="ghi_chu" value="<?= $v('ghi_chu') ?>" placeholder="Yêu cầu thêm giường, tầng cao..."></label>
  </div>
</div>

<div class="card"><b>2. Hình thức thuê, thời gian & chọn phòng</b>
  <div class="opts">
    <label class="ra"><input type="radio" name="hinh_thuc" value="ngay" checked onchange="mode()">Thuê theo ngày</label>
    <label class="ra"><input type="radio" name="hinh_thuc" value="dem" onchange="mode()">Thuê qua đêm</label>
    <label class="ra"><input type="radio" name="hinh_thuc" value="gio" onchange="mode()">Thuê theo giờ</label>
  </div>
  <div class="two">
    <label>Nhận phòng<input type="datetime-local" name="vao" value="<?= $v('vao', $vao0) ?>" required onchange="calc()"></label>
    <label>Trả phòng<input type="datetime-local" name="ra" value="<?= $v('ra', $ra0) ?>" required onchange="calc()"></label>
  </div>
  <label>Chọn phòng (các phòng đang bận trong khung giờ mặc định được đánh dấu)
    <select name="room_id" onchange="calc()">
      <?php foreach ($rooms as $r):
          $busy = in_array((int)$r['id'], $busyIds, true);
          $stLabel = $r['tinh_trang'] === 'bao_tri' ? ' [Bảo trì]' : ($busy ? ' [Có thể trùng lịch]' : ($r['tinh_trang'] === 'chua_don' ? ' [Chưa dọn]' : ' [Trống]'));
      ?>
        <option value="<?= $r['id'] ?>" <?= $r['id'] == ($_POST['room_id'] ?? $_GET['room'] ?? 0) ? 'selected' : '' ?>>
          <?= e($r['ten'] . ' · ' . $r['khu'] . ' · ' . $r['hang'] . ' · ' . vnd($r['gia_gio']) . '/h · ' . vnd($r['gia_dem']) . '/đêm · ' . vnd($r['gia_ngay']) . '/ngày' . $stLabel) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </label>
  <p id="pv" class="note"></p>
</div>

<div class="card"><b>3. Thanh toán & nhận phòng</b>
  <div class="opts">
    <label class="ra"><input type="radio" name="thanh_toan" value="coc" checked onchange="calc()">Cọc trước 50%</label>
    <label class="ra"><input type="radio" name="thanh_toan" value="het" onchange="calc()">Thanh toán 100%</label>
    <label class="ra"><input type="radio" name="thanh_toan" value="sau" onchange="calc()">Chưa thu, thanh toán sau</label>
  </div>
  <div class="two">
    <label>Hình thức thu tiền<select name="quy"><option value="tien_mat">Tiền mặt</option><option value="ngan_hang">Chuyển khoản ngân hàng</option></select></label>
    <div style="display:flex;align-items:end">
      <label class="ra" style="padding:9px 0"><input type="checkbox" name="nhan_ngay" value="1">Khách nhận phòng ngay (Check-in)</label>
    </div>
  </div>
  <div><button class="g">Xác nhận đặt phòng</button></div>
</div>
</form>

<script>
const S={gio:<?= (int)setting('gio_qua', 30) ?>,ngay:<?= (int)setting('ngay_qua', 6) ?>,demDen:'<?= e(setting('dem_den', '11:00')) ?>',ngayTu:'<?= e(setting('ngay_tu', '14:00')) ?>',ngayDen:'<?= e(setting('ngay_den', '12:00')) ?>'};
const R=<?= json_encode($rooms, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
const K=<?= json_encode($khach, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
const f=fm, fmt=n=>n.toLocaleString('vi-VN')+' ₫';

function filterCust(q){
  q=q.toLowerCase().trim();
  for(const opt of custSel.options){
    if(!opt.value) continue;
    opt.hidden = q && !opt.text.toLowerCase().includes(q);
  }
}
function fill(id){
  const k=K.find(x=>x.id==id); if(!k) return;
  for(const n of ['ten','dien_thoai','dia_chi','ngay_sinh','quoc_tich','gioi_tinh','loai_giay_to']) if(k[n]!=null) f[n].value=k[n];
  f.so_giay_to.value=k.cccd||'';
}
function toLocalIso(d){ return new Date(d - d.getTimezoneOffset()*6e4).toISOString().slice(0,16); }
function mode(){
  const d = new Date(f.vao.value);
  if(isNaN(d)) return;
  if(f.hinh_thuc.value=='gio'){
    d.setHours(d.getHours()+2);
    f.ra.value = toLocalIso(d);
  }else if(f.hinh_thuc.value=='dem'){
    d.setDate(d.getDate()+1);
    const [hh,mm] = S.demDen.split(':');
    d.setHours(+hh||11, +mm||0, 0, 0);
    f.ra.value = toLocalIso(d);
  }else{
    d.setDate(d.getDate()+1);
    const [hh,mm] = S.ngayDen.split(':');
    d.setHours(+hh||12, +mm||0, 0, 0);
    f.ra.value = toLocalIso(d);
  }
  calc();
}
function calc(){
  const r=R.find(x=>x.id==f.room_id.value);
  const d1=new Date(f.vao.value), d2=new Date(f.ra.value);
  const m=(d2-d1)/6e4, ht=f.hinh_thuc.value;
  let n=0, t=0, pt=0;
  if(r && m>0){
    if(ht=='gio'){
      n=Math.max(1, Math.floor(m/60) + (m%60>S.gio?1:0));
      t=n*r.gia_gio;
    }else if(ht=='dem'){
      n=Math.max(1, Math.ceil(m/1440));
      t=n*(r.gia_dem||r.gia_ngay);
    }else{
      const h=Math.ceil(m/60);
      n=Math.max(1, Math.floor(h/24) + (h%24>S.ngay?1:0));
      t=n*r.gia_ngay;
    }
  }
  const tong=t+pt, p=f.thanh_toan.value, c=p=='coc'?Math.floor(tong/2):p=='het'?tong:0;
  const label = ht=='gio'?'giờ':(ht=='dem'?'đêm':'ngày');
  pv.textContent = m>0 ? `Dự tính: ${n} ${label} = ${fmt(tong)}. Thu ngay: ${fmt(c)}. Còn lại khi trả phòng: ${fmt(tong-c)}.` : 'Giờ trả phòng phải sau giờ nhận phòng.';
}
calc();
</script>
<?php bottom();
