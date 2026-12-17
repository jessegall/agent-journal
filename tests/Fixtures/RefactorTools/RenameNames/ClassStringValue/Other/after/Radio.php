<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RenameNames\ClassStringValue\Other;

/**
 * Plays what it hears.
 */
final class Radio
{
    /**
     * Hears one call.
     */
    public static function hear(string $call): string
    {
        return $call;
    }
}
