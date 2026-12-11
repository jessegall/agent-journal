<?php

declare(strict_types=1);

namespace EngineTests\Fixtures;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;

#[Handles(ShelveBookCommand::class)]
final readonly class ShelveBookHandler extends CommandHandler
{
    public function handle(ShelveBookCommand $command, Shelf $shelf): Book
    {
        return Book::create($shelf, $command->title);
    }
}
