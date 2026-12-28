<?php
declare(strict_types=1);

final class HioOrder
{
    public function __construct(private HioClient $client) {}

    public function preview(array $data): array
    {
        return $this->client->send('preview', $data);
    }

    public function create(array $data, string $idempotencyKey): array
    {
        return $this->client->send('create', $data, $idempotencyKey);
    }

    public function list(array $query = []): array
    {
        return $this->client->send('list', $query);
    }

    public function get(string $orderRef): array
    {
        return $this->client->send('get', compact('orderRef'));
    }

    public function detail(string $orderId): array
    {
        return $this->client->send('detail', ['order_id' => $orderId]);
    }

    public function pay(string $orderId, int $amount): array
    {
        return $this->client->send('pay', ['order_id' => $orderId, 'pay_amount' => $amount]);
    }

    public function cancel(string $orderId, string $reason = 'buyer_request'): array
    {
        return $this->client->send('cancel', ['order_id' => $orderId, 'cancel_reason' => $reason]);
    }

    public function logistics(string $orderId): array
    {
        return $this->client->send('logistics', ['order_id' => $orderId]);
    }
}
