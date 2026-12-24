<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Enums\NativeStatus;
use Domain\Core\Agents\Jobs\InterruptQuietSubagents;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(InterruptQuietSubagents::class)]
final class InterruptQuietSubagentsTest extends EngineTestCase
{
    use RecordsNativeChildren;

    public function test_a_child_that_was_cut_off_is_interrupted_and_its_run_ends(): void
    {
        [, $childRunId] = $this->workingChild();

        $this->travel(21)->minutes();
        $this->interruptQuiet();

        $this->assertSame(NativeStatus::Interrupted, $this->childStatus());
        $this->assertTrue(DriverRun::query()->findOrFail($childRunId)->is_ended);
    }

    public function test_a_child_that_was_just_heard_of_works_on(): void
    {
        [, $childRunId] = $this->workingChild();

        $this->travel(19)->minutes();
        $this->interruptQuiet();

        $this->assertWorksOn($childRunId);
    }

    public function test_a_child_whose_tool_still_runs_works_on(): void
    {
        [, $childRunId] = $this->workingChild();

        $this->play($childRunId, 'claude', 'subagent tool call');

        $this->travel(3)->hours();
        $this->interruptQuiet();

        $this->assertWorksOn($childRunId);
    }

    public function test_the_stop_of_an_interrupted_child_still_counts(): void
    {
        [$hostRunId] = $this->workingChild();

        $this->travel(21)->minutes();
        $this->interruptQuiet();
        $this->play($hostRunId, 'claude', 'subagent stop');

        $this->assertSame(NativeStatus::Finished, $this->childStatus());
    }

    /**
     * A native child at work: the ids of its host's run and of its own.
     *
     * @return array{string, string}
     */
    private function workingChild(): array
    {
        $this->actor();

        $host = $this->host();
        $hostRunId = $this->runOf($host->actorId, 'claude');
        $child = $this->startedChildOf($host, $hostRunId);

        return [$hostRunId, $this->observedRunOf($child, $hostRunId)->id];
    }

    /**
     * @return NativeStatus
     */
    private function childStatus(): NativeStatus
    {
        return Agent::query()->has('nativeOccurrence')->sole()->getNativeOccurrence()->status;
    }

    /**
     * @return void
     */
    private function interruptQuiet(): void
    {
        $this->app->make(InterruptQuietSubagents::class)->handle($this->app->make(CommandBus::class));
    }

    /**
     * @return void
     */
    private function assertWorksOn(string $childRunId): void
    {
        $this->assertSame(NativeStatus::Running, $this->childStatus());
        $this->assertFalse(DriverRun::query()->findOrFail($childRunId)->is_ended);
    }
}
