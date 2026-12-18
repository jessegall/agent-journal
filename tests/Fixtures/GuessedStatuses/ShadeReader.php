<?php

declare(strict_types=1);

namespace Tests\Fixtures\GuessedStatuses;

/**
 * The shades of the rooms.
 */
final class ShadeReader
{
    /**
     * Whether the room's shades are drawn.
     */
    public function isDrawn(string $id): bool
    {
        return $id !== '';
    }

    /**
     * Whether the room's shades are open.
     */
    public function isOpen(string $id): bool
    {
        return $id === '';
    }
}
