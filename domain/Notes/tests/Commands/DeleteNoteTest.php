<?php

declare(strict_types=1);

namespace Domain\Notes\Tests\Commands;

use App\Engine\Records\RecordReference;
use Domain\Chat\Contracts\ChatApi;
use Domain\Chat\Models\DockItem;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Notes\Commands\DeleteNote\DeleteNoteCommand;
use Domain\Notes\Models\Note;
use Domain\Notes\Tests\Support\SeedsNotes;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(DeleteNoteCommand::class)]
final class DeleteNoteTest extends EngineTestCase
{
    use SeedsNotes;

    public function test_a_deleted_note_is_gone_and_leaves_every_dock(): void
    {
        $user = $this->actor();
        $chatId = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$user, $this->newActor()])->id;
        $note = $this->note($this->project()->id);

        $this->domain(ChatApi::class)->dock($chatId, RecordReference::to(Note::class, $note->id));
        $this->dispatch(new DeleteNoteCommand($note->id));

        $this->assertDatabaseCount('notes', 0);
        $this->assertSame(0, DockItem::query()->open()->count());
    }
}
