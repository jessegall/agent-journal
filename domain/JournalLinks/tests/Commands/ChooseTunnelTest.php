<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Commands;

use Domain\JournalLinks\Commands\ChooseTunnel\ChooseTunnelCommand;
use Domain\JournalLinks\Dto\TunnelReading;
use Domain\JournalLinks\Enums\TunnelProvider;
use Domain\JournalLinks\Enums\TunnelStatus;
use Domain\JournalLinks\Events\JournalTunnelChanged;
use Domain\JournalLinks\Models\JournalTunnel;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(ChooseTunnelCommand::class)]
final class ChooseTunnelTest extends EngineTestCase
{
    public function test_only_one_tunnel_is_chosen_at_a_time(): void
    {
        $this->actingOwner();

        $this->dispatch(new ChooseTunnelCommand(TunnelProvider::Tunler));

        $this->recordEvents();

        $this->dispatch(new ChooseTunnelCommand(TunnelProvider::Ngrok));

        $chosen = JournalTunnel::query()->chosen()->pluck('provider')->all();

        $this->assertSame([TunnelProvider::Ngrok], $chosen);
        $this->assertRaised(JournalTunnelChanged::class);
    }

    public function test_a_tunnel_chosen_again_starts_anew_under_its_own_name(): void
    {
        $this->actingOwner();

        $this->dispatch(new ChooseTunnelCommand(TunnelProvider::Tunler));

        $tunnel = JournalTunnel::of(TunnelProvider::Tunler);

        $this->seedAsCommand(static fn () => $tunnel->follow(new TunnelReading(TunnelStatus::Refused)));

        $this->dispatch(new ChooseTunnelCommand(TunnelProvider::Tunler));

        $again = JournalTunnel::of(TunnelProvider::Tunler);

        $this->assertSame(TunnelStatus::Starting, $again->state);
        $this->assertSame($tunnel->name, $again->name);
        $this->assertMatchesRegularExpression('/^journal-[a-z0-9]{12}$/', $again->name);
    }
}
