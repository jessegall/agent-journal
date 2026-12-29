<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Commands\FillProcessLine\FillProcessLineCommand;
use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Data\RecordShellSegmentSignalData;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Enums\ProcessType;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Events\ProcessMovedUp;
use App\Engine\Shell\Jobs\TryProcessLineAgain;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessQueue;
use App\Engine\Shell\Resources\ProcessResource;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\MeasuresProcesses;
use Tests\Support\MovesCommandsToBackground;
use Tests\Support\WritesMachineFiles;

#[TestSubject(FillProcessLineCommand::class)]
final class FillProcessLineTest extends AgentContainerTestCase
{
    use CountsDatabaseQueries;
    use MeasuresProcesses;
    use MovesCommandsToBackground;
    use WritesMachineFiles;

    public function test_one_whose_work_runs_elsewhere_and_one_that_only_waits_start_at_once_and_hold_no_place(): void
    {
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 1));
        $this->workingAgent();

        $external = CreateBackgroundProcessData::new(
            'Tests on the server',
            'ssh box ./test',
            ProcessType::Test,
            isExternal: true,
        );
        $waiting = CreateBackgroundProcessData::new('Wait for the release', 'gh run watch', ProcessType::Monitor);

        foreach ([$external, $waiting] as $data) {
            $started = $this->dispatch(new CreateBackgroundProcessCommand($data));

            $this->assertSame(ProcessStatus::Running, $this->statusOf($started));
        }

        $this->assertSame(ProcessStatus::Running, $this->statusOf($this->startProcess()));

        $queued = $this->startProcess();
        $late = $this->dispatch(new CreateBackgroundProcessCommand($external));

        $this->assertSame(ProcessStatus::Queued, $this->statusOf($queued));
        $this->assertSame(ProcessStatus::Running, $this->statusOf($late));
    }

    public function test_a_process_reports_that_it_moved_up_when_one_before_it_starts(): void
    {
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 1));
        $this->workingAgent();

        $this->startProcess();
        $this->startProcess();

        $last = $this->startProcess();

        $this->recordEvents();
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 2));
        $this->dispatch(new FillProcessLineCommand());

        $this->assertRaised(
            ProcessMovedUp::class,
            static fn (ProcessMovedUp $event): bool => $event->processId === $last->id,
        );
    }

    public function test_short_processes_have_twice_the_places_of_the_long_ones_until_a_user_chooses_their_number(): void
    {
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 1));
        $this->workingAgent();

        $long = $this->startProcess();
        $running = [$this->startShortProcess(), $this->startShortProcess()];
        $waiting = [$this->startShortProcess(), $this->startShortProcess()];

        foreach ([$long, ...$running] as $process) {
            $this->assertSame(ProcessStatus::Running, $this->statusOf($process));
        }

        foreach ($waiting as $process) {
            $this->assertSame(ProcessStatus::Queued, $this->statusOf($process));
        }

        $this->dispatch(new UpdateSettingCommand(ProcessQueue::SHORT_LIMIT, 3));

        $this->assertSame(ProcessStatus::Running, $this->statusOf($waiting[0]));
        $this->assertSame(ProcessStatus::Queued, $this->statusOf($waiting[1]));
        $this->assertSame(1, $this->app->make(ProcessQueue::class)->usedSlotCount());
    }

    public function test_the_places_for_short_processes_follow_those_for_long_ones(): void
    {
        $queue = $this->app->make(ProcessQueue::class);
        $settings = $this->app->make(Settings::class);

        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 4));

        $this->assertSame(8, $queue->shortSlotCount());
        $this->assertSame(8, $settings->numberOf(ProcessQueue::SHORT_LIMIT));

        $this->dispatch(new UpdateSettingCommand(ProcessQueue::SHORT_LIMIT, 5));
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 2));

        $this->assertSame(5, $queue->shortSlotCount());
        $this->assertSame(5, $settings->numberOf(ProcessQueue::SHORT_LIMIT));
    }

    public function test_a_short_process_runs_beside_the_long_ones_and_the_next_waits_for_it_alone(): void
    {
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 1));
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::SHORT_LIMIT, 1));
        $this->workingAgent();

        $long = $this->startProcess();
        $nextLong = $this->startProcess();
        $short = $this->startShortProcess();
        $nextShort = $this->startShortProcess();

        $this->assertSame(ProcessStatus::Running, $this->statusOf($short));
        $this->assertSame(ProcessStatus::Queued, $this->statusOf($nextShort));
        $this->assertSame(1, Process::query()->findOrFail($nextShort->id)->queuePosition());

        $this->recordEnd($short, 0);

        $this->assertSame(ProcessStatus::Running, $this->statusOf($nextShort));
        $this->assertSame(ProcessStatus::Queued, $this->statusOf($nextLong));

        $this->recordEnd($long, 0);

        $this->assertSame(ProcessStatus::Running, $this->statusOf($nextLong));
    }

    public function test_one_machines_full_queue_does_not_hold_another_machines_process(): void
    {
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 1));
        $firstHost = new Some((string) Str::ulid());
        $secondHost = new Some((string) Str::ulid());

        $this->workingAgent($firstHost);
        $first = $this->startProcess();
        $waiting = $this->startProcess();
        $this->workingAgent($secondHost);
        $second = $this->startProcess();

        $this->assertSame(ProcessStatus::Running, $this->statusOf($first));
        $this->assertSame(ProcessStatus::Queued, $this->statusOf($waiting));
        $this->assertSame(ProcessStatus::Running, $this->statusOf($second));
        $hosts = [$firstHost->get(), $secondHost->get()];
        $this->assertSame([$firstHost->get() => 1], ProcessQueue::waitingOnExecutionHosts($hosts));

        $alsoWaiting = $this->startProcess();
        $fill = fn () => $this->dispatch(new FillProcessLineCommand());
        $queries = $this->queriesOn('processes', $fill);
        $occupied = array_filter(
            $queries,
            static fn (string $sql): bool => str_contains($sql, '"stop_failed_at" is null'),
        );

        $this->assertCount(1, $occupied, implode("\n", $queries));
        $this->assertSame(ProcessStatus::Queued, $this->statusOf($alsoWaiting));
    }

    public function test_one_fill_reads_the_running_processes_once_for_every_waiting_candidate(): void
    {
        Queue::fake([TryProcessLineAgain::class]);
        $this->workingAgent();
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 4));
        $this->writeMachine(32, 0.1);

        $this->startProcess();
        $waiting = [$this->startProcess(), $this->startProcess(), $this->startProcess()];
        $this->assertSame(ProcessStatus::Queued, $this->statusOf($waiting[0]));

        $this->writeMachine(32, 24.0);
        $fill = fn () => $this->dispatch(new FillProcessLineCommand());
        $queries = $this->queriesOn('processes', $fill);
        $recent = array_filter(
            $queries,
            static fn (string $sql): bool => str_contains($sql, '"stop_failed_at" is null') && ! str_contains($sql, 'count(*)'),
        );
        $estimates = array_filter(
            $queries,
            static fn (string $sql): bool => str_contains($sql, '"repeat_key" in ('),
        );

        $this->assertCount(1, $recent, implode("\n", $queries));
        $this->assertCount(2, $estimates, implode("\n", $queries));
        $this->assertSame(array_fill(0, 3, ProcessStatus::Running), array_map($this->statusOf(...), $waiting));
    }

    public function test_a_measured_command_counts_for_what_it_has_still_to_take_as_long_as_it_runs(): void
    {
        Queue::fake([TryProcessLineAgain::class]);
        [$first] = $this->startTwoMeasured(heldMegabytes: 512);
        $this->writeMachine(32, 5.5);

        $third = $this->start('npm run three', 2048);
        $this->assertSame(ProcessStatus::Queued, $this->statusOf($third));

        $this->travel(10)->minutes();
        $this->dispatch(new FillProcessLineCommand());
        $this->assertSame(ProcessStatus::Queued, $this->statusOf($third));

        $this->recordEnd($first, 0);
        $this->assertSame(ProcessStatus::Running, $this->statusOf($third));
    }

    public function test_a_command_that_holds_most_of_what_it_takes_leaves_room_for_the_next(): void
    {
        Queue::fake([TryProcessLineAgain::class]);
        $this->startTwoMeasured(heldMegabytes: 3072);
        $this->writeMachine(32, 5.5);
        $this->travel(10)->minutes();

        $this->assertSame(ProcessStatus::Running, $this->statusOf($this->start('npm run three', 2048)));
    }

    public function test_a_command_nobody_measured_counts_only_while_it_starts(): void
    {
        Queue::fake([TryProcessLineAgain::class]);
        $this->workingAgent();
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 4));
        $this->writeMachine(32, 30.0);
        $this->recordStarted($this->start('npm run one', 3072));
        $this->writeMachine(32, 5.0);

        $this->assertSame(ProcessStatus::Queued, $this->statusOf($this->start('npm run two', 3072)));

        $this->travel(2)->minutes();
        $this->dispatch(new FillProcessLineCommand());

        $this->assertSame(0, Process::query()->queuedInBackground()->count());
    }

    public function test_a_command_on_a_connected_machine_holds_the_journal_s_memory_only_while_it_starts(): void
    {
        Queue::fake([TryProcessLineAgain::class]);
        $this->startTwoMeasured(heldMegabytes: 512, host: new Some((string) Str::ulid()));
        $this->writeMachine(32, 5.5);
        $this->travel(10)->minutes();
        $this->workingAgent();

        $this->assertSame(ProcessStatus::Running, $this->statusOf($this->start('npm run three', 2048)));
    }

    /**
     * Runs two commands again that took 3 GB before and hold the megabytes now.
     *
     * @param  int  $heldMegabytes
     * @param  Option<string>  $host
     * @return list<ProcessResource>
     */
    private function startTwoMeasured(int $heldMegabytes, Option $host = new None()): array
    {
        $this->workingAgent($host);
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 4));
        $this->writeMachine(32, 30.0);
        $commands = ['npm run one', 'npm run two'];

        foreach ($commands as $command) {
            $this->ran($command, 3072);
        }

        $running = array_map($this->start(...), $commands);

        foreach ($running as $process) {
            $this->reportMemory($process, $heldMegabytes);
            $this->recordStarted($process);
        }

        return $running;
    }

    private function recordStarted(ProcessResource $process): void
    {
        $data = RecordShellSegmentSignalData::new(ShellSegmentSignal::Started, now()->getTimestamp(), 0);

        $this->dispatch(new RecordShellSegmentSignalCommand($process->id, $data));
    }

    private function startShortProcess(): ProcessResource
    {
        $data = CreateBackgroundProcessData::new('one file', 'npm test', ProcessType::Test, isShort: true);

        return $this->dispatch(new CreateBackgroundProcessCommand($data));
    }

    private function statusOf(ProcessResource $process): ProcessStatus
    {
        return Process::query()->findOrFail($process->id)->status;
    }
}
