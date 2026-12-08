<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelReads\Models\Support;

use Tests\Fixtures\ModelReads\Models\Note;

/**
 * Query machinery beside the models, with a static method that queries: it is no model, so the check leaves it alone.
 */
final class NoteQueryGuard
{
    public static function hasNotes(): bool
    {
        return Note::query()->exists();
    }
}
