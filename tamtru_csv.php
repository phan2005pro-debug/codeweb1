<?php
require 'config.php'; need(true);
$sql = "SELECT g.ho_ten, g.gioi_tinh, g.ngay_sinh, g.quoc_tich, g.dia_chi, g.loai_giay_to, g.so_giay_to, g.ly_do, r.ten, g.vao, g.ra, IF(g.active,'Chưa khai báo','Đã khai báo')
  FROM stay_guests g LEFT JOIN rooms r ON r.id=g.room_id";
$params = [];
if (isset($_GET['st']) && in_array($_GET['st'], ['0', '1'], true)) {
    $sql .= ' WHERE g.active=?';
    $params[] = (int)$_GET['st'];
}
$sql .= ' ORDER BY g.vao DESC';
$s = $pdo->prepare($sql);
$s->execute($params);
$rows = $s->fetchAll(PDO::FETCH_NUM);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="khai-bao-luu-tru-' . date('Ymd') . '.csv"');
echo "\xEF\xBB\xBF";
$o = fopen('php://output', 'w');
fputcsv($o, ['Họ và tên', 'Giới tính', 'Ngày sinh', 'Quốc tịch', 'Địa chỉ thường trú', 'Loại giấy tờ', 'Số giấy tờ', 'Lý do lưu trú', 'Phòng', 'Ngày giờ đến', 'Ngày giờ đi', 'Trạng thái'], ',', '"', '');
foreach ($rows as $r) {
    $r[1] = ['nam' => 'Nam', 'nu' => 'Nữ', 'khac' => 'Khác'][$r[1]] ?? $r[1];
    fputcsv($o, array_map(fn($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v, $r), ',', '"', '');
}
