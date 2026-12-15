<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;

#[Handles(StockThenFailTogetherCommand::class)]
final readonly class StockThenFailTogetherHandler extends CommandHandler
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Stocks a box, then runs a command that stocks one more and fails.
     */
    public function handle(StockThenFailTogetherCommand $command): void
    {
        $this->commands->dispatch(new StockBoxCommand('First'));
        $this->commands->dispatch(new FailAfterStockingCommand());
    }
}
