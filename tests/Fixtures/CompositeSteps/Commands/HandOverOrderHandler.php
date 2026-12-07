<?php

declare(strict_types=1);

namespace Tests\Fixtures\CompositeSteps\Commands;

use App\Bus\Contracts\CommandHandler;
use Tests\Fixtures\CompositeSteps\Models\Order;

/**
 * Ships the order by hand, a change ShipOrder already makes.
 */
final readonly class HandOverOrderHandler implements CommandHandler
{
    public function handle(HandOverOrderCommand $command): void
    {
        $order = new Order();
        $order->unpack();
        $order->ship();
    }
}
