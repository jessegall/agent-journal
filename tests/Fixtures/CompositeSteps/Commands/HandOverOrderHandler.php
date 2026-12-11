<?php

declare(strict_types=1);

namespace Tests\Fixtures\CompositeSteps\Commands;

use App\Deprecated\Bus\Contracts\CommandHandler;
use Tests\Fixtures\CompositeSteps\Models\Order;

/**
 * Unpacks and ships the order by hand, changes PackOrder and ShipOrder already make.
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
