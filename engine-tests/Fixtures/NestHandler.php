<?php

declare(strict_types=1);

namespace EngineTests\Fixtures;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;

#[Handles(NestCommand::class)]
final readonly class NestHandler extends CommandHandler
{
    public function __construct(private CommandBus $commands) {}

    public function handle(NestCommand $command): void
    {
        $this->commands->dispatch(new StockShelfCommand($command->actorId, 'Nested'));
    }
}
