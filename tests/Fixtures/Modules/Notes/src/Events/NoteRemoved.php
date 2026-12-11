<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Events;

use App\Deprecated\Records\Contracts\RecordFact;
use App\Deprecated\States\Contracts\Events\Event;
use Tests\Fixtures\Modules\Notes\Models\Note;

/**
 * A note was deleted for good, after the deletion committed.
 */
final readonly class NoteRemoved implements Event, RecordFact
{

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
