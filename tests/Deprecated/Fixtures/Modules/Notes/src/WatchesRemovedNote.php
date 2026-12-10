<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes;

use App\Deprecated\States\Behaviors\Behaviour;
use Tests\Fixtures\Modules\Notes\Events\NoteRemoved;
use Tests\Fixtures\Modules\Notes\Events\NotePublished;
use Tests\Fixtures\Modules\Notes\Events\NoteWritten;

final class WatchesRemovedNote extends Behaviour
{
    public function __construct(private readonly WriteNoteState $owner) {}

    public function onNoteRemoved(NoteRemoved $event): NotePublished
    {
        $this->owner->noteRemoved();

        return new NotePublished(new NoteWritten());
    }
}
