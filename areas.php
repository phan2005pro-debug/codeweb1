<?php
require 'config.php'; require 'crud.php'; need(true);
crud([
    'title' => 'Khu vực (tầng)', 'page' => 'phong', 'table' => 'areas', 'search' => ['ten'], 'order' => 'areas.ten',
    'sql' => 'SELECT * FROM areas', 'cols' => ['ten' => 'Tên khu vực'],
    'fields' => ['ten' => ['Tên khu vực', 'text', 1]],
]);
