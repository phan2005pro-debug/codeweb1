<?php
require 'config.php'; require 'crud.php'; need(true);
crud([
    'title' => 'Khách hàng', 'page' => 'dt', 'table' => 'customers', 'prefix' => 'KH', 'search' => ['ma', 'ten', 'dien_thoai', 'cccd'],
    'st' => ['Đang giao dịch', 'Ngừng giao dịch'], 'sql' => 'SELECT * FROM customers',
    'cols' => ['ma' => 'Mã KH', 'ten' => 'Tên khách hàng', 'dien_thoai' => 'Điện thoại', 'cccd' => 'Số giấy tờ', 'dia_chi' => 'Địa chỉ'],
    'fields' => [
        'ma' => ['Mã (để trống = tự động)', 'text'],
        'ten' => ['Tên khách hàng', 'text', 1],
        'dien_thoai' => ['Điện thoại', 'tel'],
        'email' => ['Email', 'email'],
        'dia_chi' => ['Địa chỉ', 'text'],
        'gioi_tinh' => ['Giới tính', 'select', 1, ['nam' => 'Nam', 'nu' => 'Nữ', 'khac' => 'Khác']],
        'ngay_sinh' => ['Ngày sinh', 'date'],
        'quoc_tich' => ['Quốc tịch', 'text'],
        'loai_giay_to' => ['Loại giấy tờ', 'select', 0, ['CCCD' => 'CCCD', 'Hộ chiếu' => 'Hộ chiếu', 'CMND' => 'CMND', 'Khác' => 'Khác']],
        'cccd' => ['Số giấy tờ (CCCD/Hộ chiếu)', 'text'],
        'ghi_chu' => ['Ghi chú', 'text'],
    ],
]);
