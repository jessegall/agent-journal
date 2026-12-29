<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Commands;

use Domain\JournalLinks\Commands\ChooseTunnel\ChooseTunnelCommand;
use App\Engine\Options\Some;
use Domain\JournalLinks\Commands\RecordTunnelState\RecordTunnelStateCommand;
use Domain\JournalLinks\Dto\TunnelReading;
use Domain\JournalLinks\Enums\TunnelStatus;
use Domain\JournalLinks\Events\JournalTunnelChanged;
use Domain\JournalLinks\Exceptions\JournalLinkRefused;
use Domain\JournalLinks\Models\JournalInvite;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Support\AddressFingerprint;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Domain\JournalLinks\Tests\Support\SeedsJournalTunnels;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChooseTunnelCommand::class)]
final class ChooseTunnelTest extends EngineTestCase
{
    use SeedsJournalLinks;
    use SeedsJournalTunnels;

    public function test_only_one_tunnel_is_chosen_at_a_time(): void
    {
        $this->actingOwner();

        $this->dispatch(new ChooseTunnelCommand('tunler'));

        $this->recordEvents();

        $this->dispatch(new ChooseTunnelCommand('ngrok'));

        $chosen = JournalTunnel::query()->chosen()->pluck('provider')->all();

        $this->assertSame(['ngrok'], $chosen);
        $this->assertRaised(JournalTunnelChanged::class);
    }

    public function test_a_tunnel_chosen_again_starts_anew_under_its_own_name(): void
    {
        $this->actingOwner();

        $this->dispatch(new ChooseTunnelCommand('tunler'));

        $tunnel = JournalTunnel::of('tunler');

        $this->seedAsCommand(static fn () => $tunnel->follow(new TunnelReading(TunnelStatus::Refused)));

        $this->dispatch(new ChooseTunnelCommand('tunler'));

        $again = JournalTunnel::of('tunler');

        $this->assertSame(TunnelStatus::Starting, $again->state);
        $this->assertSame($tunnel->name, $again->name);
        $this->assertMatchesRegularExpression('/^journal-[a-z0-9]{12}$/', $again->name);
    }

    public function test_a_switch_confirmed_after_things_changed_is_refused_and_the_next_one_ends_the_hosted_chats(): void
    {
        config(['app.url' => 'http://localhost']);
        $owner = $this->actingOwner();
        $this->fakeSecrets();
        $tunnel = $this->chosenTunnel('tunler');
        $this->dispatch(new RecordTunnelStateCommand($tunnel->id, new TunnelReading(TunnelStatus::Open, new Some('https://a.tunler.example'))));
        $asked = $this->app->make(AddressFingerprint::class)->current();
        $link = $this->hostLink($owner);
        $invite = $this->invite($owner);

        $this->assertRefusedAsChanged($asked);

        $seen = $this->app->make(AddressFingerprint::class)->current();

        $this->dispatch(new ChooseTunnelCommand('ngrok', new Some($seen)));

        $this->assertTrue($link->refresh()->hasEnded());
        $this->assertFalse(JournalInvite::query()->open()->whereKey($invite->id)->exists());

        $this->assertRefusedAsChanged($seen);
    }

    private function assertRefusedAsChanged(string $seen): void
    {
        try {
            $this->dispatch(new ChooseTunnelCommand('ngrok', new Some($seen)));
            $this->fail('A stale confirmation went through.');
        } catch (JournalLinkRefused $refused) {
            $this->assertSame('journal_tunnel.changed', $refused->refusal);
        }
    }
}
