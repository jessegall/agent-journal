<?php

declare(strict_types=1);

namespace Tests\Fixtures\DataExits\Data;

use Spatie\LaravelData\Data;
use Tests\Fixtures\DataExits\Models\Order;

/**
 * Stands for a model and goes to the frontend, so it is a Resource.
 */
final class OrderRow extends Data
{
    public function __construct(public readonly string $number) {}

    public static function fromOrder(Order $order): self
    {
        return new self('1');
    }
}
