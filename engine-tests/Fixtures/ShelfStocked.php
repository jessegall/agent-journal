<?php

declare(strict_types=1);

namespace EngineTests\Fixtures;

/**
 * A shelf was made in the test domain.
 */
final readonly class ShelfStocked implements ShelfEvent
{
    public function __construct(public string $shelfId) {}
}
