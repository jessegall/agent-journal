<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;

#[Handles(FindBookCommand::class)]
final readonly class FindBookHandler extends CommandHandler
{
    public function handle(Book $book): Book
    {
        return $book;
    }
}
