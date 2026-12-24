<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Commands;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use Domain\JournalLinks\Commands\ChooseTunnel\ChooseTunnelCommand;
use Domain\JournalLinks\Commands\RecordTunnelState\RecordTunnelStateCommand;
use Domain\JournalLinks\Dto\TunnelReading;
use Domain\JournalLinks\Enums\TunnelProvider;
use Domain\JournalLinks\Enums\TunnelStatus;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Tests\Support\SeedsJournalTunnels;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(RecordTunnelStateCommand::class)]
final class RecordTunnelStateTest extends EngineTestCase
{
    use SeedsJournalTunnels;

    private const string FIRST = 'https://3f9a.ngrok.example';

    private const string SECOND = 'https://77c1.ngrok.example';

    public function test_an_open_tunnel_gives_its_address_until_it_stops(): void
    {
        $tunnel = $this->tunnel(TunnelProvider::Ngrok);

        $this->open($tunnel, self::FIRST);

        $this->assertEquals(new Some(self::FIRST), $tunnel->refresh()->openAddress());

        $this->dispatch(new RecordTunnelStateCommand($tunnel->id, new TunnelReading(TunnelStatus::Stopped)));

        $this->assertEquals(new None(), $tunnel->refresh()->openAddress());
        $this->assertSame(self::FIRST, $tunnel->address->get());
    }

    public function test_an_address_counts_as_kept_once_a_new_start_gives_it_again(): void
    {
        $tunnel = $this->tunnel(TunnelProvider::Ngrok);

        $this->open($tunnel, self::FIRST);

        $this->assertTrue($tunnel->refresh()->isAddressTemporary());

        $this->open($tunnel, self::FIRST);

        $this->assertTrue($tunnel->refresh()->isAddressTemporary(), 'The same start says nothing of the next.');

        $this->dispatch(new ChooseTunnelCommand(TunnelProvider::Ngrok));
        $this->open($tunnel, self::FIRST);

        $this->assertFalse($tunnel->refresh()->isAddressTemporary());

        $this->dispatch(new ChooseTunnelCommand(TunnelProvider::Ngrok));
        $this->open($tunnel, self::SECOND);

        $this->assertTrue($tunnel->refresh()->isAddressTemporary());
    }

    public function test_the_address_of_tunler_stays(): void
    {
        $tunnel = $this->tunnel(TunnelProvider::Tunler);

        $this->open($tunnel, 'https://journal-abc.tunler.example');

        $this->assertFalse($tunnel->refresh()->isAddressTemporary());
    }

    /**
     * A chosen tunnel of the service.
     */
    private function tunnel(TunnelProvider $provider): JournalTunnel
    {
        $this->actingOwner();

        $this->fakeSecrets();

        return $this->chosenTunnel($provider);
    }

    /**
     * Keeps that the tunnel is open at the address.
     */
    private function open(JournalTunnel $tunnel, string $address): void
    {
        $reading = new TunnelReading(TunnelStatus::Open, new Some($address));

        $this->dispatch(new RecordTunnelStateCommand($tunnel->id, $reading));
    }
}
