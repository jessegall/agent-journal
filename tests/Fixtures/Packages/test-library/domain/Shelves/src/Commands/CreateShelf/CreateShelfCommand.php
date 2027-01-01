<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Shelves\Commands\CreateShelf;

use Acme\TestLibrary\Shelves\Data\CreateShelfData;
use Acme\TestLibrary\Shelves\Resources\ShelfResource;
use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageAccess;

/**
 * Creates a shelf.
 *
 * @extends Command<ShelfResource>
 */
#[Atomic]
#[PageCommand(PageAccess::Everyone)]
final readonly class CreateShelfCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(public CreateShelfData $data) {}
}
