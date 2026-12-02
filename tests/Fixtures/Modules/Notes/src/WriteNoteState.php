<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes;

use App\Bus\Contracts\Command;
use App\States\AgentState;
use App\States\Attributes\StateType;
use App\States\Contracts\Work\DurableState;
use App\Support\Decisions\Decision;
use App\Support\Inputs\StopRequested;
use App\Values\AgentText;
use Generator;
use Tests\Fixtures\Modules\Notes\Events\NoteAudited;
use Tests\Fixtures\Modules\Notes\Events\NotePublished;
use Tests\Fixtures\Modules\Notes\Events\NoteWritten;
use Tests\Fixtures\Modules\Notes\Exceptions\NoteWorkFailed;

/**
 * While the agent writes a note, it may not stop.
 */
#[StateType('notes.writing', schemaVersion: 1)]
final class WriteNoteState extends AgentState implements DurableState
{
    public function onStopRequested(StopRequested $input): Decision
    {
        return Decision::deny(AgentText::of('tests.said', ['text' => 'Finish the note first.']));
    }

    /**
     * @return Generator<int, Command<mixed>|AgentState>
     */
    public function onNoteWritten(NoteWritten $event): Generator
    {
        if ($event->doesListenerFail) {
            throw NoteWorkFailed::whileListening();
        }

        yield from $event->marked;

        if ($event->requestsForGuide) {
            yield new GuideNoteState();
        }
    }

    /**
     * @return Generator<int, Command<mixed>|AgentState>
     */
    public function onNotePublished(NotePublished $event): Generator
    {
        yield from $this->onNoteWritten($event->note);
    }

    public function onNoteAudited(NoteAudited $event): never
    {
        throw NoteWorkFailed::whileListening();
    }

    public function isWaitingOnAgent(): bool
    {
        return false;
    }
}
