<?php
require __DIR__ . '/bootstrap.php';

[$orders, $data, $key] = example('pay');
$result = $orders->pay($data['order_id'], $data['pay_amount']);
echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), PHP_EOL;
