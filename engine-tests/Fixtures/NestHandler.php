<?php

declare(strict_types=1);

namespace EngineTests\Fixtures;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandBus;
use App\Engine\Bus\CommandHandler;

#[Handles(NestCommand::class)]
final readonly class NestHandler extends CommandHandler
{
    public function __construct(private CommandBus $bus) {}

    public function handle(NestCommand $command): void
    {
        $this->bus->dispatch(new StockShelfCommand($command->actorKey, 'Nested'));
    }
}
