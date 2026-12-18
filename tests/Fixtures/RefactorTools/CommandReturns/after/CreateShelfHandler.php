<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\CommandReturns;

use App\Engine\Bus\Attributes\Handles;

/**
 * Creates a shelf.
 */
#[Handles(CreateShelfCommand::class)]
final readonly class CreateShelfHandler
{
    /**
     * The new shelf.
     */
    public function handle(): Shelf
    {
        return new Shelf();
    }
}
