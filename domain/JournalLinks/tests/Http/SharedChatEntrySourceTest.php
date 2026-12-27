<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Http;

use App\Http\Data\DialogReferenceData;
use Domain\JournalLinks\Http\Dialogs\InviteJournalDialog;
use Domain\JournalLinks\Http\Dialogs\JoinJournalDialog;
use Domain\JournalLinks\Http\Extensions\SharedChatEntrySource;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SharedChatEntrySource::class)]
final class SharedChatEntrySourceTest extends EngineTestCase
{
    public function test_a_new_chat_offers_to_invite_and_to_join_a_journal(): void
    {
        $this->actor();

        $this->get('/chats/new')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('form.entries', 2)
            ->where('form.entries.0.label', 'Invite someone')
            ->where('form.entries.0.dialog.key', DialogReferenceData::to(InviteJournalDialog::class)->key)
            ->where('form.entries.1.label', 'Join a shared chat')
            ->where('form.entries.1.dialog.key', DialogReferenceData::to(JoinJournalDialog::class)->key));
    }
}
