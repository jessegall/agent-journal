<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Shelves\Commands\DeleteShelf;

use Acme\TestLibrary\Shelves\Models\Shelf;
use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Enums\PageOutcome;

/**
 * Deletes a shelf.
 *
 * @extends Command<null>
 */
#[Policy(Shelf::class, Authorize::Delete)]
#[PageCommand(outcome: PageOutcome::List)]
final readonly class DeleteShelfCommand extends Command
{
    public function __construct(
        #[Target(Shelf::class)]
        public string $shelfId,
    ) {}
}
