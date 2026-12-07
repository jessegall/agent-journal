<?php

declare(strict_types=1);

namespace Tests\Fixtures\CompositeSteps\Commands;

use App\Bus\Contracts\CommandHandler;
use Tests\Fixtures\CompositeSteps\Models\Order;

/**
 * Makes the one change its command names, so it owns the ship transition.
 */
final readonly class ShipOrderHandler implements CommandHandler
{
    public function handle(ShipOrderCommand $command): void
    {
        $order = new Order();
        $order->ship();
    }
}
