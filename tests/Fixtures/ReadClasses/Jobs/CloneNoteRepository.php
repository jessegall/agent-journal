<?php

declare(strict_types=1);

namespace Tests\Fixtures\ReadClasses\Jobs;

use Tests\Fixtures\ModelQueryOwnership\Note;

/**
 * A queued job named for the repository it clones: no read, so the check leaves it alone.
 */
final class CloneNoteRepository
{
    public function handle(): int
    {
        return Note::query()->count();
    }
}
