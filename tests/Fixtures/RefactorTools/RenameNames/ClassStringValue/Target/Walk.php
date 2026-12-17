<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RenameNames\ClassStringValue\Target;

/**
 * Hears what happens.
 */
final class Walk
{
    /**
     * Hears one call.
     */
    public static function hear(string $call): string
    {
        return $call;
    }
}
