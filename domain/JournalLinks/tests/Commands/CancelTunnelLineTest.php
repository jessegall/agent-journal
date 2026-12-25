<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Commands;

use Domain\JournalLinks\Commands\CancelTunnelLine\CancelTunnelLineCommand;
use Domain\JournalLinks\Commands\CreateTunnelLine\CreateTunnelLineCommand;
use Domain\JournalLinks\Models\JournalTunnel;
use Override;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(CancelTunnelLineCommand::class)]
final class CancelTunnelLineTest extends EngineTestCase
{
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actingOwner();
    }

    public function test_the_code_of_the_line_works_no_longer(): void
    {
        $this->dispatch(new CreateTunnelLineCommand('tunler'));
        $this->dispatch(new CancelTunnelLineCommand('tunler'));

        $tunnel = JournalTunnel::of('tunler');

        $this->assertTrue($tunnel->oneTimeCode()->isEmpty());
        $this->assertTrue($tunnel->code_actor_id->isEmpty());
    }

    public function test_a_service_that_was_never_used_stays_that_way(): void
    {
        $this->dispatch(new CancelTunnelLineCommand('tunler'));

        $this->assertDatabaseCount('journal_tunnels', 0);
    }
}
