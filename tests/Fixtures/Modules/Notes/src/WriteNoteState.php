<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes;

use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\Attributes\StateType;
use App\Deprecated\States\Contracts\Work\DurableState;
use App\Deprecated\States\Decisions\StateReplyDecision;
use App\Agents\Inputs\StopRequested;
use App\Agents\Dtos\AgentText;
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
    private bool $watchesRemovals = false;

    private int $removedNotes = 0;

    public function watchRemovals(): void
    {
        $this->watchesRemovals = true;
    }

    public function noteRemoved(): void
    {
        $this->removedNotes++;
        $this->watchesRemovals = false;
    }

    public function behaviours(): array
    {
        if (! $this->watchesRemovals) {
            return [];
        }

        return [new WatchesRemovedNote($this)];
    }

    public function onStopRequested(StopRequested $input): StateReplyDecision
    {
        return StateReplyDecision::deny(AgentText::of('tests.said', ['text' => 'Finish the note first.']));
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

}
