<?php

declare(strict_types=1);

namespace Tests\Fixtures\ChildConstructions\Models;

/**
 * A child that only its notebook makes; its own file may build itself.
 */
final class Note
{
    public static function write(string $text): self
    {
        return self::copyOf(new self(), $text);
    }

    public static function copyOf(self $note, string $text): self
    {
        return $note;
    }
}
