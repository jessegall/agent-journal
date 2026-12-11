<?php

declare(strict_types=1);

namespace EngineTests\Fixtures;

use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Generator;

#[Handles(StockThenFailTogetherCommand::class)]
final readonly class StockThenFailTogetherHandler extends CommandHandler
{
    /**
     * Stocks a shelf and then runs a command that fails, in this command's transaction.
     */
    /**
     * @return Generator<int, AtomicCommandBatch, mixed, mixed>
     */
    public function handle(StockThenFailTogetherCommand $command): Generator
    {
        return yield $this->atomic(self::stepsOf($command->actorId));
    }

    /**
     * Stocks a shelf, then runs a command that stocks one more and fails.
     *
     * @return Generator<int, StockShelfCommand|FailAfterStockingCommand, mixed, void>
     */
    private static function stepsOf(string $actorId): Generator
    {
        yield new StockShelfCommand($actorId, 'First');
        yield new FailAfterStockingCommand($actorId);
    }
}
