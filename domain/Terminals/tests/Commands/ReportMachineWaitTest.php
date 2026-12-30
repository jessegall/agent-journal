<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use Domain\Terminals\Commands\ReportMachineWait\ReportMachineWaitCommand;
use Domain\Terminals\Events\TerminalNewsReported;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Tests\Concerns\OffersMachines;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReportMachineWaitCommand::class)]
final class ReportMachineWaitTest extends EngineTestCase
{
    use OffersMachines;
    use StartsTerminalChats;

    public function test_the_wait_is_told_once_and_only_while_the_machine_is_quiet(): void
    {
        $parent = $this->startedChat();
        $start = $this->startOnMachine($this->onlineMachine(), $parent);

        $this->asActor($parent->actorId, fn () => $this->dispatch($start));

        $work = MachineAgent::query()->sole();

        $this->dispatch(new ReportMachineWaitCommand($work->id));

        $this->assertTrue($work->refresh()->wait_reported_at->isEmpty());

        $this->travel(10)->minutes();
        $this->recordEvents();

        $this->dispatch(new ReportMachineWaitCommand($work->id));
        $this->dispatch(new ReportMachineWaitCommand($work->id));

        $this->assertTrue($work->refresh()->wait_reported_at->isDefined());
        $this->assertRaisedTimes(TerminalNewsReported::class, 1);
    }
}
