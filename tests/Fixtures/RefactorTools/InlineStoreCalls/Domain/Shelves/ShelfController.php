<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\InlineStoreCalls\Domain\Shelves;

/**
 * Creates and deletes shelves through the store.
 */
final readonly class ShelfController
{
    public function __construct(
        private ShelvesStore $shelves,
        private string $actorId,
    ) {}

    public function create(string $label): string
    {
        return $this->shelves->create($this->actorId, label: $label)->id;
    }

    public function delete(string $shelfId): void
    {
        $this->shelves->delete($shelfId);
    }

    public function deleteWith(ShelvesStore $shelves, string $shelfId): void
    {
        $shelves->delete($shelfId);
    }
}
