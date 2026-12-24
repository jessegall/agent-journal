<?php

declare(strict_types=1);

namespace Domain\Notes\Tests\Commands;

use Domain\Notes\Commands\UpdateNote\UpdateNoteCommand;
use Domain\Notes\Data\UpdateNoteData;
use Domain\Notes\Resources\NoteResource;
use Domain\Notes\Tests\Support\SeedsNotes;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(UpdateNoteCommand::class)]
final class UpdateNoteTest extends EngineTestCase
{
    use SeedsNotes;

    public function test_a_change_keeps_what_was_left_out_and_says_who_made_it(): void
    {
        $writer = $this->actor();
        $reader = $this->newActor();
        $project = $this->project();
        $note = $this->note($project->id);
        $command = new UpdateNoteCommand($note->id, UpdateNoteData::new(text: '203.0.113.8'));

        $changed = $this->asActor($reader, fn (): NoteResource => $this->dispatch($command));

        $this->assertSame('Test server', $changed->title);
        $this->assertSame('203.0.113.8', $changed->text);
        $this->assertSame($project->id, $changed->projectId->get());
        $this->assertSame($writer->actorId(), $changed->actorId);
        $this->assertSame($reader->actorId(), $changed->changedByActorId->get());
    }

    public function test_a_note_goes_to_another_project(): void
    {
        $this->actor();

        $note = $this->note($this->project()->id);
        $other = $this->project('Stock');

        $moved = $this->dispatch(new UpdateNoteCommand($note->id, UpdateNoteData::new(project: $other->id)));

        $this->assertSame($other->id, $moved->projectId->get());
    }
}
