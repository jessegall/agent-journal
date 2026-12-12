<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use RuntimeException;

#[Handles(FailAfterStockingCommand::class)]
final readonly class FailAfterStockingHandler extends CommandHandler
{
    public function handle(): never
    {
        Box::create('Doomed');

        throw new RuntimeException('The box is rolled back.');
    }
}
