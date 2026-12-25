<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Commands;

use Domain\JournalLinks\Commands\ChooseTunnel\ChooseTunnelCommand;
use Domain\JournalLinks\Commands\SwitchTunnelService\SwitchTunnelServiceCommand;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Tests\Support\SeedsJournalTunnels;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(SwitchTunnelServiceCommand::class)]
final class SwitchTunnelServiceTest extends EngineTestCase
{
    use SeedsJournalTunnels;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingOwner();

        $this->fakeSecrets();
    }

    public function test_a_service_that_is_turned_off_closes_its_tunnel_and_keeps_its_sign_in(): void
    {
        $this->chosenTunnel('tunler');

        $this->dispatch(new SwitchTunnelServiceCommand('tunler', false));

        $tunnel = JournalTunnel::of('tunler');

        $this->assertFalse($tunnel->is_service_on);
        $this->assertTrue($tunnel->isSignedIn());
        $this->assertFalse(JournalTunnel::query()->turnedOn()->exists());

        $this->dispatch(new SwitchTunnelServiceCommand('tunler', true));

        $this->assertTrue($tunnel->refresh()->is_service_on);
        $this->assertFalse(JournalTunnel::query()->turnedOn()->exists());
    }

    public function test_the_other_service_goes_on_when_one_is_turned_off(): void
    {
        $this->chosenTunnel('ngrok');
        $this->chosenTunnel('tunler');

        $this->dispatch(new SwitchTunnelServiceCommand('ngrok', false));

        $this->assertSame('tunler', JournalTunnel::query()->turnedOn()->value('provider'));
    }

    public function test_a_service_that_is_used_again_is_on(): void
    {
        $this->chosenTunnel('tunler');

        $this->dispatch(new SwitchTunnelServiceCommand('tunler', false));
        $this->dispatch(new ChooseTunnelCommand('tunler'));

        $this->assertTrue(JournalTunnel::of('tunler')->is_service_on);
    }
}
