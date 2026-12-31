<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Machines\Mcp\Tools\IndexMachinesTool;
use Domain\Machines\Tests\Concerns\ConnectsMachines;
use Domain\Machines\Tests\Concerns\ReachesConnectionService;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(IndexMachinesTool::class)]
final class IndexMachinesToolTest extends EngineTestCase
{
    use ConnectsMachines;
    use ReachesConnectionService;

    public function test_a_journal_owner_sees_only_their_connected_machines_and_can_filter_by_status(): void
    {
        $this->actor();
        $this->onlineMachine('Other user’s machine');

        $this->actingOwner();
        $this->connectedMachine('Old laptop');
        $this->travel(2)->minutes();

        $active = $this->onlineMachine('Current laptop');

        $this->assertNotEmpty($this->offerMachine()->oneTimeCode()->get());

        JournalServer::tool(IndexMachinesTool::class, [])
            ->assertHasNoErrors()
            ->assertSee(['"name":"Old laptop"', '"name":"Current laptop"'])
            ->assertDontSee(['Other user', $this->machineKey($active->id), 'keyDigest']);

        JournalServer::tool(IndexMachinesTool::class, ['filter' => 'online'])
            ->assertHasNoErrors()
            ->assertSee('"drivers":["codex"]')
            ->assertSee('"agentsAtOnce":2')
            ->assertDontSee('Old laptop');
    }

    public function test_a_machine_that_only_runs_processes_is_listed_with_its_id(): void
    {
        $this->actingOwner();
        $this->openSecureJournal();
        $this->reachConnectionService();

        $machine = $this->processMachine();

        JournalServer::tool(IndexMachinesTool::class, [])
            ->assertHasNoErrors()
            ->assertSee(['"id":"'.$machine->id.'"', '"runsProcesses":{"isOnline":false}'])
            ->assertDontSee(['processKey', 'keyDigest']);
    }
}
