<?php

declare(strict_types=1);

namespace Tests\Fixtures\RequestServices\Http\Requests;

/**
 * A request that looks a record up with a repository, one that reads only its input, and Laravel's validation hook.
 */
final class NoteRequest
{
    public function target(NoteRepository $notes): Note
    {
        return $notes->find($this->string('target'));
    }

    public function targetReference(): string
    {
        return $this->string('target');
    }

    public function after(NoteService $notes): array
    {
        return [];
    }

    public function command(Note $note): SaveNoteCommand
    {
        return new SaveNoteCommand($note);
    }
}
