<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\InlineStoreCalls\Domain\Shelves;

use App\Engine\Bus\Contracts\CommandBus;
/**
 * Creates and deletes shelves through the store.
 */
final readonly class ShelfController
{
    public function __construct(
        private CommandBus $commands,
        private string $actorId,
    ) {}

    public function create(string $label): string
    {
        return $this->commands->dispatch(new CreateShelfCommand($this->actorId, $label))->id;
    }

    public function delete(string $shelfId): void
    {
        $this->commands->dispatch(new DeleteShelfCommand($shelfId));
    }

    public function deleteWith(ShelvesStore $shelves, string $shelfId): void
    {
        $shelves->delete($shelfId);
    }
}
