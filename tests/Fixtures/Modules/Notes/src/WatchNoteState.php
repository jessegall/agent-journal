<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes;

use App\Bus\Contracts\Command;
use App\Stacks\AgentState;
use App\Stacks\Attributes\StateType;
use Generator;
use Tests\Fixtures\Modules\Notes\Events\NoteWritten;
use Tests\Support\States\KeepsTestSubject;
use Tests\Support\States\TestStart;

/**
 * An ordinary state listener with a result prescribed by the fixture.
 */
#[StateType('notes.watching', schemaVersion: 1)]
final class WatchNoteState extends AgentState
{
    use KeepsTestSubject;

    public function __construct(TestStart $start = new TestStart())
    {
        $this->keepTestSubject($start);
    }

    /**
     * @return Generator<int, Command<mixed>>
     */
    public function onNoteWritten(NoteWritten $event): Generator
    {
        yield from $event->ordinary;
    }

    public function isWaitingOnAgent(): bool
    {
        return false;
    }
}
