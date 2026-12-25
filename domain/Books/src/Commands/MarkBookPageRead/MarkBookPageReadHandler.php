<?php

declare(strict_types=1);

namespace Domain\Books\Commands\MarkBookPageRead;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Books\Models\BookPage;

#[Handles(MarkBookPageReadCommand::class)]
final readonly class MarkBookPageReadHandler extends CommandHandler
{
    /**
     * Keeps the text the actor read.
     */
    public function handle(BookPage $page, Actor $actor): void
    {
        $page->markReadBy($actor);
    }
}
