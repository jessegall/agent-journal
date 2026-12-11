<?php

declare(strict_types=1);

namespace Tests\Fixtures\CompositeSteps\Commands;

use App\Deprecated\Bus\Contracts\CommandHandler;
use Generator;

/**
 * A composite: it sends an order by yielding the command that ships it.
 */
final readonly class SendOrderHandler implements CommandHandler
{
    /**
     * @return Generator<int, ShipOrderCommand, mixed, void>
     */
    public function handle(HandOverOrderCommand $command): Generator
    {
        yield new ShipOrderCommand();
    }
}
