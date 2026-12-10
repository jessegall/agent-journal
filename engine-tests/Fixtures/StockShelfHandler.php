<?php

declare(strict_types=1);

namespace EngineTests\Fixtures;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use EngineTests\Fixtures\Shelf;

#[Handles(StockShelfCommand::class)]
final readonly class StockShelfHandler extends CommandHandler
{
    public function handle(StockShelfCommand $command): Shelf
    {
        return Shelf::create($command->label);
    }
}
