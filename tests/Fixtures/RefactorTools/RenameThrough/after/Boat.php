<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RenameThrough;

/**
 * A boat whose sails are hoisted through its rigging.
 */
final class Boat
{
    public function hoist(string $sail): string
    {
        return $sail;
    }

    public function leave(): string
    {
        return $this->rigging()->hoist('jib');
    }
}
