<?php
require 'config.php'; require 'crud.php'; need(true);
crud([
    'title' => 'Hạng phòng', 'page' => 'phong', 'tabs' => tabs(), 'table' => 'room_types', 'prefix' => 'HP', 'search' => ['ma', 'ten'],
    'sql' => 'SELECT room_types.*, (SELECT COUNT(*) FROM rooms WHERE type_id=room_types.id AND active=1) AS sl FROM room_types',
    'cols' => ['ma' => 'Mã hạng', 'ten' => 'Tên hạng phòng', 'sl' => 'Số phòng', 'suc_chua' => 'Sức chứa', 'gia_gio' => 'Giá giờ', 'gia_dem' => 'Giá đêm', 'gia_ngay' => 'Giá ngày'],
    'money' => ['gia_gio', 'gia_dem', 'gia_ngay'],
    'fields' => [
        'ma' => ['Mã (để trống = tự động)', 'text'],
        'ten' => ['Tên hạng phòng', 'text', 1],
        'suc_chua' => ['Sức chứa tiêu chuẩn (người)', 'number'],
        'gia_gio' => ['Giá theo giờ (₫)', 'number'],
        'gia_dem' => ['Giá qua đêm (₫)', 'number'],
        'gia_ngay' => ['Giá theo ngày (₫)', 'number'],
        'phu_thu_som' => ['Phụ thu nhận sớm (₫/giờ)', 'number'],
        'phu_thu_muon' => ['Phụ thu trả muộn (₫/giờ)', 'number'],
        'mo_ta' => ['Mô tả tiện nghi', 'textarea'],
    ],
]);
