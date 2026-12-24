<?php

declare(strict_types=1);

namespace Domain\Notes\Tests\Commands;

use Domain\Notes\Commands\ReadNote\ReadNoteCommand;
use Domain\Notes\Models\Note;
use Domain\Notes\Tests\Support\SeedsNotes;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(ReadNoteCommand::class)]
final class ReadNoteTest extends EngineTestCase
{
    use SeedsNotes;

    public function test_a_note_read_outside_a_chat_is_given_whole_and_stays_as_it_is(): void
    {
        $this->actor();

        $note = $this->note($this->project()->id, text: "203.0.113.7\n\nThe shop runs in /srv/shop.");
        $given = $this->dispatch(new ReadNoteCommand($note->id));

        $this->assertSame($note->text, $given->text);
        $this->assertEquals($note->updatedAt, Note::query()->findOrFail($note->id)->updated_at);
    }
}
