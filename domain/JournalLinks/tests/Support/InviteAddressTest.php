<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Support;

use App\Engine\Options\Some;
use Domain\JournalLinks\Commands\CloseTunnel\CloseTunnelCommand;
use Domain\JournalLinks\Commands\CreateJournalInvite\CreateJournalInviteCommand;
use Domain\JournalLinks\Commands\RecordTunnelState\RecordTunnelStateCommand;
use Domain\JournalLinks\Data\CreateJournalInviteData;
use Domain\JournalLinks\Data\MadeInviteData;
use Domain\JournalLinks\Dto\TunnelReading;
use Domain\JournalLinks\Enums\TunnelProvider;
use Domain\JournalLinks\Enums\TunnelStatus;
use Domain\JournalLinks\Exceptions\JournalLinkRefused;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Support\InviteAddress;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(InviteAddress::class)]
final class InviteAddressTest extends EngineTestCase
{
    use SeedsJournalTunnels;

    private const string TUNNEL = 'https://journal-abc.tunler.example';

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingOwner();

        $this->fakeSecrets();
    }

    public function test_a_journal_at_home_invites_through_its_open_tunnel(): void
    {
        config(['app.url' => 'http://localhost']);

        $this->openTunnel(TunnelProvider::Tunler);

        $made = $this->made();

        $this->assertStringStartsWith(self::TUNNEL.'/journal-invites/', $made->link);
        $this->assertFalse($made->isTemporary);
    }

    public function test_the_tunnel_goes_before_a_public_address(): void
    {
        config(['app.url' => 'https://journal.example']);

        $this->openTunnel(TunnelProvider::Tunler);

        $this->assertStringStartsWith(self::TUNNEL, $this->made()->link);

        $this->dispatch(new CloseTunnelCommand());

        $this->assertStringStartsWith('https://journal.example/', $this->made()->link);
    }

    public function test_a_link_through_an_address_that_changes_says_so(): void
    {
        config(['app.url' => 'http://localhost']);

        $this->openTunnel(TunnelProvider::Ngrok);

        $this->assertTrue($this->made()->isTemporary);
    }

    public function test_a_tunnel_that_stopped_leads_to_no_invite(): void
    {
        config(['app.url' => 'http://localhost']);

        $tunnel = $this->openTunnel(TunnelProvider::Tunler);

        $this->dispatch(new RecordTunnelStateCommand($tunnel->id, new TunnelReading(TunnelStatus::Stopped)));

        $this->assertThrows($this->made(...), JournalLinkRefused::class);
    }

    /**
     * A tunnel of the service that is open.
     */
    private function openTunnel(TunnelProvider $provider): JournalTunnel
    {
        $tunnel = $this->chosenTunnel($provider);
        $reading = new TunnelReading(TunnelStatus::Open, new Some(self::TUNNEL));

        $this->dispatch(new RecordTunnelStateCommand($tunnel->id, $reading));

        return $tunnel;
    }

    /**
     * An invite the acting user makes.
     */
    private function made(): MadeInviteData
    {
        return $this->dispatch(new CreateJournalInviteCommand(CreateJournalInviteData::new('Website')));
    }
}
