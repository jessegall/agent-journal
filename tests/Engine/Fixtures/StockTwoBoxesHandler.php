<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Generator;

#[Handles(StockTwoBoxesCommand::class)]
final readonly class StockTwoBoxesHandler extends CommandHandler
{
    /**
     * @param  StockTwoBoxesCommand  $command
     * @return Generator<int, StockBoxCommand, mixed, Box>
     */
    public function handle(StockTwoBoxesCommand $command): Generator
    {
        $first = Box::create('First');

        yield new StockBoxCommand('Second');

        return $first;
    }
}
