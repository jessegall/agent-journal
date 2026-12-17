<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RenameNames\NarrowedVariable\Other;

/**
 * An unrelated class with a method of the same name.
 */
final class Radio
{
    /**
     * Hears the radio.
     */
    public function hear(string $call): string
    {
        return $call;
    }
}
