<?php

declare(strict_types=1);

namespace Tests\Fixtures\RelationQueries\Readers;

use Illuminate\Support\Collection;
use Tests\Fixtures\RelationQueries\Models\Note;
use Tests\Fixtures\RelationQueries\Models\NoteLine;

/**
 * Reads a note's lines: once by querying the relation, which the check finds, and once through the loaded relation
 * and the model's own method, which it leaves alone.
 */
final class NoteReader
{
    /** @return Collection<int, NoteLine> */
    public function shortLines(Note $note): Collection
    {
        return $note->lines()->where('length', '<', 10)->get();
    }

    public function lineCount(Note $note): int
    {
        return $note->lines->count() + $note->countLongLines();
    }
}
