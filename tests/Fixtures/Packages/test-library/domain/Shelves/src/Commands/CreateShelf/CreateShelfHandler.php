<?php

declare(strict_types=1);

namespace Extension\TestLibrary\Shelves\Commands\CreateShelf;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\Contracts\Journal;
use Extension\TestLibrary\Shelves\Contracts\ShelfOpening;
use Extension\TestLibrary\Shelves\Data\CreateShelfData;
use Extension\TestLibrary\Shelves\Models\Shelf;

#[Handles(CreateShelfCommand::class)]
final readonly class CreateShelfHandler extends CommandHandler
{
    public function __construct(private Journal $journal) {}

    /**
     * Creates the shelf, and in the same step whatever other domains open with it.
     */
    public function handle(Actor $actor, CreateShelfData $data): Shelf
    {
        $shelf = Shelf::create($actor, $data);

        foreach ($this->journal->extensions()->implementing(ShelfOpening::class)->make() as $opening) {
            $opening->open($actor, $shelf->id);
        }

        return $shelf;
    }
}
