<?php

declare(strict_types=1);

namespace Tests\Commands\Processes;

use App\Access\Exceptions\ActorNotAllowed;
use App\Bus\Contracts\CommandBus;
use App\Processes\Commands\StopProcessRun\StopProcessRunCommand;
use App\Processes\Dtos\SegmentKey;
use App\Processes\Enums\LifecycleStatus;
use App\Processes\Exceptions\StopRefused;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The agent that started a run stops it with a reason: a claimed run is asked to stop and waits for its supervisor's
 * report, a run never claimed stops at once, a run that already ended is refused, and so is another agent.
 */
#[TestsCommand(StopProcessRunCommand::class)]
final class StopProcessRunTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_claimed_run_is_requested_to_stop_and_stays_running_until_its_supervisor_reports(): void
    {
        $stopReason = 'not needed';
        $run = $this->journal->owner()->agent('Runner')->actAs('Runner')
            ->processRun('Read', 'cat composer.json')
            ->runningSegment('Read', new SegmentKey(1, 1, 'cat'))
            ->processRunCalled('Read');
        $run->consumeFor('runner-key', (string) config('app.key'));
        $bus = $this->app->make(CommandBus::class);

        $bus->run(new StopProcessRunCommand($run->id, $stopReason));
        $bus->run(new StopProcessRunCommand($run->id, 'again'));

        $run->refresh();
        $this->assertSame(
            [LifecycleStatus::Running, $stopReason, true, true],
            [$run->lifecycle, $run->stop_reason, $run->isStale(), $run->stop_requested_at !== null],
        );
    }

    public function test_a_run_never_claimed_is_stopped_at_once_and_a_second_stop_is_refused(): void
    {
        $run = $this->journal->owner()->agent('Runner')->actAs('Runner')
            ->createAdmittedProcessRun('Read', 'cat composer.json');
        $bus = $this->app->make(CommandBus::class);

        $bus->run(new StopProcessRunCommand($run->id, 'not needed'));

        $this->assertSame(LifecycleStatus::Stopped, $run->refresh()->lifecycle);
        $this->assertThrows(fn () => $bus->run(new StopProcessRunCommand($run->id, 'again')), StopRefused::class);
    }

    public function test_another_agent_is_refused(): void
    {
        $run = $this->journal->owner()->agent('Runner')->agent('Other')->actAs('Runner')
            ->createAdmittedProcessRun('Read', 'cat composer.json');

        $this->journal->actAs('Other')->assertRefused(
            ActorNotAllowed::class,
            fn () => $this->journal->run(new StopProcessRunCommand($run->id, 'not mine')),
        );
    }
}
