<?php

declare(strict_types=1);

namespace Extension\TestLibrary\Shelves\Commands\CreateShelf;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageAccess;
use Extension\TestLibrary\Shelves\Data\CreateShelfData;
use Extension\TestLibrary\Shelves\Resources\ShelfResource;

/**
 * Creates a shelf.
 *
 * @extends Command<ShelfResource>
 */
#[PageCommand(PageAccess::Everyone)]
#[Atomic]
final readonly class CreateShelfCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(public CreateShelfData $data) {}
}
