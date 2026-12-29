<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Enums\StopReason;
use App\Engine\Shell\Events\BackgroundProcessEnded;
use App\Engine\Shell\Events\ShellSegmentStopped;
use App\Engine\Shell\Exceptions\ProcessRefused;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessQueue;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(StopProcessCommand::class)]
final class StopProcessTest extends AgentContainerTestCase
{
    public function test_a_running_process_is_stopped_once_its_end_is_reported_and_keeps_what_it_printed(): void
    {
        $this->workingAgent();

        $started = $this->startProcess();

        $this->writeOutput($started, 'listening');

        $this->dispatch(new StopProcessCommand($started->id));

        $process = Process::query()->findOrFail($started->id);

        $this->assertSame(ProcessStatus::Running, $process->status);
        $this->assertTrue($process->stopping()->isRequested());

        $this->recordEnd($started);

        $process->refresh();

        $this->assertSame(ProcessStatus::Stopped, $process->status);
        $this->assertSame('listening', $process->output->get());
    }

    public function test_a_stopped_process_whose_program_says_it_went_well_never_counts_as_one_that_did(): void
    {
        $this->workingAgent();

        $started = $this->startProcess();

        $this->dispatch(new StopProcessCommand($started->id));
        $this->recordEnd($started, exitCode: 0);

        $process = Process::query()->findOrFail($started->id);

        $this->assertSame([ProcessStatus::Stopped, 143], [$process->status, $process->exit_code->get()]);

        $this->recordEvents();
        $this->recordEnd($started, exitCode: 0);

        $this->assertRaised(
            ShellSegmentStopped::class,
            static fn (ShellSegmentStopped $stopped): bool => $stopped->exitCode === 143,
        );
    }

    public function test_the_end_of_a_stopped_process_names_no_exit_code(): void
    {
        $this->workingAgent();

        $started = $this->startProcess();

        $this->dispatch(new StopProcessCommand($started->id));
        $this->recordEvents();
        $this->dispatch(new FinishProcessCommand($started->id, FinishProcessData::new(143)));

        $this->assertRaised(
            BackgroundProcessEnded::class,
            static fn (BackgroundProcessEnded $ended): bool => $ended->exitCode->isEmpty() && ! $ended->isEndUnknown,
        );
    }

    public function test_a_stopped_process_keeps_who_stopped_it_first(): void
    {
        $this->workingAgent();

        $started = $this->startProcess();
        $first = $this->newActor();

        $this->asActor($first, fn () => $this->dispatch(new StopProcessCommand($started->id)));
        $this->asActor($this->newActor(), fn () => $this->dispatch(new StopProcessCommand($started->id)));
        $this->recordEvents();
        $this->dispatch(new FinishProcessCommand($started->id, FinishProcessData::new(143)));

        $process = Process::query()->findOrFail($started->id);

        $this->assertSame(StopReason::Requested, $process->stop_reason->get());
        $this->assertSame($first->actorId(), $process->stopper_actor_id->get());
        $this->assertRaised(
            BackgroundProcessEnded::class,
            static fn (BackgroundProcessEnded $ended): bool => $ended->stopReason->select(StopReason::Requested)->isDefined()
                && $ended->stopperActorId->select($first->actorId())->isDefined(),
        );
    }

    public function test_a_stop_in_a_container_that_nobody_reports_and_left_nothing_is_known_to_have_ended_it(): void
    {
        $this->workingAgent();

        $started = $this->startProcess();

        $this->dispatch(new StopProcessCommand($started->id));
        $this->travel(3)->minutes();
        $this->recordEvents();
        $this->dispatch(new StopProcessCommand($started->id));

        $this->assertRaised(
            BackgroundProcessEnded::class,
            static fn (BackgroundProcessEnded $ended): bool => ! $ended->isEndUnknown,
        );
    }

    public function test_a_process_that_ended_is_not_stopped(): void
    {
        $this->workingAgent();

        $started = $this->startProcess();

        $this->dispatch(new StopProcessCommand($started->id));
        $this->recordEnd($started);

        $this->assertThrows(
            fn () => $this->dispatch(new StopProcessCommand($started->id)),
            static fn (ProcessRefused $refused): bool => ! str_contains($refused->getMessage(), $started->id),
        );
    }

    public function test_stopping_a_queued_process_does_not_send_it_to_the_launcher(): void
    {
        $this->workingAgent();
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 1));
        $first = $this->startProcess();
        $queued = $this->startProcess();
        $remaining = $this->startProcess();
        $execs = count($this->docker->execs);

        $this->recordEvents();
        $stopped = $this->dispatch(new StopProcessCommand($queued->id));

        $this->assertSame(ProcessStatus::Stopped, $stopped->status);
        $this->assertTrue($stopped->startedAt->isEmpty());
        $this->assertCount($execs, $this->docker->execs);
        $this->assertNotRaised(ShellSegmentStopped::class);
        $this->assertSame(ProcessStatus::Running, Process::query()->findOrFail($first->id)->status);
        $this->assertSame(1, Process::query()->findOrFail($remaining->id)->queuePosition());
    }
}
