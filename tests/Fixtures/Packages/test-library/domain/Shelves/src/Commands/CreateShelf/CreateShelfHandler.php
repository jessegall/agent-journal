<?php

declare(strict_types=1);

namespace TestLibrary\Shelves\Commands\CreateShelf;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\Contracts\Journal;
use TestLibrary\Shelves\Contracts\ShelfOpening;
use TestLibrary\Shelves\Data\CreateShelfData;
use TestLibrary\Shelves\Models\Shelf;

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
