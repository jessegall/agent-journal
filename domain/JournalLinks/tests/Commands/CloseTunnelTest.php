<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Commands;

use Domain\JournalLinks\Commands\CloseTunnel\CloseTunnelCommand;
use Domain\JournalLinks\Enums\TunnelProvider;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Tests\Support\SeedsJournalTunnels;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(CloseTunnelCommand::class)]
final class CloseTunnelTest extends EngineTestCase
{
    use SeedsJournalTunnels;

    public function test_a_closed_tunnel_keeps_its_key_for_the_next_time(): void
    {
        $this->actingOwner();

        $secrets = $this->fakeSecrets();
        $tunnel = $this->chosenTunnel(TunnelProvider::Ngrok);

        $this->dispatch(new CloseTunnelCommand());

        $this->assertFalse(JournalTunnel::query()->chosen()->exists());
        $this->assertTrue($secrets->holds($tunnel->refresh()->key_reference->get()));
    }
}
