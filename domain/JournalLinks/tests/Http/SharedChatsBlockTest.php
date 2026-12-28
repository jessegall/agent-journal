<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Http;

use Domain\JournalLinks\Commands\CreateJournalInvite\CreateJournalInviteCommand;
use Domain\JournalLinks\Data\CreateJournalInviteData;
use Domain\JournalLinks\Http\Settings\SharedChatsBlock;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SharedChatsBlock::class)]
final class SharedChatsBlockTest extends EngineTestCase
{
    use SeedsJournalLinks;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.url' => 'https://journal.example.com']);
    }

    public function test_it_shows_the_chats_and_invites_of_the_user_alone_above_the_settings(): void
    {
        $this->fakeSecrets();
        $this->actor();

        $this->dispatch(new CreateJournalInviteCommand(CreateJournalInviteData::new('Delivery days')));

        $this->settings()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('section.title', 'Shared chats')
            ->where('sectionBlockComponent.path', 'components/shared/SharedChats')
            ->where('settingsBlock.isReachable', true)
            ->where('settingsBlock.tunnelsHref', null)
            ->where('settingsBlock.chats', [])
            ->where('settingsBlock.invites.0.label', 'Delivery days')
            ->etc());

        $this->actor();

        $this->settings()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('settingsBlock.invites', [])
            ->etc());
    }

    public function test_a_chat_shows_whether_it_works_until_it_ended(): void
    {
        $link = $this->hostLink($this->actor());

        $this->settings()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('settingsBlock.chats.0.state', 'Connected')
            ->where('settingsBlock.chats.0.invitedBy', 'Invited by you')
            ->where('settingsBlock.chats.0.leave.label', 'Leave')
            ->etc());

        config(['app.url' => 'http://localhost']);

        $this->settings()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('settingsBlock.chats.0.state', 'Offline')
            ->etc());

        $this->seedAsCommand(static fn () => $link->leave());

        $this->settings()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('settingsBlock.chats.0.state', 'Closed')
            ->where('settingsBlock.chats.0.leave', null)
            ->where('settingsBlock.chats.0.again.label', 'Invite again')
            ->whereNot('settingsBlock.chats.0.endedAt', null)
            ->etc());
    }

    public function test_an_owner_of_a_journal_nobody_reaches_is_led_to_the_tunnels(): void
    {
        config(['app.url' => 'http://localhost']);

        $this->actingOwner();

        $this->settings()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('settingsBlock.isReachable', false)
            ->where('settingsBlock.tunnelsHref', route('settings.tunnels'))
            ->etc());
    }

    /**
     * The settings of shared chats.
     */
    private function settings(): TestResponse
    {
        return $this->get('/settings/domains/shared-chats');
    }
}
