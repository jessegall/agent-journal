<?php

declare(strict_types=1);

namespace Tests\Fixtures\CompositeSteps\Commands;

use App\Deprecated\Bus\Contracts\CommandHandler;
use Tests\Fixtures\CompositeSteps\Models\Order;

/**
 * Ships the order: the command that makes that change.
 */
final readonly class ShipOrderHandler implements CommandHandler
{
    public function handle(ShipOrderCommand $command): void
    {
        $order = new Order();
        $order->ship();
    }
}
