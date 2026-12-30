<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Some;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Artifacts\ArtifactsDomain;
use Domain\Artifacts\Commands\IssueArtifactLink\IssueArtifactLinkCommand;
use Domain\Artifacts\Enums\LinkEndReason;
use Domain\Artifacts\Models\ArtifactLink;
use Domain\Artifacts\Models\ArtifactLinkLease;
use Domain\Artifacts\Support\ArtifactLinkLeaseKeeper;
use Domain\Artifacts\Tests\Support\SharesByLink;
use Domain\JournalLinks\Commands\ChooseTunnel\ChooseTunnelCommand;
use Domain\JournalLinks\Commands\CloseTunnel\CloseTunnelCommand;
use Domain\JournalLinks\Commands\RecordTunnelState\RecordTunnelStateCommand;
use Domain\JournalLinks\Commands\SignOutOfTunnel\SignOutOfTunnelCommand;
use Domain\JournalLinks\Commands\SwitchTunnelService\SwitchTunnelServiceCommand;
use Domain\JournalLinks\Dto\TunnelReading;
use Domain\JournalLinks\Enums\TunnelFault;
use Domain\JournalLinks\Enums\TunnelStatus;
use Domain\JournalLinks\Http\Support\AddressedChatReader;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Support\ArtifactTunnelLinks;
use Domain\JournalLinks\Support\TunnelAddressDependents;
use Illuminate\Support\Facades\Storage;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

/**
 * What happens to links to artifacts as the address of the tunnel pauses, is left or comes back.
 */
#[TestSubject(ArtifactTunnelLinks::class)]
#[RequiresOptionalDomain(ArtifactsDomain::class)]
#[WritesRecords('a copy whose screens are made, which no command does yet')]
final class ArtifactTunnelLinksTest extends EngineTestCase
{
    use OpensTunnels;
    use SeedsJournalTunnels;
    use SharesByLink;

    private const string TUNNEL = 'https://first.tunler.example';

    private string $artifactId;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');
        Storage::fake('artifact-releases');
        config(['app.url' => 'http://localhost']);

        $person = $this->actingOwner();
        [, $this->artifactId] = $this->publishedScreen();

        $this->signIn($person);
        $this->fakeSecrets();
        $this->openAt($this->chosenTunnel('tunler'), self::TUNNEL);
        $this->dispatch(new UpdateSettingCommand(ArtifactLink::ON_SETTING, true));
        $this->keep();
        $this->shareThroughTheLease();
    }

    #[TestWith(['turn off'])]
    #[TestWith(['service off'])]
    #[TestWith(['sign out'])]
    #[TestWith(['another service'])]
    #[TestWith(['another address'])]
    #[TestWith(['name taken'])]
    public function test_leaving_the_address_ends_the_link(string $way): void
    {
        $this->assertSame(1, $this->app->make(TunnelAddressDependents::class)->count());
        $this->assertTrue($this->app->make(AddressedChatReader::class)->read()->links->isDefined());

        match ($way) {
            'turn off' => $this->dispatch(new CloseTunnelCommand()),
            'service off' => $this->dispatch(new SwitchTunnelServiceCommand('tunler', false)),
            'sign out' => $this->dispatch(new SignOutOfTunnelCommand('tunler')),
            'another service' => $this->dispatch(new ChooseTunnelCommand('ngrok')),
            'another address' => $this->openAt(JournalTunnel::of('tunler'), 'https://second.tunler.example'),
            'name taken' => $this->report(TunnelReading::closedFor(TunnelFault::NameTaken, TunnelStatus::Stopped)),
        };

        $this->assertSame(LinkEndReason::AddressLeft, $this->linkOf($this->artifactId)->end_reason->get());
        $this->assertSame(0, $this->app->make(TunnelAddressDependents::class)->count());
    }

    public function test_a_tunnel_that_stops_pauses_the_link_and_opens_it_again_at_the_same_address(): void
    {
        $this->report(new TunnelReading(TunnelStatus::Stopped, new Some(self::TUNNEL)));

        $this->assertTrue(ArtifactLinkLease::runningAddress()->isEmpty());
        $this->assertTrue($this->linkOf($this->artifactId)->secret_digest->isDefined());

        $this->openAt(JournalTunnel::of('tunler'), self::TUNNEL);
        $this->keep();

        $this->assertTrue(ArtifactLinkLease::runningAddress()->isDefined());
        $this->assertTrue($this->linkOf($this->artifactId)->secret_digest->isDefined());
    }

    public function test_the_lease_is_not_renewed_for_a_tunnel_last_seen_a_minute_ago(): void
    {
        ArtifactLinkLease::pause();

        $this->travel(61)->seconds();
        $this->keep();

        $this->assertTrue(ArtifactLinkLease::runningAddress()->isEmpty());
    }

    public function test_an_update_that_holds_the_journal_renews_nothing(): void
    {
        ArtifactLinkLease::pause();

        $this->app->maintenanceMode()->activate(['status' => 503]);

        try {
            $this->keep();
        } finally {
            $this->app->maintenanceMode()->deactivate();
        }

        $this->assertTrue(ArtifactLinkLease::runningAddress()->isEmpty());
    }

    /**
     * One round of a keeper that is due.
     */
    private function keep(): void
    {
        $this->forgetSharedServices();

        $this->app->make(ArtifactLinkLeaseKeeper::class)->run();
    }

    /**
     * Shares the artifact at the address the keeper leased.
     */
    private function shareThroughTheLease(): void
    {
        $release = $this->readyRelease($this->artifactId);

        $this->dispatch(new IssueArtifactLinkCommand(
            $this->artifactId,
            $this->approval($release),
        ));
    }

    /**
     * Has the program of the tunnel say how it is.
     */
    private function report(TunnelReading $reading): void
    {
        $this->dispatch(new RecordTunnelStateCommand(JournalTunnel::of('tunler')->id, $reading));
    }
}
