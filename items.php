<?php
require 'config.php'; require 'crud.php'; need(true);
crud([
    'title' => 'Hàng hóa & Dịch vụ', 'page' => 'hang', 'table' => 'items', 'prefix' => 'SP', 'search' => ['ma', 'ten', 'nhom'],
    'sql' => "SELECT items.*, IF(loai='hang','Hàng hóa','Dịch vụ') AS loai_ten FROM items",
    'cols' => ['ma' => 'Mã', 'ten' => 'Tên hàng / dịch vụ', 'loai_ten' => 'Loại', 'nhom' => 'Nhóm', 'gia_von' => 'Giá vốn', 'gia_ban' => 'Giá bán', 'ton_kho' => 'Tồn kho'],
    'money' => ['gia_von', 'gia_ban'],
    'fields' => [
        'ma' => ['Mã (để trống = tự động)', 'text'],
        'ten' => ['Tên hàng / dịch vụ', 'text', 1],
        'loai' => ['Loại', 'select', 1, ['hang' => 'Hàng hóa (quản lý tồn kho)', 'dich_vu' => 'Dịch vụ']],
        'nhom' => ['Nhóm hàng', 'text'],
        'gia_von' => ['Giá vốn (₫)', 'number'],
        'gia_ban' => ['Giá bán (₫)', 'number'],
        'ton_kho' => ['Tồn kho (nếu là hàng hóa)', 'number'],
        'thoi_luong' => ['Thời lượng (phút, nếu là dịch vụ)', 'number'],
    ],
]);
