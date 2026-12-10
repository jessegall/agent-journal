<?php

declare(strict_types=1);

namespace EngineTests\Fixtures;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Generator;

#[Handles(StockTwoShelvesCommand::class)]
final readonly class StockTwoShelvesHandler extends CommandHandler
{
    /**
     * @return Generator<int, StockShelfCommand, mixed, Shelf>
     */
    public function handle(StockTwoShelvesCommand $command): Generator
    {
        $first = Shelf::create('First');

        yield new StockShelfCommand($command->actorKey, 'Second');

        return $first;
    }
}
