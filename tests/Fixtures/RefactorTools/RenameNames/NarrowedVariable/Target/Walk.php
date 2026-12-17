<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RenameNames\NarrowedVariable\Target;

/**
 * Hears what happens.
 */
final class Walk
{
    /**
     * Hears one call.
     */
    public function hear(string $call): string
    {
        return $call;
    }
}
