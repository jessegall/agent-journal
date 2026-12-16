<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;

#[Handles(StockBoxAloneCommand::class)]
final readonly class StockBoxAloneHandler extends CommandHandler
{
    public function handle(StockBoxAloneCommand $command): Box
    {
        return Box::create($command->label);
    }
}
