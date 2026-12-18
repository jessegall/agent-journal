<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use App\Engine\Options\None;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Testing\Attributes\ListenerTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Enums\NativeStatus;
use Domain\Core\Agents\Listeners\InterruptNativeSubagents;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;

#[ListenerTest(InterruptNativeSubagents::class)]
final class InterruptNativeSubagentsTest extends EngineTestCase
{
    use RecordsNativeChildren;

    public function test_a_child_still_running_when_its_run_ends_is_interrupted(): void
    {
        $runId = $this->runOf($this->host()->actorId, 'codex', None::create());

        $this->play($runId, 'codex', 'subagent start');

        $this->dispatch(new EndDriverRunCommand($runId));

        $this->assertDatabaseHas('native_occurrences', [
            'driver_run_id' => $runId,
            'status' => NativeStatus::Interrupted->value,
        ]);
    }

    public function test_a_child_is_interrupted_also_when_its_host_was_deleted(): void
    {
        $host = $this->host();
        $runId = $this->runOf($host->actorId, 'codex');

        $this->play($runId, 'codex', 'subagent start');

        $this->dispatch(new DeleteAgentCommand($host->id, DeleteAgentData::from(['force' => true])));

        $this->assertDatabaseHas('native_occurrences', [
            'driver_run_id' => $runId,
            'status' => NativeStatus::Interrupted->value,
        ]);
    }
}
