<?php
// Cấu hình lõi, kết nối CSDL, xác thực, tính giá phòng, sổ quỹ và giao diện dùng chung
date_default_timezone_set('Asia/Ho_Chi_Minh');
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

$DB_HOST = getenv('DB_HOST') ?: 'sql308.infinityfree.com';
$DB_NAME = getenv('DB_NAME') ?: 'if0_43584015_web1ksql';
$DB_USER = getenv('DB_USER') ?: 'if0_43584015';
$DB_PASS = getenv('DB_PASS') ?: 'LCyQ4wNFbv';

try {
    $pdo = new PDO("mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4", $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    if (!$pdo->query('SELECT 1 FROM users LIMIT 1')->fetch()) {
        $s = $pdo->prepare('INSERT INTO users (username, pass, ho_ten, vai_tro) VALUES (?,?,?,?)');
        foreach ([['admin', 'Quản trị viên', 'admin'], ['letan', 'Lễ tân ca 1', 'letan']] as [$u, $n, $r]) {
            $s->execute([$u, password_hash('123456', PASSWORD_DEFAULT), $n, $r]);
        }
    }
} catch (PDOException $x) {
    die('Không kết nối được CSDL. Hãy bật MySQL trong XAMPP và import file database.sql.');
}

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function vnd($n) { return number_format((int)$n, 0, ',', '.'); }
function go($u) { header("Location: $u"); exit; }
function flash($m, $bad = false) { $_SESSION['fl'] = [$m, $bad]; }
function csrf() { $_SESSION['t'] ??= bin2hex(random_bytes(16)); return '<input type="hidden" name="t" value="' . $_SESSION['t'] . '">'; }
function verify() {
    if (!hash_equals($_SESSION['t'] ?? '', $_POST['t'] ?? '')) {
        http_response_code(403);
        die('Phiên làm việc không hợp lệ, hãy tải lại trang.');
    }
}
function need($admin = false) {
    if (empty($_SESSION['u'])) go('login.php');
    if ($admin && ($_SESSION['u']['vai_tro'] ?? '') !== 'admin') go('letan.php');
}
function is_admin() { return ($_SESSION['u']['vai_tro'] ?? '') === 'admin'; }

function logo($c = '#0a7bd6') {
    return '<svg width="32" height="32" viewBox="0 0 40 40" aria-hidden="true"><g fill="' . $c . '"><circle cx="9" cy="9" r="6"/><circle cx="31" cy="9" r="6"/><circle cx="20" cy="22" r="15"/></g><g fill="#fff"><circle cx="14" cy="19" r="2"/><circle cx="26" cy="19" r="2"/><ellipse cx="20" cy="27" rx="5" ry="3.5"/></g></svg>';
}

function tabs() {
    $o = '';
    foreach (['room_types.php' => 'Hạng phòng', 'rooms.php' => 'Danh sách phòng'] as $h => $l) {
        $o .= '<a class="tab' . (basename($_SERVER['SCRIPT_NAME']) === $h ? ' on' : '') . '" href="' . $h . '">' . $l . '</a>';
    }
    return $o;
}

const TT_P = ['co_khach' => 'Có khách', 'chua_don' => 'Chưa dọn', 'bao_tri' => 'Bảo trì', 'trong' => 'Trống'];
const BT   = ['da_dat' => 'Đã đặt', 'dang_o' => 'Đang ở', 'da_tra' => 'Đã trả', 'da_huy' => 'Đã hủy'];
const HT_T = ['ngay' => 'Theo ngày', 'dem' => 'Qua đêm', 'gio' => 'Theo giờ'];

function setting($k, $default = '') {
    static $s;
    $s ??= $GLOBALS['pdo']->query('SELECT k, v FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR);
    return $s[$k] ?? $default;
}

function vn_plain($s): string {
    $s = mb_strtolower(trim((string)$s), 'UTF-8');
    $map = [
        'a' => ['à','á','ạ','ả','ã','â','ầ','ấ','ậ','ẩ','ẫ','ă','ằ','ắ','ặ','ẳ','ẵ'],
        'e' => ['è','é','ẹ','ẻ','ẽ','ê','ề','ế','ệ','ể','ễ'],
        'i' => ['ì','í','ị','ỉ','ĩ'],
        'o' => ['ò','ó','ọ','ỏ','õ','ô','ồ','ố','ộ','ổ','ỗ','ơ','ờ','ớ','ợ','ở','ỡ'],
        'u' => ['ù','ú','ụ','ủ','ũ','ư','ừ','ứ','ự','ử','ữ'],
        'y' => ['ỳ','ý','ỵ','ỷ','ỹ'],
        'd' => ['đ'],
    ];
    foreach ($map as $ascii => $chars) {
        $s = str_replace($chars, $ascii, $s);
    }
    return preg_replace('/\s+/u', ' ', $s) ?? $s;
}

function fuzzy_match($haystack, $query): bool {
    $q = vn_plain($query);
    if ($q === '') return true;
    $h = vn_plain($haystack);
    foreach (explode(' ', $q) as $w) {
        if ($w !== '' && mb_strpos($h, $w, 0, 'UTF-8') === false) {
            return false;
        }
    }
    return true;
}

/**
- Tính tiền phòng & phụ thu nhận sớm / trả muộn.
- Trả về: [so_luong, don_gia, tien_co_ban, phu_thu_tu_dong, ghi_chu_phu_thu]
 */
function tien_phong(array $t, string $mode, string $vao, string $ra): array {
    $tsVao = strtotime($vao);
    $tsRa  = strtotime($ra);
    $m = (int)max(0, ($tsRa - $tsVao) / 60);
    $gioQua  = (int)setting('gio_qua', 30);
    $ngayQua = (int)setting('ngay_qua', 6);
    $phuThu = 0;
    $notes = [];

    if ($mode === 'gio') {
        $n = max(1, intdiv($m, 60) + ($m % 60 > $gioQua ? 1 : 0));
        $dg = (int)($t['gia_gio'] ?? 0);
        return [$n, $dg, $n * $dg, 0, ''];
    }

    if ($mode === 'dem') {
        $dg = (int)(($t['gia_dem'] ?? 0) ?: ($t['gia_ngay'] ?? 0));
        $demDen = setting('dem_den', '11:00');
        $mocTra = strtotime(date('Y-m-d', $tsRa) . ' ' . $demDen);
        if (date('Y-m-d', $tsRa) === date('Y-m-d', $tsVao)) {
            $mocTra = strtotime('+1 day', $mocTra);
        }
        $n = max(1, (int)ceil($m / 1440));
        if ($tsRa > $mocTra && ($t['phu_thu_muon'] ?? 0) > 0) {
            $treGio = (int)ceil(($tsRa - $mocTra) / 3600);
            if ($treGio >= $ngayQua) {
                $n++;
                $notes[] = "Quá {$treGio}h tính thêm 1 đêm";
            } else {
                $phuThu += $treGio * (int)$t['phu_thu_muon'];
                $notes[] = "Trả muộn {$treGio}h";
            }
        }
        return [$n, $dg, $n * $dg, $phuThu, implode(', ', $notes)];
    }

    // Theo ngày
    $dg = (int)($t['gia_ngay'] ?? 0);
    $h = (int)ceil($m / 60);
    $n = max(1, intdiv($h, 24) + ($h % 24 > $ngayQua ? 1 : 0));

    // Phụ thu nhận sớm trước giờ quy định (nếu lưu trú >= 1 ngày và có cấu hình phụ thu)
    $ngayTu = setting('ngay_tu', '14:00');
    $mocNhan = strtotime(date('Y-m-d', $tsVao) . ' ' . $ngayTu);
    if ($tsVao < $mocNhan && ($t['phu_thu_som'] ?? 0) > 0) {
        $somGio = (int)floor(($mocNhan - $tsVao) / 3600);
        if ($somGio >= 1 && $somGio <= 6) {
            $phuThu += $somGio * (int)$t['phu_thu_som'];
            $notes[] = "Nhận sớm {$somGio}h";
        }
    }

    // Phụ thu trả muộn sau giờ quy định
    $ngayDen = setting('ngay_den', '12:00');
    $mocTra = strtotime(date('Y-m-d', $tsRa) . ' ' . $ngayDen);
    if ($tsRa > $mocTra && ($t['phu_thu_muon'] ?? 0) > 0) {
        $treGio = (int)ceil(($tsRa - $mocTra) / 3600);
        if ($treGio >= 1 && $treGio <= $ngayQua) {
            $phuThu += $treGio * (int)$t['phu_thu_muon'];
            $notes[] = "Trả muộn {$treGio}h";
        }
    }

    return [$n, $dg, $n * $dg, $phuThu, implode(', ', $notes)];
}

/**
- Ghi phiếu thu hoặc chi vào sổ quỹ
 */
function ghi_so_quy(PDO $pdo, string $loai, int $tien, string $quy, string $doiTuong, string $ghiChu, ?int $bid = null, ?int $pid = null, ?int $typeId = null): void {
    if ($tien <= 0) return;
    $loai = $loai === 'chi' ? 'chi' : 'thu';
    $quy  = $quy === 'ngan_hang' ? 'ngan_hang' : 'tien_mat';
    if (!$typeId) {
        $s = $pdo->prepare('SELECT id FROM cash_types WHERE loai=? AND active=1 ORDER BY id LIMIT 1');
        $s->execute([$loai]);
        $typeId = $s->fetchColumn() ?: null;
    }
    $uid = $_SESSION['u']['id'] ?? null;
    $pdo->prepare('INSERT INTO cash_vouchers (thoi_gian, loai, type_id, gia_tri, quy, doi_tuong, ghi_chu, booking_id, purchase_id, nguoi_tao) VALUES (NOW(),?,?,?,?,?,?,?,?,?)')
        ->execute([$loai, $typeId, $tien, $quy, $doiTuong ?: null, $ghiChu ?: null, $bid, $pid, $uid]);
    $id = (int)$pdo->lastInsertId();
    $prefix = ($loai === 'thu' ? 'PT' : 'PC') . ($quy === 'tien_mat' ? 'TM' : 'NH');
    $pdo->prepare("UPDATE cash_vouchers SET ma=CONCAT(?,LPAD(id,6,'0')) WHERE id=?")->execute([$prefix, $id]);
}

function thu_tien(PDO $pdo, int $bid, int $tien, string $quy, string $ten, string $gc): void {
    ghi_so_quy($pdo, 'thu', $tien, $quy, $ten, $gc, $bid, null, null);
}

/**
- Danh sách phòng kèm trạng thái thực tế
 */
function ds_phong(PDO $pdo): array {
    $r = $pdo->query("SELECT rooms.id, rooms.ten, rooms.tinh_trang, rooms.ghi_chu, areas.ten AS khu,
        room_types.id AS type_id, room_types.ten AS hang, room_types.gia_gio, room_types.gia_ngay, room_types.gia_dem, room_types.suc_chua,
        cb.id AS cur_id, cb.ma AS cur_ma, cc.ten AS cur_khach, cc.dien_thoai AS cur_sdt, cb.vao AS cur_vao, cb.ra AS cur_ra, cb.hinh_thuc AS cur_ht,
        (SELECT COUNT(*) FROM bookings b WHERE b.room_id=rooms.id AND b.trang_thai='da_dat' AND DATE(b.vao)=CURDATE()) AS den_nay,
        (SELECT MAX(b.ra_thuc) FROM bookings b WHERE b.room_id=rooms.id AND b.trang_thai='da_tra') AS last_out
        FROM rooms
        LEFT JOIN areas ON areas.id=rooms.area_id
        JOIN room_types ON room_types.id=rooms.type_id
        LEFT JOIN bookings cb ON cb.room_id=rooms.id AND cb.trang_thai='dang_o'
        LEFT JOIN customers cc ON cc.id=cb.customer_id
        WHERE rooms.active=1
        ORDER BY areas.ten ASC, rooms.ten ASC")->fetchAll();
    $now = time();
    foreach ($r as &$x) {
        if ($x['cur_id']) {
            $x['tt'] = 'co_khach';
            $x['qua_gio'] = strtotime($x['cur_ra']) < $now;
        } elseif ($x['tinh_trang'] === 'bao_tri') {
            $x['tt'] = 'bao_tri';
            $x['qua_gio'] = false;
        } elseif ($x['tinh_trang'] === 'chua_don') {
            $x['tt'] = 'chua_don';
            $x['qua_gio'] = false;
        } else {
            $x['tt'] = 'trong';
            $x['qua_gio'] = false;
        }
    }
    unset($x);
    return $r;
}

function top($title, $page) {
    $f = $_SESSION['fl'] ?? null; unset($_SESSION['fl']);
    $nav = [
        'index' => ['Tổng quan', 'index.php'],
        'phong' => ['Phòng', 'room_types.php'],
        'hang'  => ['Hàng hóa', 'items.php'],
        'gd'    => ['Giao dịch', 'bookings.php'],
        'dt'    => ['Đối tác', 'customers.php'],
        'tt'    => ['Tạm trú', 'tamtru.php'],
        'nv'    => ['Nhân viên', 'nhanvien.php'],
        'sq'    => ['Sổ quỹ', 'cashbook.php'],
    ];
    $dd = [
        'phong' => ['room_types.php' => 'Hạng phòng', 'rooms.php' => 'Danh sách phòng', 'areas.php' => 'Khu vực (tầng)'],
        'gd'    => ['bookings.php' => 'Đặt phòng & thanh toán', 'nhap_hang.php' => 'Nhập hàng kho'],
        'dt'    => ['customers.php' => 'Khách hàng', 'suppliers.php' => 'Nhà cung cấp'],
    ]; ?>
<!DOCTYPE html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> – <?= e(setting('ten_ks', 'Bearmin')) ?></title><link rel="stylesheet" href="assets/style.css"><script src="assets/dt.js" defer></script></head><body>
<header class="hd"><?= logo() ?><b><?= e(setting('ten_ks', 'Bearmin')) ?></b><span class="sp"></span>
<span class="mu hide-sm">Xin chào, <b><?= e($_SESSION['u']['ho_ten'] ?? '') ?></b></span>
<a href="logout.php">Đăng xuất</a></header>
<nav class="nb"><?php foreach ($nav as $k => [$l, $h]): ?><div class="mi <?= $k === $page ? 'on' : '' ?>">
<a href="<?= $h ?>"><?= $l ?></a>
<?php if (isset($dd[$k])): ?><div class="dd"><?php foreach ($dd[$k] as $h2 => $l2): ?><a href="<?= $h2 ?>"><?= e($l2) ?></a><?php endforeach; ?></div><?php endif; ?>
</div><?php endforeach; ?><span class="sp"></span><a class="lt" href="letan.php">Màn hình Lễ tân →</a></nav>
<main class="w"><?php if ($f): ?><p class="msg <?= $f[1] ? 'bad' : '' ?>"><?= e($f[0]) ?></p><?php endif;
}

function ltop($title, $page) {
    $f = $_SESSION['fl'] ?? null; unset($_SESSION['fl']);
    $nav = [
        'letan' => ['Sơ đồ phòng', 'letan.php'],
        'lich'  => ['Lịch phòng', 'lich.php'],
        'dat'   => ['+ Đặt phòng', 'datphong.php'],
        'ds'    => ['Danh sách đặt', 'bookings.php'],
        'bp'    => ['Buồng phòng', 'buongphong.php'],
    ]; ?>
<!DOCTYPE html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> – <?= e(setting('ten_ks', 'Bearmin')) ?></title><link rel="stylesheet" href="assets/style.css"><script src="assets/dt.js" defer></script></head><body>
<header class="gb"><?= logo('#fff') ?><b><?= e(setting('ten_ks', 'Bearmin')) ?></b>
<?php foreach ($nav as $k => [$l, $h]): ?><a class="gl <?= $k === $page ? 'on' : '' ?>" href="<?= $h ?>"><?= $l ?></a><?php endforeach; ?>
<span class="sp"></span>
<?php if (is_admin()): ?><a href="index.php">Quản lý</a><?php endif; ?><a href="logout.php">Đăng xuất</a></header>
<main class="w"><?php if ($f): ?><p class="msg <?= $f[1] ? 'bad' : '' ?>"><?= e($f[0]) ?></p><?php endif;
}

function bottom() { echo '</main></body></html>'; }