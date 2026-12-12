<?php

declare(strict_types=1);

namespace EngineTests\Fixtures;

use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Generator;

#[Handles(StockShelvesTogetherCommand::class)]
final readonly class StockShelvesTogetherHandler extends CommandHandler
{
    /**
     * Stocks the two shelves in this command's transaction and gives back the second.
     */
    /**
     * @return Generator<int, AtomicCommandBatch, ShelfResource, ShelfResource>
     */
    public function handle(StockShelvesTogetherCommand $command): Generator
    {
        return yield $this->atomic(self::stepsOf($command->authenticatedActorId));
    }

    /**
     * Stocks a first shelf, then a second one named after the first's answer.
     *
     * @return Generator<int, StockShelfCommand, ShelfResource, void>
     */
    private static function stepsOf(string $actorId): Generator
    {
        $first = yield new StockShelfCommand('First');
        yield new StockShelfCommand("After {$first->label}");
    }
}
