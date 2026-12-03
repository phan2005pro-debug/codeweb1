<?php
require 'config.php'; require 'crud.php'; need(true);
crud([
    'title' => 'Nhà cung cấp', 'page' => 'dt', 'table' => 'suppliers', 'prefix' => 'NCC', 'search' => ['ma', 'ten', 'dien_thoai'],
    'st' => ['Đang giao dịch', 'Ngừng giao dịch'], 'sql' => 'SELECT * FROM suppliers',
    'cols' => ['ma' => 'Mã NCC', 'ten' => 'Tên nhà cung cấp', 'dien_thoai' => 'Điện thoại', 'dia_chi' => 'Địa chỉ'],
    'fields' => [
        'ma' => ['Mã (để trống = tự động)', 'text'],
        'ten' => ['Tên nhà cung cấp', 'text', 1],
        'dien_thoai' => ['Điện thoại', 'tel'],
        'dia_chi' => ['Địa chỉ', 'text'],
        'ghi_chu' => ['Ghi chú', 'text'],
    ],
]);
