<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Shell\Commands\HoldProcess\HoldProcessCommand;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Models\Process;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(HoldProcessCommand::class)]
final class HoldProcessTest extends AgentContainerTestCase
{
    public function test_a_held_process_waits_outside_the_line_and_has_not_started(): void
    {
        $this->workingAgent();
        $process = $this->startProcess();

        $this->dispatch(new HoldProcessCommand($process->id));

        $held = Process::query()->findOrFail($process->id);

        $this->assertSame(ProcessStatus::Queued, $held->status);
        $this->assertTrue($held->started_at->isEmpty());
        $this->assertSame(0, Process::query()->queuedInBackground()->count());
        $this->assertSame(1, Process::query()->awaitingContainer()->count());
    }
}
