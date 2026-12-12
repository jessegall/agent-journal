<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;

#[Handles(StockBoxCommand::class)]
final readonly class StockBoxHandler extends CommandHandler
{
    public function handle(StockBoxCommand $command): Box
    {
        return Box::create($command->label);
    }
}
