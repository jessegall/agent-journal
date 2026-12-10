<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes;

use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\States\Engine\Enums\NoSubject;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\Attributes\StateType;
use App\Deprecated\States\References\SubjectReference;
use Generator;
use Tests\Fixtures\Modules\Notes\Events\NoteWritten;

/**
 * An ordinary state listener with a result prescribed by the fixture.
 */
#[StateType('notes.watching', schemaVersion: 1)]
final class WatchNoteState extends AgentState
{

    /**
     * @return Generator<int, Command<mixed>>
     */
    public function onNoteWritten(NoteWritten $event): Generator
    {
        yield from $event->ordinary;
    }
}
