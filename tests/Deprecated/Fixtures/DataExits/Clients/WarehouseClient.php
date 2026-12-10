<?php

declare(strict_types=1);

namespace Tests\Fixtures\DataExits\Clients;

use Illuminate\Http\Client\Factory;
use Tests\Fixtures\DataExits\Data\OrderSubmission;

/**
 * Sends an order to the warehouse over HTTP.
 */
final readonly class WarehouseClient
{
    public function __construct(private Factory $http) {}

    public function submit(string $orderNumber): void
    {
        $submission = new OrderSubmission($orderNumber);

        $this->http->post('http://warehouse/orders', $submission);
    }
}
