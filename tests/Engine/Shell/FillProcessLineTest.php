<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Options\Some;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Commands\FillProcessLine\FillProcessLineCommand;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Enums\ProcessType;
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
use Tests\Support\MovesCommandsToBackground;
use Tests\Support\WritesMachineFiles;

#[TestSubject(FillProcessLineCommand::class)]
final class FillProcessLineTest extends AgentContainerTestCase
{
    use CountsDatabaseQueries;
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
        $this->assertSame(1, ProcessQueue::waitingOnExecutionHost($firstHost->get()));
        $this->assertSame(0, ProcessQueue::waitingOnExecutionHost($secondHost->get()));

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

    public function test_one_fill_reads_recent_starts_once_for_every_waiting_candidate(): void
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
            static fn (string $sql): bool => str_contains($sql, '"started_at" is null or "started_at" >'),
        );
        $estimates = array_filter(
            $queries,
            static fn (string $sql): bool => str_contains($sql, '"repeat_key" = ?'),
        );

        $this->assertCount(1, $recent, implode("\n", $queries));
        $this->assertCount(1, $estimates, implode("\n", $queries));
        $this->assertSame(array_fill(0, 3, ProcessStatus::Running), array_map($this->statusOf(...), $waiting));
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
