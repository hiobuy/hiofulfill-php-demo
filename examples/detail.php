<?php
require __DIR__ . '/bootstrap.php';

[$orders, $data, $key] = example('detail');
$result = $orders->detail($data['order_id']);
echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), PHP_EOL;
