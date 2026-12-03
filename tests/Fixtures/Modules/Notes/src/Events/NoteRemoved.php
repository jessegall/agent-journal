<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Records\Contracts\RecordDeleted;
use App\States\Contracts\Events\Event;
use Tests\Fixtures\Modules\Notes\Models\Note;

/**
 * A note was deleted for good, after the deletion committed.
 */
final readonly class NoteRemoved implements Event, RecordDeleted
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
