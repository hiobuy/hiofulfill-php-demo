<?php
declare(strict_types=1);

final class HioException extends RuntimeException
{
    public function __construct(public readonly int $status, public readonly array $response)
    {
        parent::__construct($response['error']['message'] ?? "HTTP $status", $status);
    }
}
