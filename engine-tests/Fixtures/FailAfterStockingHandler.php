<?php

declare(strict_types=1);

namespace EngineTests\Fixtures;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use RuntimeException;

#[Handles(FailAfterStockingCommand::class)]
final readonly class FailAfterStockingHandler extends CommandHandler
{
    public function handle(): never
    {
        Shelf::create('Doomed');

        throw new RuntimeException('The shelf is rolled back.');
    }
}
