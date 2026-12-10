<?php

declare(strict_types=1);

namespace Tests\Fixtures\CompositeSteps\Commands;

use App\Deprecated\Bus\Contracts\CommandHandler;
use Tests\Fixtures\CompositeSteps\Models\Order;

/**
 * Unpacks the order through a support class, so it reaches the change HandOverOrder also makes by hand.
 */
final readonly class PackOrderHandler implements CommandHandler
{
    public function __construct(private OrderPacker $packer) {}

    public function handle(ShipOrderCommand $command): void
    {
        $order = new Order();
        $this->packer->repack($order);
    }
}
