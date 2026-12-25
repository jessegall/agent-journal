<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Http;

use App\Http\Data\DialogReferenceData;
use Domain\JournalLinks\Http\Dialogs\InviteJournalDialog;
use Domain\JournalLinks\Http\Dialogs\JoinJournalDialog;
use Domain\JournalLinks\Http\Extensions\SharedChatEntrySource;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(JoinJournalDialog::class)]
#[Tests(InviteJournalDialog::class)]
#[Tests(SharedChatEntrySource::class)]
final class SharedChatDialogsTest extends EngineTestCase
{
    use SeedsJournalLinks;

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

    public function test_the_dialog_lists_only_the_invites_of_the_user_that_still_work(): void
    {
        config(['app.url' => 'https://journal.example']);

        $actor = $this->actor();
        $open = $this->invite($actor);
        $cancelled = $this->invite($actor);

        $this->seedAsCommand(static fn () => $cancelled->cancel());

        $this->invite($actor, expiresAt: now()->subMinute());
        $this->invite($this->newActor());

        $dialog = DialogReferenceData::to(InviteJournalDialog::class);

        $this->assertDialog('/files', $dialog, fn (AssertableInertia $page) => $page
            ->where('dialog.isPublic', true)
            ->has('dialog.invites', 1)
            ->where('dialog.invites.0.id', $open->id)
            ->where('dialog.invites.0.label', 'Website'));
    }

    public function test_a_journal_nobody_outside_can_reach_says_so_with_its_address(): void
    {
        config(['app.url' => 'http://localhost']);

        $this->actingOwner();
        $this->actingAs($this->newActor());

        $dialog = DialogReferenceData::to(InviteJournalDialog::class);

        $this->assertDialog('/files', $dialog, fn (AssertableInertia $page) => $page
            ->where('dialog.isPublic', false)
            ->where('dialog.address', 'http://localhost')
            ->where('dialog.settingsHref', null));
    }

    public function test_an_invite_to_a_chat_that_ended_starts_with_its_name_and_not_with_that_of_somebody_else(): void
    {
        $mine = $this->hostLink($this->actingOwner());
        $theirs = $this->hostLink($this->newActor());

        $again = DialogReferenceData::forRecord(InviteJournalDialog::class, $mine->id);
        $foreign = DialogReferenceData::forRecord(InviteJournalDialog::class, $theirs->id);

        $this->assertDialog('/files', $again, fn (AssertableInertia $page) => $page
            ->where('dialog.label', 'Website'));

        $this->assertDialog('/files', $foreign, fn (AssertableInertia $page) => $page
            ->where('dialog.label', null));
    }

    public function test_an_owner_is_led_to_the_settings_of_the_tunnel(): void
    {
        $this->actingOwner();

        $dialog = DialogReferenceData::to(InviteJournalDialog::class);

        $this->assertDialog('/files', $dialog, fn (AssertableInertia $page) => $page
            ->where('dialog.settingsHref', route('settings.tunnels')));
    }
}
