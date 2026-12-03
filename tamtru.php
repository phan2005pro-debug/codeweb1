<?php
require 'config.php'; require 'crud.php'; need(true);
$rooms = $pdo->query('SELECT id, ten FROM rooms ORDER BY ten')->fetchAll(PDO::FETCH_KEY_PAIR);
crud([
    'title' => 'Khai báo lưu trú (tạm trú)', 'page' => 'tt', 'table' => 'stay_guests', 'search' => ['ho_ten', 'so_giay_to'],
    'st' => ['Chưa khai báo', 'Đã khai báo'], 'tg' => ['Đánh dấu đã khai báo', 'Chuyển lại chưa khai báo'],
    'tabs' => '<a class="tab" href="tamtru_csv.php?st=1">Xuất Excel: chưa khai báo</a><a class="tab" href="tamtru_csv.php">Xuất Excel: tất cả</a>',
    'sql' => "SELECT stay_guests.*, DATE_FORMAT(stay_guests.vao,'%Y-%m-%dT%H:%i') AS vao, DATE_FORMAT(stay_guests.ra,'%Y-%m-%dT%H:%i') AS ra,
      IF(stay_guests.gioi_tinh='nam','Nam',IF(stay_guests.gioi_tinh='nu','Nữ','Khác')) AS gt,
      CONCAT_WS(' ', stay_guests.loai_giay_to, stay_guests.so_giay_to) AS giay_to,
      CONCAT_WS(' → ', DATE_FORMAT(stay_guests.vao,'%d/%m/%Y %H:%i'), DATE_FORMAT(stay_guests.ra,'%d/%m/%Y %H:%i')) AS luu_tru, rooms.ten AS phong
      FROM stay_guests LEFT JOIN rooms ON rooms.id=stay_guests.room_id",
    'cols' => ['ho_ten' => 'Họ và tên', 'gt' => 'Giới tính', 'ngay_sinh' => 'Ngày sinh', 'quoc_tich' => 'Quốc tịch', 'giay_to' => 'Giấy tờ', 'phong' => 'Phòng', 'luu_tru' => 'Thời gian lưu trú', 'ly_do' => 'Lý do'],
    'fields' => [
        'ho_ten' => ['Họ và tên', 'text', 1],
        'gioi_tinh' => ['Giới tính', 'select', 1, ['nam' => 'Nam', 'nu' => 'Nữ', 'khac' => 'Khác']],
        'ngay_sinh' => ['Ngày sinh', 'date'],
        'quoc_tich' => ['Quốc tịch', 'text'],
        'dia_chi' => ['Địa chỉ thường trú', 'text'],
        'loai_giay_to' => ['Loại giấy tờ', 'select', 0, ['CCCD' => 'CCCD', 'Hộ chiếu' => 'Hộ chiếu', 'CMND' => 'CMND', 'Khác' => 'Khác']],
        'so_giay_to' => ['Số giấy tờ', 'text'],
        'ly_do' => ['Lý do lưu trú', 'text'],
        'room_id' => ['Phòng', 'select', 0, $rooms],
        'vao' => ['Ngày giờ đến', 'datetime-local'],
        'ra' => ['Ngày giờ đi', 'datetime-local'],
        'ghi_chu' => ['Ghi chú', 'text'],
    ],
]);
