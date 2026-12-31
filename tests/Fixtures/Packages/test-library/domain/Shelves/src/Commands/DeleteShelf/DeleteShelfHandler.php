<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Shelves\Commands\DeleteShelf;

use Acme\TestLibrary\Shelves\Models\Shelf;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;

/**
 * Deletes the shelf.
 */
#[Handles(DeleteShelfCommand::class)]
final readonly class DeleteShelfHandler extends CommandHandler
{
    /**
     * Deletes the shelf.
     */
    public function handle(Shelf $shelf): void
    {
        $shelf->delete();
    }
}
