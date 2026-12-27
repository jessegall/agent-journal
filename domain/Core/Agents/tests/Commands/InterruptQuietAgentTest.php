<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use Domain\Core\Agents\Commands\InterruptQuietAgent\InterruptQuietAgentCommand;
use Domain\Core\Agents\Enums\NativeStatus;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(InterruptQuietAgentCommand::class)]
final class InterruptQuietAgentTest extends EngineTestCase
{
    use RecordsNativeChildren;

    public function test_a_working_native_agent_is_interrupted_and_one_that_finished_stays_finished(): void
    {
        $this->actor();

        $host = $this->host();
        $hostRunId = $this->runOf($host->actorId, 'claude');
        $command = new InterruptQuietAgentCommand($this->startedChildOf($host, $hostRunId)->id);

        $this->dispatch($command);
        $this->assertSame(NativeStatus::Interrupted, $this->childStatus());

        $this->play($hostRunId, 'claude', 'subagent stop');
        $this->dispatch($command);
        $this->assertSame(NativeStatus::Finished, $this->childStatus());
    }

    private function childStatus(): NativeStatus
    {
        return Agent::query()->has('nativeOccurrence')->sole()->getNativeOccurrence()->status;
    }
}
