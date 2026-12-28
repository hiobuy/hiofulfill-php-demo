<?php
require __DIR__ . '/bootstrap.php';

[$orders, $data, $key] = example('cancel');
$result = $orders->cancel($data['order_id'], $data['cancel_reason']);
echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), PHP_EOL;
