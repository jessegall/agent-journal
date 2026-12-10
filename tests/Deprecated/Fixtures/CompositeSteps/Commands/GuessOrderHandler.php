<?php

declare(strict_types=1);

namespace Tests\Fixtures\CompositeSteps\Commands;

use App\Deprecated\Bus\Contracts\CommandHandler;

/**
 * Ships a value whose class its code does not show, so the walk cannot know which change it reaches.
 */
final readonly class GuessOrderHandler implements CommandHandler
{
    public function handle(ShipOrderCommand $command): void
    {
        $this->orderOf($command)->ship();
    }

    private function orderOf(ShipOrderCommand $command): mixed
    {
        return $command;
    }
}
