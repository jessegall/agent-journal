<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelQueryOwnership\Http;

use Illuminate\Support\Collection;
use Tests\Fixtures\ModelQueryOwnership\Note;

/**
 * A controller that starts queries through a builder call the model forwards, twice.
 */
final class NoteListController
{
    /**
     * @return Collection<int, Note>
     */
    public function index(): Collection
    {
        $drafts = Note::where('draft', true)->get();

        return $drafts->merge(Note::where('draft', false)->get());
    }
}
