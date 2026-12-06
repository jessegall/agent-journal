<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Events;

use App\Bus\Results\DefersUntilCommit;
use App\States\Contracts\Events\Event;
use App\Records\Contracts\RecordFact;
use Tests\Fixtures\Modules\Notes\Models\Note;

/**
 * A note was deleted for good, after the deletion committed.
 */
final readonly class NoteRemoved implements Event, RecordFact
{
    use DefersUntilCommit;

    public function __construct(public string $noteId) {}

    public function recordType(): string
    {
        return Note::linkType();
    }

    public function recordId(): string
    {
        return $this->noteId;
    }
}
