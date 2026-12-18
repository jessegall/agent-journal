<?php

declare(strict_types=1);

namespace Tests\Fixtures\JoinedCommands;

use App\Engine\Bus\Attributes\SeparateCommands;
use App\Engine\Bus\CommandBus;

/**
 * Moves shelves: a command that takes the one before's result, two about one shelf in a row and the same pair in two
 * places are found; a pair marked separate and commands in a branch are left.
 */
final readonly class ShelfMover
{
    public function __construct(private CommandBus $commands) {}

    public function move(string $shelfId, string $roomId): void
    {
        $shelf = $this->commands->dispatch(new EmptyShelfCommand($shelfId));
        $this->commands->dispatch(new MoveShelfCommand($shelf->id, $roomId));
    }

    public function relabel(Shelf $shelf): void
    {
        $this->commands->dispatch(new RenameShelfCommand($shelf->id));
        $this->commands->dispatch(new PaintShelfCommand($shelf->id));
    }

    public function refresh(Shelf $shelf): void
    {
        $this->commands->dispatch(new RenameShelfCommand($shelf->id));
        $this->commands->dispatch(new PaintShelfCommand($shelf->id));
    }

    #[SeparateCommands('Painting waits for the paint to arrive, so it is a step of its own.')]
    public function restyle(Shelf $shelf): void
    {
        $this->commands->dispatch(new RenameShelfCommand($shelf->id));
        $this->commands->dispatch(new PaintShelfCommand($shelf->id));
    }

    public function tidy(Shelf $shelf, bool $isDusty): void
    {
        if ($isDusty) {
            $this->commands->dispatch(new DustShelfCommand($shelf->id));
        }

        $this->commands->dispatch(new SortShelfCommand($shelf->id));
    }
}
