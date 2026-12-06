<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelReads\Resolvers;

use Tests\Fixtures\ModelReads\Models\NoteLine;

/**
 * Reads the records of NoteLine.
 */
final class NoteLineResolver
{
    public static function modelClass(): string
    {
        return NoteLine::class;
    }
}
