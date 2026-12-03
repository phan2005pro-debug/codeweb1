<?php
require 'config.php'; require 'crud.php'; need(true);
crud([
    'title' => 'Loại thu chi', 'page' => 'sq', 'table' => 'cash_types', 'search' => ['ten'], 'order' => 'cash_types.loai, cash_types.ten',
    'st' => ['Đang dùng', 'Ngừng dùng'], 'sql' => "SELECT cash_types.*, IF(loai='thu','Loại thu','Loại chi') AS loai_ten FROM cash_types",
    'cols' => ['ten' => 'Tên loại', 'loai_ten' => 'Phân loại', 'mo_ta' => 'Mô tả'],
    'fields' => [
        'ten' => ['Tên loại', 'text', 1],
        'loai' => ['Phân loại', 'select', 1, ['thu' => 'Loại thu', 'chi' => 'Loại chi']],
        'mo_ta' => ['Mô tả', 'text'],
        'hach_toan' => ['Hạch toán kết quả kinh doanh', 'select', 1, [1 => 'Có', 0 => 'Không']],
    ],
]);
