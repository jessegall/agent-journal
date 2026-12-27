<?php

declare(strict_types=1);

namespace Domain\Notes\Tests\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\Screens\Attributes\ChildScreen;
use Domain\Chat\ChatDomain;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Notes\Http\Pages\ChatNotePage;
use Domain\Notes\Http\Pages\ChatNotesPage;
use Domain\Notes\Tests\Support\SeedsNotes;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[RequiresOptionalDomain(ChatDomain::class)]
#[TestSubject(ChatNotePage::class)]
final class ChatNotePageTest extends EngineTestCase
{
    use SeedsInbox;
    use SeedsNotes;

    public function test_a_note_reads_beside_the_chat_and_adds_no_tab(): void
    {
        $chatId = $this->openInbox('Talk', [$this->actor()])->id;
        $note = $this->note($this->project()->id);

        $address = route('chats.notes.show', [
            'inbox' => $chatId,
            'record' => $note->id,
        ]);

        $key = ChildScreen::of(ChatNotesPage::class)->key;

        $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('record.title', 'Test server')
            ->where('panel.openKey', $key)
            ->where('panel.tabs', static fn (Collection $tabs): bool => ! $tabs->pluck('key')->contains($key)));
    }
}
