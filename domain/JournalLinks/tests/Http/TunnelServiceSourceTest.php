<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Http;

use App\Engine\Options\Some;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\SignIns\Dto\SignIn;
use App\Engine\SignIns\Dto\SignInDetails;
use Domain\JournalLinks\Commands\CloseTunnel\CloseTunnelCommand;
use Domain\JournalLinks\Commands\RecordTunnelReach\RecordTunnelReachCommand;
use Domain\JournalLinks\Commands\RecordTunnelState\RecordTunnelStateCommand;
use Domain\JournalLinks\Commands\SignInToTunnel\SignInToTunnelCommand;
use Domain\JournalLinks\Commands\SwitchTunnelService\SwitchTunnelServiceCommand;
use Domain\JournalLinks\Dto\TunnelReading;
use Domain\JournalLinks\Data\TunnelReachData;
use Domain\JournalLinks\Enums\TunnelReach;
use Domain\JournalLinks\Enums\TunnelStatus;
use Domain\JournalLinks\Http\Support\TunnelServiceSource;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Support\MachineTunnel;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Domain\JournalLinks\Tests\Support\SeedsJournalTunnels;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\ReplacesTestTranslations;

/**
 * The services of tunnels as they stand among the integrations.
 */
#[TestSubject(TunnelServiceSource::class)]
final class TunnelServiceSourceTest extends EngineTestCase
{
    use ReplacesTestTranslations;
    use SeedsJournalLinks;
    use SeedsJournalTunnels;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.url' => 'http://localhost']);

        $this->freezeTime();
        $this->actingOwner();
        $this->fakeSecrets();
    }

    public function test_only_an_owner_finds_them(): void
    {
        $this->chosenTunnel('ngrok');

        $this->openTunler();

        $lines = array_column($this->source()->services(), 'line', 'name');

        $this->assertSame([
            'Tunler' => 'Tunnel · In use',
            'ngrok' => 'Tunnel · Signed in · Not in use · Another device can use this address',
        ], $lines);

        $this->assertTrue($this->source()->has('tunler'));
        $this->assertFalse($this->source()->has('nobody'));

        $this->asActor($this->newActor(), function (): void {
            $this->assertSame([], $this->source()->services());
            $this->assertFalse($this->source()->has('tunler'));
        });
    }

    public function test_a_signed_in_service_is_taken_in_one_press_and_a_turned_off_one_turned_on(): void
    {
        $this->dispatch(new SignInToTunnelCommand('tunler', new SignIn('key-of-tunler')));
        $this->dispatch(new SignInToTunnelCommand('ngrok', new SignIn('key-of-ngrok')));
        $this->dispatch(new CloseTunnelCommand());

        [$tunler, $ngrok] = $this->source()->services();

        $this->assertSame('Turn on', $tunler->action->get()->label);
        $this->assertSame('Tunnel · Turned off', $tunler->line);
        $this->assertSame('Use', $ngrok->action->get()->label);
        $this->assertStringContainsString('provider=ngrok', $ngrok->action->get()->href->get());

        $this->dispatch(new SwitchTunnelServiceCommand('ngrok', false));

        [, $off] = $this->source()->services();

        $this->assertTrue($off->action->isEmpty());
        $this->assertSame('Tunnel · Off', $off->line);
    }

    #[TestWith([true, 'Also used by 1 chat · 1 invite · machines'])]
    #[TestWith([false, 'Also used by 1 chat · 1 invite'])]
    public function test_the_button_says_what_else_opens_with_it(bool $takesMachines, string $opens): void
    {
        $this->dispatch(new UpdateSettingCommand(MachineTunnel::SETTING, $takesMachines));
        $this->dispatch(new SignInToTunnelCommand('tunler', new SignIn('key-of-tunler')));
        $this->dispatch(new CloseTunnelCommand());
        $this->hostLink($this->actingOwner());
        $this->invite($this->actingOwner());

        [$tunler] = $this->source()->services();

        $this->assertSame("Tunnel · Turned off · {$opens}", $tunler->line);
    }

    #[TestWith([TunnelStatus::Refused, 'Tunnel · Needs you', true])]
    #[TestWith([TunnelStatus::Starting, 'Tunnel · Starting…', false])]
    #[TestWith([TunnelStatus::Stopped, "Tunnel · Couldn't start", false])]
    public function test_the_line_of_the_one_in_use_says_how_its_tunnel_is(
        TunnelStatus $state,
        string $line,
        bool $needsUser,
    ): void {
        $tunnel = $this->chosenTunnel('tunler');

        $this->dispatch(new RecordTunnelStateCommand($tunnel->id, new TunnelReading($state)));

        [$tunler] = $this->source()->services();

        $this->assertSame($line, $tunler->line);
        $this->assertSame($needsUser, $tunler->needsUser);
    }

    public function test_the_page_of_one_shows_whose_sign_in_it_has_and_never_its_key(): void
    {
        $this->openTunler();

        $shown = $this->source()->contentOf('tunler');

        $this->assertStringNotContainsString('made-for-the-journal', $shown->toJson());
        $this->assertTrue($shown->isOn);
        $this->assertSame('In use', $shown->state);
        $this->assertSame('smith', $shown->username->get());
        $this->assertSame('tunler.example', $shown->server->get());
        $this->assertTrue($shown->keptUntil->isEmpty());
        $this->assertSame('Sign out', $shown->signOut->get()->label);
        $this->assertSame(__('journal-links.service.ends_there', ['service' => 'Tunler']), $shown->signOutNote->get());
        $this->assertTrue($shown->signOutQuestion->isEmpty());
    }

    public function test_a_sign_in_from_a_computer_says_so_and_goes_on_working_there(): void
    {
        $this->dispatch(new SignInToTunnelCommand('ngrok', new SignIn('key-of-the-computer')->takenOver()));

        $shown = $this->source()->contentOf('ngrok');

        $this->assertSame(__('journal-links.machine.from'), $shown->signedInFrom->get());
        $this->assertSame(__('journal-links.machine.shared').' · '.__('journal-links.service.ends_here'), $shown->signOutNote->get());
    }

    public function test_turning_it_off_or_signing_out_first_names_what_stops(): void
    {
        $this->replaceTranslations('journal-links', [
            'tunnels.question.service_off' => 'pause=:service',
            'tunnels.question.sign_out' => 'disconnect=:service',
            'tunnels.question.stops' => 'affected-chats',
        ]);

        $this->openTunler();

        $this->hostLink($this->actingOwner());

        $shown = $this->source()->contentOf('tunler');

        $off = $shown->offQuestion->get();
        $signOut = $shown->signOutQuestion->get();

        $this->assertSame(['Website'], array_column($off->ends, 'name'));
        $this->assertSame(['Website'], array_column($signOut->ends, 'name'));
    }

    public function test_a_service_that_is_off_says_until_when_its_account_is_kept(): void
    {
        $this->openTunler();

        $this->dispatch(new CloseTunnelCommand());
        $this->dispatch(new SwitchTunnelServiceCommand('tunler', false));

        $shown = $this->source()->contentOf('tunler');

        $this->assertFalse($shown->isOn);
        $this->assertSame('Off', $shown->state);
        $this->assertTrue(now()->startOfSecond()->addDays(30)->equalTo($shown->keptUntil->get()));
    }

    /**
     * The tunnel of Tunler, open with a sign-in that was made for this journal.
     */
    private function openTunler(): JournalTunnel
    {
        $details = new SignInDetails(new Some('smith'), new Some('tunler.example'));

        $this->chosenTunnel('tunler');

        $this->dispatch(new SignInToTunnelCommand('tunler', new SignIn('made-for-the-journal', $details, false)));

        $tunnel = JournalTunnel::of('tunler');
        $open = new TunnelReading(TunnelStatus::Open, new Some('https://a.tunler.example'), isAddressKept: true);

        $this->dispatch(new RecordTunnelStateCommand($tunnel->id, $open));
        $reached = TunnelReachData::from([
            'address' => 'https://a.tunler.example',
            'reach' => TunnelReach::Reached,
        ]);

        $this->dispatch(new RecordTunnelReachCommand($tunnel->id, $reached));

        return $tunnel->refresh();
    }

    /**
     * Where the services come from.
     */
    private function source(): TunnelServiceSource
    {
        return $this->app->make(TunnelServiceSource::class);
    }
}
