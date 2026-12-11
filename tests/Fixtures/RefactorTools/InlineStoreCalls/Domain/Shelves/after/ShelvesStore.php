<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\InlineStoreCalls\Domain\Shelves;

use App\Engine\Bus\Contracts\CommandBus;
use Tests\Fixtures\RefactorTools\InlineStoreCalls\Domain\Shelves\Models\Shelf;

/**
 * The reads and writes of the Shelves domain.
 */
final readonly class ShelvesStore
{
    private const int LIMIT = 10;

    public function __construct(private CommandBus $commands) {}

    public function findOrFail(string $id): Shelf
    {
        return Shelf::query()->findOrFail($id);
    }

    public function newest(): array
    {
        return Shelf::query()->latest()->limit(self::LIMIT)->get()->all();
    }

    public function create(string $actorId, string $label): Shelf
    {
        return $this->commands->dispatch(new CreateShelfCommand($actorId, $label));
    }

    public function delete(string $shelfId): void
    {
        $this->commands->dispatch(new DeleteShelfCommand($shelfId));
    }
}
