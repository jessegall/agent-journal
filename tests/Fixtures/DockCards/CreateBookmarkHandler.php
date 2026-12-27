<?php

declare(strict_types=1);

namespace Tests\Fixtures\DockCards;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Generator;

#[Handles(CreateBookmarkCommand::class)]
final readonly class CreateBookmarkHandler extends CommandHandler
{
    public function __construct(private CurrentActor $current) {}

    /**
     * Creates the bookmark and offers it to the dock after the commit.
     *
     * @param  CreateBookmarkData  $data
     * @return Generator<int, DockCreatedBookmark, mixed, Bookmark>
     */
    public function handle(CreateBookmarkData $data): Generator
    {
        $bookmark = Bookmark::create($data, $this->current->acting());

        yield new DockCreatedBookmark($bookmark->id);

        return $bookmark;
    }
}
