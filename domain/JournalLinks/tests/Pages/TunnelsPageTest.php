<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Pages;

use App\Engine\Options\Some;
use Domain\JournalLinks\Commands\ChooseTunnel\ChooseTunnelCommand;
use Domain\JournalLinks\Commands\CloseTunnel\CloseTunnelCommand;
use Domain\JournalLinks\Commands\CreateJournalInvite\CreateJournalInviteCommand;
use Domain\JournalLinks\Commands\CreateTunnelLine\CreateTunnelLineCommand;
use Domain\JournalLinks\Commands\RecordTunnelState\RecordTunnelStateCommand;
use Domain\JournalLinks\Commands\SignOutOfTunnel\SignOutOfTunnelCommand;
use Domain\JournalLinks\Commands\SwitchTunnelService\SwitchTunnelServiceCommand;
use Domain\JournalLinks\Data\CreateJournalInviteData;
use Domain\JournalLinks\Dto\TunnelReading;
use Domain\JournalLinks\Enums\TunnelStatus;
use Domain\JournalLinks\Http\Pages\TunnelsPage;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Domain\JournalLinks\Tests\Support\SeedsJournalTunnels;
use Illuminate\Support\Collection;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesUpdaterReports;

#[TestSubject(TunnelsPage::class)]
final class TunnelsPageTest extends EngineTestCase
{
    use SeedsJournalLinks;
    use SeedsJournalTunnels;
    use WritesUpdaterReports;

    private const string ADDRESS = 'https://journal-abc.tunler.example';

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.url' => 'http://localhost']);

        $this->actingOwner();

        $this->fakeSecrets();
    }

    public function test_without_a_sign_in_it_offers_both_services_with_their_forms(): void
    {
        $this->page()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('sectionComponent.path', 'components/tunnels/Tunnels')
            ->where('tunnels.address.state', 'Off')
            ->where('tunnels.address.address', null)
            ->where('tunnels.address.close', null)
            ->where('tunnels.address.open', null)
            ->where('tunnels.services.0.name', 'Tunler')
            ->where('tunnels.services.0.canSignIn', true)
            ->has('tunnels.services.0.form.fields', 4)
            ->has('tunnels.services.0.form.pastedKeyFields', 2)
            ->where('tunnels.services.1.name', 'ngrok')
            ->where('tunnels.uses.0.state', 'Unavailable')
            ->etc());
    }

    public function test_a_sign_in_on_the_computer_is_offered_with_whose_it_is(): void
    {
        $this->writeReport('sign-ins', "ngrok\t1\t\t\ntunler\t2\tsmith\tb.example\n");
        $this->writeReport('reported', time()."\n");

        $this->page()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('tunnels.services.0.found.0.line', 'smith · b.example')
            ->where('tunnels.services.0.found.0.answers', [
                'username' => 'smith',
                'server' => 'b.example',
            ])
            ->where('tunnels.services.0.found.0.use.label', 'Use')
            ->where('tunnels.services.0.machineLine', null)
            ->where('tunnels.services.1.found.0.line', 'ngrok token')
            ->etc());
    }

    public function test_the_line_is_shown_with_its_question_and_holds_nothing_of_the_computer(): void
    {
        $this->freezeSecond();

        $this->writeReport('sign-ins', "tunler\t1\tada\ta.example\ntunler\t2\tsmith\tb.example\n");
        $this->writeReport('reported', time()."\n");

        $this->dispatch(new CreateTunnelLineCommand('tunler', 2));

        $code = JournalTunnel::of('tunler')->oneTimeCode()->get();

        $this->page()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('tunnels.services.0.machineLine.command', 'curl -fsSL "'.route('journal-tunnels.line', $code).'" | sh')
            ->where('tunnels.services.0.machineLine.question', 'Use Tunler as smith for this journal? [y/N]')
            ->where('tunnels.services.0.machineLine.expiresAt', now()->addMinutes(10)->toIso8601String())
            ->has('tunnels.services.0.machineLine.cancel')
            ->where('tunnels.services.1.machineLine', null)
            ->etc());

        $this->travel(11)->minutes();

        $this->page()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('tunnels.services.0.machineLine', null)
            ->etc());
    }

    public function test_a_journal_with_a_public_address_of_its_own_needs_no_service(): void
    {
        config(['app.url' => 'https://journal.example.com']);

        $this->page()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('tunnels.address.state', 'On')
            ->where('tunnels.address.note', 'This server')
            ->where('tunnels.address.address', 'https://journal.example.com')
            ->where('tunnels.services', [])
            ->etc());
    }

    public function test_an_open_tunnel_shows_its_address_and_never_its_key(): void
    {
        $tunnel = $this->tunnelIn(TunnelStatus::Open, 'the-key');

        $this->page()
            ->assertDontSee('the-key')
            ->assertDontSee($tunnel->key_reference->get())
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('tunnels.address.state', 'On')
                ->where('tunnels.address.address', self::ADDRESS)
                ->where('tunnels.address.close.label', 'Turn off')
                ->where('tunnels.address.open', null)
                ->whereNot('tunnels.address.since', null)
                ->where('tunnels.services.0.line', 'tunler.example')
                ->where('tunnels.services.0.isUsed', true)
                ->where('tunnels.services.0.isOpen', true)
                ->where('tunnels.services.0.canSignIn', false)
                ->etc());
    }

    #[TestWith([TunnelStatus::Starting, 'Starting', 'Cancel', ''])]
    #[TestWith([TunnelStatus::Refused, 'Needs you', 'Turn off', ''])]
    #[TestWith([TunnelStatus::Stopped, "Couldn't start", 'Turn off', 'Try again'])]
    public function test_each_state_shows_what_can_be_done_about_it(
        TunnelStatus $status,
        string $state,
        string $closing,
        string $opening,
    ): void {
        $this->tunnelIn($status);

        $this->page()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('tunnels.address.state', $state)
            ->where('tunnels.address.isWorking', false)
            ->where('tunnels.address.needsSignIn', $status === TunnelStatus::Refused)
            ->where('tunnels.address.close.label', $closing)
            ->where('tunnels.address.open', static fn (mixed $open): bool => (
                data_get($open, 'label', '') === $opening
            ))
            ->etc());
    }

    public function test_a_tunnel_that_is_turned_off_stays_the_one_in_use_and_goes_on_again(): void
    {
        $this->tunnelIn(TunnelStatus::Open);

        $this->dispatch(new CloseTunnelCommand());

        $this->page()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('tunnels.address.state', 'Off')
            ->where('tunnels.address.address', self::ADDRESS)
            ->where('tunnels.address.close', null)
            ->where('tunnels.address.open.label', 'Turn on')
            ->where('tunnels.services.0.isUsed', true)
            ->where('tunnels.services.0.isOpen', false)
            ->etc());

        $this->dispatch(new ChooseTunnelCommand('tunler'));

        $this->assertTrue(JournalTunnel::query()->turnedOn()->exists());
    }

    public function test_the_other_service_somebody_signed_in_to_can_be_used_in_its_place(): void
    {
        $this->chosenTunnel('ngrok');
        $this->chosenTunnel('tunler');

        $this->page()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('tunnels.services.0.use', null)
            ->where('tunnels.services.1.isUsed', false)
            ->where('tunnels.services.1.use.label', 'Use')
            ->etc());
    }

    public function test_what_uses_the_address_shows_whether_it_works_and_only_counts_what_is_of_others(): void
    {
        $this->tunnelIn(TunnelStatus::Open);

        $this->dispatch(new CreateJournalInviteCommand(CreateJournalInviteData::new('Delivery days')));

        $this->asActor($this->newActor(), fn () => $this->dispatch(
            new CreateJournalInviteCommand(CreateJournalInviteData::new('A private matter')),
        ));

        $this->page()->assertDontSee('A private matter')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('tunnels.uses.0.name', 'Open invites')
            ->where('tunnels.uses.0.line', 'Delivery days, 1 from another user')
            ->where('tunnels.uses.0.state', __('journal-links.tunnels.uses.works'))
            ->etc());

        $this->dispatch(new CloseTunnelCommand());

        $this->page()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('tunnels.uses.0.state', __('journal-links.tunnels.uses.invites.stopped'))
            ->etc());
    }

    public function test_a_switch_and_turning_off_first_name_the_chats_they_end_or_stop(): void
    {
        $owner = $this->actingOwner();

        $this->chosenTunnel('ngrok');
        $this->tunnelIn(TunnelStatus::Open);
        $this->hostLink($owner);
        $this->invite($owner);

        $this->page()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('tunnels.services.1.question.title', 'Switch to ngrok?')
            ->where('tunnels.services.1.question.endsLabel', __('journal-links.tunnels.question.ends'))
            ->where('tunnels.services.1.question.confirm', 'End 1 chat and switch')
            ->where('tunnels.services.1.question.oldAddress', self::ADDRESS)
            ->where('tunnels.services.1.question.ends.0.journal', 'Journal of Ada')
            ->where('tunnels.services.1.question.ends.1.journal', 'Open invite')
            ->where('tunnels.address.closeQuestion.confirm', 'Turn off')
            ->has('tunnels.address.closeQuestion.ends', 2)
            ->etc());
    }

    public function test_another_account_at_the_service_in_use_is_asked_about_with_what_it_ends(): void
    {
        $owner = $this->actingOwner();

        $this->tunnelIn(TunnelStatus::Refused);

        $this->hostLink($owner);

        $warning = trans_choice('journal-links.tunnels.question.warning', 1);

        $this->page()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('tunnels.services.0.signedInAs', ['server' => 'tunler.example'])
            ->where('tunnels.services.0.question.confirm', 'End 1 chat and continue')
            ->where('tunnels.services.0.warning', $warning)
            ->where('tunnels.address.closeQuestion', null)
            ->etc());
    }

    public function test_nothing_is_asked_while_nobody_uses_the_address(): void
    {
        $this->chosenTunnel('ngrok');

        $this->tunnelIn(TunnelStatus::Open);

        $this->page()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('tunnels.services.0.question', null)
            ->where('tunnels.services.0.warning', null)
            ->where('tunnels.services.1.question', null)
            ->where('tunnels.address.closeQuestion', null)
            ->etc());
    }

    public function test_after_signing_out_there_is_no_service_and_the_next_one_still_asks_first(): void
    {
        $owner = $this->actingOwner();

        $this->tunnelIn(TunnelStatus::Open);
        $this->hostLink($owner);

        $this->dispatch(new SignOutOfTunnelCommand('tunler'));

        $this->page()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('tunnels.address.state', 'Off')
            ->where('tunnels.address.note', 'No service')
            ->where('tunnels.address.address', null)
            ->where('tunnels.services.0.canSignIn', true)
            ->where('tunnels.services.0.isUsed', false)
            ->where('tunnels.services.1.question.title', 'Switch to ngrok?')
            ->etc());
    }

    public function test_a_service_that_is_off_is_not_offered_and_none_at_all_can_be_turned_on_in_place(): void
    {
        $this->tunnelIn(TunnelStatus::Open);

        $this->dispatch(new SwitchTunnelServiceCommand('tunler', false));

        $this->page()->assertInertia(fn (AssertableInertia $page) => $page
            ->has('tunnels.services', 1)
            ->where('tunnels.services.0.key', 'ngrok')
            ->where('tunnels.address.address', null)
            ->where('tunnels.offers', [])
            ->etc());

        $this->dispatch(new SwitchTunnelServiceCommand('ngrok', false));

        $this->page()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('tunnels.services', [])
            ->where('tunnels.address.note', __('journal-links.tunnels.none_on'))
            ->where('tunnels.offers.0.label', 'Turn on Tunler')
            ->etc());
    }

    public function test_only_an_owner_sees_the_page_and_its_link_with_a_mark_when_it_waits(): void
    {
        $this->withExceptionHandling();

        $this->tunnelIn(TunnelStatus::Refused);

        $this->get('/settings')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('sectionGroups.0.links', static fn (Collection $links): bool => (
                $links->firstWhere('label', 'Tunnels')['needsUser'] === true
            ))
            ->etc());

        $this->actingAs($this->newActor());

        $this->get('/settings/tunnels')->assertNotFound();

        $this->get('/settings')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('sectionGroups.0.links', static fn (Collection $links): bool => (
                ! $links->pluck('label')->contains('Tunnels')
            ))
            ->etc());
    }

    /**
     * The tunnel of Tunler in the state, at its address.
     */
    private function tunnelIn(TunnelStatus $state, string $key = 'key-of-the-test'): JournalTunnel
    {
        $tunnel = $this->chosenTunnel('tunler', $key);

        $this->dispatch(new RecordTunnelStateCommand($tunnel->id, new TunnelReading($state, new Some(self::ADDRESS))));

        return $tunnel->refresh();
    }

    /**
     * The page Tunnels.
     */
    private function page(): TestResponse
    {
        return $this->get('/settings/tunnels');
    }
}
