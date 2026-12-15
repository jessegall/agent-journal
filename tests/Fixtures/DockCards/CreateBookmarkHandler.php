<?php

declare(strict_types=1);

namespace Tests\Fixtures\DockCards;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Generator;

#[Handles(CreateBookmarkCommand::class)]
final readonly class CreateBookmarkHandler extends CommandHandler
{
    /**
     * Creates the bookmark and offers it to the dock after the commit.
     *
     * @param  CreateBookmarkData  $data
     * @return Generator<int, DockCreatedBookmark, mixed, Bookmark>
     */
    public function handle(CreateBookmarkData $data): Generator
    {
        $bookmark = Bookmark::create($data);

        yield new DockCreatedBookmark($bookmark->id);

        return $bookmark;
    }
}
