<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\DeleteActions\Commands\DeleteShelf;

/**
 * Deletes a shelf.
 */
final readonly class DeleteShelfCommand
{
    public function __construct(public string $shelfId) {}
}
