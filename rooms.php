<?php
require 'config.php'; require 'crud.php'; need(true);
$areas = $pdo->query('SELECT id, ten FROM areas WHERE active=1 ORDER BY ten')->fetchAll(PDO::FETCH_KEY_PAIR);
$types = $pdo->query('SELECT id, ten FROM room_types WHERE active=1 ORDER BY ten')->fetchAll(PDO::FETCH_KEY_PAIR);
crud([
    'title' => 'Danh sách phòng', 'page' => 'phong', 'tabs' => tabs(), 'table' => 'rooms', 'search' => ['ten', 'ghi_chu'], 'order' => 'rooms.ten',
    'sql' => 'SELECT rooms.*, areas.ten AS khu_vuc, room_types.ten AS hang FROM rooms LEFT JOIN areas ON areas.id=rooms.area_id JOIN room_types ON room_types.id=rooms.type_id',
    'cols' => ['ten' => 'Tên phòng', 'khu_vuc' => 'Khu vực', 'hang' => 'Hạng phòng', 'ghi_chu' => 'Ghi chú'],
    'fields' => ['ten' => ['Tên phòng', 'text', 1], 'area_id' => ['Khu vực', 'select', 0, $areas], 'type_id' => ['Hạng phòng', 'select', 1, $types], 'ghi_chu' => ['Ghi chú', 'text']],
]);
