<?php

declare(strict_types=1);

namespace Tests\Fixtures\DockCards;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;

#[Handles(CreateBookmarkCommand::class)]
final readonly class CreateBookmarkHandler extends CommandHandler
{
    /**
     * Creates the bookmark and gives it back.
     */
    public function handle(CreateBookmarkData $data): Bookmark
    {
        return Bookmark::create($data);
    }
}
