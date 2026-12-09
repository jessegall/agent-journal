<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerStaticMethods;

/**
 * A trait only a class that is no handler uses: its static method is left alone.
 */
trait FormatsNotes
{
    private static function trimmed(string $text): string
    {
        return trim($text);
    }
}
