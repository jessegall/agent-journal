<?php

declare(strict_types=1);

namespace Domain\Notes\Tests\Commands;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;
use Domain\Chat\Models\DockItem;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Notes\Commands\DeleteNote\DeleteNoteCommand;
use Domain\Notes\Models\Note;
use Domain\Notes\Tests\Support\SeedsNotes;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[RequiresOptionalDomain(ChatDomain::class)]
#[TestSubject(DeleteNoteCommand::class)]
final class DeleteNoteTest extends EngineTestCase
{
    use SeedsInbox;
    use SeedsNotes;

    public function test_a_deleted_note_is_gone_and_leaves_every_dock(): void
    {
        $user = $this->actor();
        $chatId = $this->openInbox('Talk', [$user, $this->newActor()])->id;
        $note = $this->note($this->project()->id);

        $this->domain(ChatApi::class)->dockRecord($chatId, RecordReference::to(Note::class, $note->id));
        $this->dispatch(new DeleteNoteCommand($note->id));

        $this->assertDatabaseCount('notes', 0);
        $this->assertSame(0, DockItem::query()->open()->count());
    }
}
