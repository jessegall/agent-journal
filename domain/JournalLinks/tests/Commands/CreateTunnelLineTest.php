<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Commands;

use Domain\JournalLinks\Commands\CreateTunnelLine\CreateTunnelLineCommand;
use Domain\JournalLinks\Events\JournalTunnelChanged;
use Domain\JournalLinks\Exceptions\TunnelUnknown;
use Domain\JournalLinks\Models\JournalTunnel;
use Override;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(CreateTunnelLineCommand::class)]
final class CreateTunnelLineTest extends EngineTestCase
{
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actingOwner();

        $this->recordEvents();
    }

    public function test_the_tunnel_waits_ten_minutes_for_the_sign_in_with_that_number(): void
    {
        $this->freezeSecond();

        $this->dispatch(new CreateTunnelLineCommand('tunler', 2));

        $tunnel = JournalTunnel::of('tunler');

        $this->assertSame(2, $tunnel->machine_number);
        $this->assertTrue($tunnel->code_expires_at->equalTo(now()->addMinutes(10)));
        $this->assertTrue($tunnel->oneTimeCode()->isDefined());
        $this->assertFalse($tunnel->isSignedIn());
        $this->assertRaised(JournalTunnelChanged::class);
    }

    public function test_a_new_line_replaces_the_one_before(): void
    {
        $this->dispatch(new CreateTunnelLineCommand('tunler'));

        $before = JournalTunnel::of('tunler')->oneTimeCode()->get();

        $this->travel(5)->seconds();

        $this->dispatch(new CreateTunnelLineCommand('tunler'));

        $this->assertFalse(JournalTunnel::query()->waitingOnCode($before)->exists());
    }

    public function test_a_service_the_journal_does_not_know_is_refused(): void
    {
        $this->expectException(TunnelUnknown::class);

        $this->dispatch(new CreateTunnelLineCommand('nobody'));
    }
}
