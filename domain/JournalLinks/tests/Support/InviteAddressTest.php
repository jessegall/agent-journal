<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Support;

use App\Engine\Options\Some;
use Domain\JournalLinks\Commands\ChooseTunnel\ChooseTunnelCommand;
use Domain\JournalLinks\Commands\CreateJournalInvite\CreateJournalInviteCommand;
use Domain\JournalLinks\Commands\RecordTunnelState\RecordTunnelStateCommand;
use Domain\JournalLinks\Data\CreateJournalInviteData;
use Domain\JournalLinks\Data\MadeInviteData;
use Domain\JournalLinks\Dto\TunnelReading;
use Domain\JournalLinks\Enums\TunnelStatus;
use Domain\JournalLinks\Exceptions\JournalLinkRefused;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Support\InviteAddress;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(InviteAddress::class)]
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

        $this->openTunnel('tunler');

        $made = $this->made();

        $this->assertStringStartsWith(self::TUNNEL.'/journal-invites/', $made->link);
        $this->assertFalse($made->isTemporary);
    }

    public function test_the_domain_of_the_journal_goes_before_the_tunnel(): void
    {
        config(['app.url' => 'https://journal.example']);

        $this->openTunnel('tunler');

        $made = $this->made();

        $this->assertStringStartsWith('https://journal.example/', $made->link);
        $this->assertFalse($made->isTemporary);
    }

    #[TestWith(['http://plain.tunler.example'])]
    #[TestWith(['https://192.168.1.10'])]
    #[TestWith(['https://journal.local'])]
    #[TestWith(['https://journal-abc.tunler.example/elsewhere'])]
    public function test_an_address_that_is_not_https_on_a_public_name_makes_no_link(string $address): void
    {
        config(['app.url' => 'http://localhost']);

        $tunnel = $this->chosenTunnel('tunler');

        $this->dispatch(new RecordTunnelStateCommand($tunnel->id, new TunnelReading(TunnelStatus::Open, new Some($address))));

        $this->assertThrows($this->made(...), JournalLinkRefused::class);
    }

    public function test_a_name_from_before_and_a_program_not_seen_of_late_make_no_link(): void
    {
        config(['app.url' => 'http://localhost']);

        $tunnel = $this->openTunnel('tunler');

        $this->travel(91)->seconds();

        $this->assertThrows($this->made(...), JournalLinkRefused::class);

        $this->dispatch(new ChooseTunnelCommand('tunler'));
        $remembered = new TunnelReading(TunnelStatus::Open, new Some(self::TUNNEL), isRemembered: true);
        $this->dispatch(new RecordTunnelStateCommand($tunnel->id, $remembered));

        $this->assertThrows($this->made(...), JournalLinkRefused::class);
    }

    public function test_a_link_through_an_address_that_changes_says_so(): void
    {
        config(['app.url' => 'http://localhost']);

        $this->openTunnel('ngrok');

        $this->assertTrue($this->made()->isTemporary);
    }

    public function test_a_tunnel_that_stopped_leads_to_no_invite(): void
    {
        config(['app.url' => 'http://localhost']);

        $tunnel = $this->openTunnel('tunler');

        $this->dispatch(new RecordTunnelStateCommand($tunnel->id, new TunnelReading(TunnelStatus::Stopped)));

        $this->assertThrows($this->made(...), JournalLinkRefused::class);
    }

    /**
     * A tunnel of the service that is open.
     */
    private function openTunnel(string $provider): JournalTunnel
    {
        $tunnel = $this->chosenTunnel($provider);
        $reading = new TunnelReading(TunnelStatus::Open, new Some(self::TUNNEL), $provider === 'tunler');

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
