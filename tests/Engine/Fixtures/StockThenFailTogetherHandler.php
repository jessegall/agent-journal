<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Generator;

#[Handles(StockThenFailTogetherCommand::class)]
final readonly class StockThenFailTogetherHandler extends CommandHandler
{
    /**
     * Stocks a box and then runs a command that fails, in this command's transaction.
     */
    /**
     * @param  StockThenFailTogetherCommand  $command
     * @return Generator<int, AtomicCommandBatch, mixed, mixed>
     */
    public function handle(StockThenFailTogetherCommand $command): Generator
    {
        return yield $this->atomic(self::stepsOf());
    }

    /**
     * Stocks a box, then runs a command that stocks one more and fails.
     *
     * @return Generator<int, StockBoxCommand|FailAfterStockingCommand, mixed, void>
     */
    private static function stepsOf(): Generator
    {
        yield new StockBoxCommand('First');
        yield new FailAfterStockingCommand();
    }
}
