<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Commands;

use Domain\Machines\Commands\RecordMachineProgramRefused\RecordMachineProgramRefusedCommand;
use Domain\Machines\Events\MachineConnectionChanged;
use Domain\Machines\Models\Machine;
use Domain\Machines\Tests\Concerns\RunsOlderProgram;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RecordMachineProgramRefusedCommand::class)]
final class RecordMachineProgramRefusedTest extends EngineTestCase
{
    use RunsOlderProgram;

    public function test_the_reason_is_kept_short_and_said_once(): void
    {
        $this->actor();
        $this->openSecureJournal();
        $this->reachConnectionService();
        $machine = $this->connectedMachine();
        $this->recordEvents();
        $command = new RecordMachineProgramRefusedCommand($machine->id, str_repeat('a', 250));

        $this->dispatch($command);
        $this->dispatch($command);

        $kept = Machine::query()->findOrFail($machine->id);

        $this->assertSame(str_repeat('a', 200), $kept->update_refused->get());
        $this->assertRaisedTimes(MachineConnectionChanged::class, 1);
    }
}
