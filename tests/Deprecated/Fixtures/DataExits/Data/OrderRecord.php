<?php

declare(strict_types=1);

namespace Tests\Fixtures\DataExits\Data;

use Spatie\LaravelData\Data;
use Tests\Fixtures\DataExits\Models\Order;

/**
 * What its model's asResource() gives, and it goes to the frontend, so it is a Resource.
 */
final class OrderRecord extends Data
{
    public function __construct(public readonly string $number) {}

    public static function fromOrder(Order $order): self
    {
        return new self('1');
    }
}
