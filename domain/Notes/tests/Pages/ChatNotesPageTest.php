<?php

declare(strict_types=1);

namespace Domain\Notes\Tests\Pages;

use App\Engine\Records\RecordReference;
use Domain\Chat\Contracts\ChatApi;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Notes\Http\Pages\ChatNotesPage;
use Domain\Notes\Models\Note;
use Domain\Notes\Tests\Support\SeedsNotes;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(ChatNotesPage::class)]
final class ChatNotesPageTest extends EngineTestCase
{
    use SeedsNotes;

    public function test_the_docked_notes_open_beside_the_chat(): void
    {
        $chatId = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$this->actor()])->id;
        $note = $this->note($this->project()->id);

        $this->note($note->projectId->get(), 'Not docked');

        $this->domain(ChatApi::class)->dock($chatId, RecordReference::to(Note::class, $note->id));

        $address = route('chats.notes.show', [
            'inbox' => $chatId,
            'record' => $note->id,
        ]);

        $this->get(route('chats.notes', $chatId))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('items.items', 1)
            ->where('items.items.0.href', $address));
    }
}
