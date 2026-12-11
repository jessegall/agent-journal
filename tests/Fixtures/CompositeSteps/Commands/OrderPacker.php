<?php

declare(strict_types=1);

namespace Tests\Fixtures\CompositeSteps\Commands;

use Tests\Fixtures\CompositeSteps\Models\Order;

/**
 * A support class that makes a change: a handler that calls it reaches the change through it.
 */
final readonly class OrderPacker
{
    public function repack(Order $order): void
    {
        $order->unpack();
    }

    public function discard(Order $order): void
    {
        $order->delete();
    }
}
