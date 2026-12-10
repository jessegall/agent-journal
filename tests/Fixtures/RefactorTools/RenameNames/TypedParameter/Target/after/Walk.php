<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RenameNames\TypedParameter\Target;

/**
 * Hears what happens.
 */
final class Walk
{
    /**
     * Hears one call.
     */
    public function listen(string $call): string
    {
        return $call;
    }
}
