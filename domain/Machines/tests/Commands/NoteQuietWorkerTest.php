<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Commands;

use Domain\Machines\Commands\NoteQuietWorker\NoteQuietWorkerCommand;
use Domain\Machines\Events\MachineConnectionChanged;
use Domain\Machines\Tests\Concerns\ConnectsMachines;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NoteQuietWorkerCommand::class)]
final class NoteQuietWorkerTest extends EngineTestCase
{
    use ConnectsMachines;

    public function test_the_change_of_a_quiet_worker_is_raised(): void
    {
        $this->actor();

        $machine = $this->onlineMachine();

        $this->recordEvents();

        $this->dispatch(new NoteQuietWorkerCommand($machine->id));

        $this->assertRaised(MachineConnectionChanged::class);
    }
}
