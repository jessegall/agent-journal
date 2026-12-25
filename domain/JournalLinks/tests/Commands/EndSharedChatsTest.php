<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Commands;

use App\Engine\Options\Some;
use Domain\JournalLinks\Commands\ChooseTunnel\ChooseTunnelCommand;
use Domain\JournalLinks\Commands\CloseTunnel\CloseTunnelCommand;
use Domain\JournalLinks\Commands\EndSharedChats\EndSharedChatsCommand;
use Domain\JournalLinks\Commands\RecordTunnelState\RecordTunnelStateCommand;
use Domain\JournalLinks\Dto\TunnelReading;
use Domain\JournalLinks\Enums\JournalLinkStatus;
use Domain\JournalLinks\Enums\LinkEnding;
use Domain\JournalLinks\Enums\TunnelStatus;
use Domain\JournalLinks\Models\JournalInvite;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Domain\JournalLinks\Tests\Support\SeedsJournalTunnels;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

/**
 * Which change of the address ends the chats that know the old one, and which leaves them.
 */
#[Tests(EndSharedChatsCommand::class)]
final class EndSharedChatsTest extends EngineTestCase
{
    use SeedsJournalLinks;
    use SeedsJournalTunnels;

    private JournalLink $link;

    private JournalInvite $invite;

    protected function setUp(): void
    {
        parent::setUp();

        $owner = $this->actingOwner();

        $this->fakeSecrets();
        $this->chosenTunnel('ngrok');
        $this->openAt($this->chosenTunnel('tunler'), 'https://first.tunler.example');

        $this->link = $this->hostLink($owner);
        $this->invite = $this->invite($owner);
    }

    public function test_another_service_ends_them_at_once_and_going_back_does_not_bring_them_back(): void
    {
        $this->dispatch(new ChooseTunnelCommand('ngrok'));

        $this->assertEnded();

        $this->dispatch(new ChooseTunnelCommand('tunler'));

        $this->assertEnded();
    }

    public function test_another_address_of_the_same_service_ends_them(): void
    {
        $this->openAt(JournalTunnel::of('tunler'), 'https://second.tunler.example');

        $this->assertEnded();
    }

    public function test_a_tunnel_that_closes_and_opens_at_its_address_leaves_them(): void
    {
        $this->dispatch(new CloseTunnelCommand());
        $this->dispatch(new ChooseTunnelCommand('tunler'));

        $this->openAt(JournalTunnel::of('tunler'), 'https://first.tunler.example');

        $this->assertSame(JournalLinkStatus::Active, $this->link->refresh()->state);
        $this->assertTrue($this->invite->refresh()->cancelled_at->isEmpty());
    }

    /**
     * Has the program of the tunnel say that it opened at the address.
     */
    private function openAt(JournalTunnel $tunnel, string $address): void
    {
        $reading = new TunnelReading(TunnelStatus::Open, new Some($address), isAddressKept: true);

        $this->dispatch(new RecordTunnelStateCommand($tunnel->id, $reading));
    }

    /**
     * The chat ended as the address changed, and the invite opens nothing any more.
     */
    private function assertEnded(): void
    {
        $this->assertSame(JournalLinkStatus::Ended, $this->link->refresh()->state);
        $this->assertSame(LinkEnding::Moved, $this->link->ending->get());
        $this->assertTrue($this->invite->refresh()->cancelled_at->isDefined());
    }
}
