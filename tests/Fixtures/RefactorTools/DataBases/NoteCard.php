<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\DataBases;

/**
 * A model that keeps a note in a column, so the note is stored and read back.
 */
final class NoteCard
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'note' => StoredNote::class,
        ];
    }
}
