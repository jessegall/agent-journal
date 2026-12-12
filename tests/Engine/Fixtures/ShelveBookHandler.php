<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;

#[Handles(ShelveBookCommand::class)]
final readonly class ShelveBookHandler extends CommandHandler
{
    public function handle(ShelveBookCommand $command, Box $box): Book
    {
        return Book::create($box, $command->title);
    }
}
