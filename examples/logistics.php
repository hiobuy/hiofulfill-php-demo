<?php
require __DIR__ . '/bootstrap.php';

[$orders, $data, $key] = example('logistics');
$result = $orders->logistics($data['order_id']);
echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), PHP_EOL;
