<?php

declare(strict_types=1);

namespace Tests\Fixtures\ReadClasses;

use Tests\Fixtures\ModelQueryOwnership\Note;

/**
 * A repository that reads notes for others: a read that should be a resolver, a relation or a model method.
 */
final class NoteRepository
{
    public function latest(): Note|null
    {
        return Note::query()->latest()->first();
    }
}
