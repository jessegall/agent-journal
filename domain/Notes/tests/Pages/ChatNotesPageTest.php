<?php

declare(strict_types=1);

namespace Domain\Notes\Tests\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Notes\Http\Pages\ChatNotesPage;
use Domain\Notes\Models\Note;
use Domain\Notes\Tests\Support\SeedsNotes;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[RequiresOptionalDomain(ChatDomain::class)]
#[TestSubject(ChatNotesPage::class)]
final class ChatNotesPageTest extends EngineTestCase
{
    use SeedsInbox;
    use SeedsNotes;

    public function test_the_docked_notes_open_beside_the_chat(): void
    {
        $chatId = $this->openInbox('Talk', [$this->actor()])->id;
        $note = $this->note($this->project()->id);

        $this->note($note->projectId->get(), 'Not docked');

        $this->domain(ChatApi::class)->dockRecord($chatId, RecordReference::to(Note::class, $note->id));

        $address = route('chats.notes.show', [
            'inbox' => $chatId,
            'record' => $note->id,
        ], absolute: false);

        $this->get(route('chats.notes', $chatId))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('items.items', 1)
            ->where('items.items.0.href', $address));
    }
}
