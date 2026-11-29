<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes;

use App\Bus\Contracts\Command;
use App\Engine\Enums\NoSubject;
use App\Stacks\AgentState;
use App\Stacks\Attributes\StateType;
use App\Stacks\References\SubjectReference;
use Generator;
use Tests\Fixtures\Modules\Notes\Events\NoteWritten;

/**
 * An ordinary state listener with a result prescribed by the fixture.
 */
#[StateType('notes.watching', schemaVersion: 1)]
final class WatchNoteState extends AgentState
{
    private string|null $subjectId = null;

    private int $subjectRun = 0;

    public function __construct(WatchedNote $watched = new WatchedNote())
    {
        if ($watched->subject instanceof SubjectReference) {
            $this->subjectId = $watched->subject->id;
            $this->subjectRun = $watched->subject->runNumber;
        }
    }

    public function subject(): SubjectReference|NoSubject
    {
        return $this->subjectId === null ? NoSubject::None : new SubjectReference($this->subjectId, $this->subjectRun);
    }

    public function isWaitingOnAgent(): bool
    {
        return false;
    }

    /**
     * @return Generator<int, Command<mixed>>
     */
    public function onNoteWritten(NoteWritten $event): Generator
    {
        yield from $event->ordinary;
    }
}
