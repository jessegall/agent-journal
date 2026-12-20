<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RenameUnknown;

/**
 * A crate and the number of its shelf.
 */
final class Crate
{
    public function __construct(public readonly int $shelf) {}

    /**
     * Whether the crate stands on the shelf another object names. Nothing here says what that object is.
     *
     * @param  mixed  $other
     * @return bool
     */
    public function standsBeside(mixed $other): bool
    {
        return $this->shelf === $other->shelf;
    }
}
