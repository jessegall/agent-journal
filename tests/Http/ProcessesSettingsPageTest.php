<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Commands\RecordProcessWait\RecordProcessWaitCommand;
use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Data\RecordShellSegmentSignalData;
use App\Engine\Shell\Data\UsedMemoryData;
use App\Engine\Shell\Enums\ProcessLane;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Enums\ProcessType;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Enums\StopReason;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessQueue;
use App\Http\Data\PageActionData;
use App\Http\Data\ProcessListData;
use App\Http\Enums\IconStatus;
use App\Http\Enums\StateTone;
use App\Http\Pages\Settings\ProcessesSettingsPage;
use App\Http\Requests\PanelListRequest;
use App\Http\Support\ProcessListReader;
use Domain\Core\Agents\Jobs\DeliverNotice;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\StartsBackgroundProcesses;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;
use Tests\Support\MovesCommandsToBackground;

#[TestSubject(ProcessesSettingsPage::class)]
final class ProcessesSettingsPageTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use MovesCommandsToBackground;
    use SeedsAccounts;
    use StartsBackgroundProcesses;

    private Actor $agent;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $owner = $this->actingOwner();

        $this->agent = $this->agentActor();

        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 1));
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::SHORT_LIMIT, 1));
    }

    public function test_what_runs_stands_above_the_line_in_its_order_with_the_places_taken(): void
    {
        $running = $this->start('running');
        $next = $this->start('next');
        $last = $this->start('last');

        $stop = PageActionData::ofCommand('', StopProcessCommand::class, $next)->href->get();

        $this->get(route('settings.processes'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('settings/Index')
            ->where('section.key', SettingGroup::Processes->value)
            ->where('processes.items', static fn (Collection $items): bool => $items->pluck('id')->all() === [
                $running,
                $next,
                $last,
            ])
            ->where('processes.slots', $this->slots(used: 1, short: 0))
            ->where('processes.items.1.state.words', __('core.engine.shell.process_observation.queued', [
                'place' => '1st',
            ]))
            ->where('processes.items.2.state.words', __('core.engine.shell.process_observation.queued', [
                'place' => '2nd',
            ]))
            ->where('processes.items.1.stop.href', $stop)
            ->where('processes.items.1.iconStatus', IconStatus::Open->value)
            ->where('processes.openedId', null)
            ->where('processes.hasOlder', false)
            ->etc());
    }

    public function test_one_that_waits_elsewhere_says_waiting_without_a_clock(): void
    {
        $id = $this->startAs(CreateBackgroundProcessData::new('elsewhere', 'make', isExternal: true));
        $data = RecordShellSegmentSignalData::new(ShellSegmentSignal::Started, microtime(true));

        $this->dispatch(new RecordShellSegmentSignalCommand($id, $data));

        $this->dispatch(new RecordProcessWaitCommand($id, true));

        $this->get(route('settings.processes'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('processes.items.0.state.words', __('core.engine.shell.process_observation.waiting'))
            ->where('processes.items.0.state.tone', StateTone::Waiting->value)
            ->where('processes.items.0.state.runningSince', null)
            ->where('processes.items.0.iconStatus', IconStatus::Resting->value)
            ->etc());
    }

    public function test_each_process_that_runs_or_waits_names_its_lane_and_one_that_ended_names_none(): void
    {
        $this->end($this->start('ended'), 0, 1);

        $this->startAs(CreateBackgroundProcessData::new('first short', 'make', isShort: true));
        $this->startAs(CreateBackgroundProcessData::new('second short', 'make', isShort: true));
        $this->startAs(CreateBackgroundProcessData::new('third short', 'make', isShort: true));
        $this->startAs(CreateBackgroundProcessData::new('long', 'make'));
        $this->startAs(CreateBackgroundProcessData::new('server', 'make', ProcessType::Server));
        $this->startAs(CreateBackgroundProcessData::new('elsewhere', 'make', isExternal: true));

        $lanes = [
            'first short' => ProcessLane::Short,
            'second short' => ProcessLane::Long,
            'third short' => ProcessLane::Short,
            'long' => ProcessLane::Long,
            'server' => ProcessLane::Outside,
            'elsewhere' => ProcessLane::Elsewhere,
        ];

        $this->get(route('settings.processes'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('processes.slots', $this->slots(used: 1, short: 1))
            ->where('processes.items', function (Collection $items) use ($lanes): bool {
                $labels = array_map(self::labelOf(...), $lanes);

                return $items->pluck('lane', 'name')->sortKeys()->all()
                    === new Collection([
                        'ended' => null,
                        ...$labels,
                    ])->sortKeys()->all();
            })
            ->etc());
    }

    #[WritesRecords('a process at work, whose program only a machine starts')]
    public function test_a_process_that_prints_how_far_it_is_shows_that_and_another_shows_nothing(): void
    {
        DB::table('processes')->where('id', $this->start('running'))->update(['started_at' => now()]);

        $this->start('next');

        $launcher = $this->mock(ProcessLauncher::class)->shouldIgnoreMissing();

        $launcher->shouldReceive('outputOf')->andReturn(new Some("[ 12%] first\n[ 45%] second\n"));
        $launcher->shouldReceive('usedMemoryOf')->andReturn(new None());

        $this->get(route('settings.processes'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('processes.items.0.state.progress', [
                'percentage' => 45,
                'step' => 1,
            ])
            ->where('processes.items.1.state.progress', null)
            ->etc());
    }

    #[WritesRecords('one process of each type, each started in the background')]
    public function test_each_process_shows_the_icon_of_its_type(): void
    {
        $icons = [];

        foreach (ProcessType::cases() as $type) {
            $name = "icon-{$type->value}";

            $this->startAs(CreateBackgroundProcessData::new($name, 'make', $type));

            $icons[$name] = $type->icon()->value;
        }

        ksort($icons);

        $this->get(route('settings.processes'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('processes.items', static fn (Collection $items): bool => $items
                ->pluck('icon', 'name')
                ->sortKeys()
                ->all() === $icons)
            ->etc());
    }

    public function test_one_that_runs_shows_the_memory_it_held_and_one_that_waits_what_it_needs(): void
    {
        $this->start('running');
        $this->start('next');

        $memory = UsedMemoryData::from([
            'bytes' => 332 * 1024 ** 2,
            'isIncomplete' => true,
        ]);

        $launcher = $this->mock(ProcessLauncher::class)->shouldIgnoreMissing();

        $launcher->shouldReceive('outputOf')->andReturn(new None());
        $launcher->shouldReceive('usedMemoryOf')->andReturn(new Some($memory));

        $this->get(route('settings.processes'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('processes.items.0.memory', [
                'words' => '332 MB+',
                'source' => __('core.process.memory.measured_in_part'),
            ])
            ->where('processes.items.1.memory.source', __('core.process.memory.estimate'))
            ->etc());
    }

    public function test_one_that_ended_keeps_its_memory_and_the_same_command_in_the_line_counts_with_it(): void
    {
        Queue::fake([DeliverNotice::class]);

        $memory = UsedMemoryData::from([
            'bytes' => 200 * 1024 ** 2,
            'isIncomplete' => false,
        ]);

        $data = FinishProcessData::new(exitCode: 0, memory: new Some($memory));
        $launcher = $this->mock(ProcessLauncher::class)->shouldIgnoreMissing();

        $launcher->shouldReceive('outputOf')->andReturn(new None());
        $launcher->shouldReceive('usedMemoryOf')->andReturn(new None());

        $this->dispatch(new FinishProcessCommand($this->start('ended'), $data));

        $this->start('running');
        $this->start('next');

        $this->get(route('settings.processes'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('processes.items.1.memory', [
                'words' => __('core.process.memory.needed', ['size' => '240 MB']),
                'source' => trans_choice('core.process.memory.earlier_runs', 1),
            ])
            ->where('processes.items.2.memory', [
                'words' => '200 MB',
                'source' => __('core.process.memory.measured'),
            ])
            ->etc());
    }

    public function test_what_ended_last_stands_first_below_it_with_its_exit_code_and_no_stop(): void
    {
        $failed = $this->start('failed');

        $this->end($failed, 2, 5);

        $passed = $this->start('passed');

        $this->end($passed, 0, 1);

        $this->get(route('settings.processes'))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('processes.items', 2)
            ->where('processes.items.0.id', $passed)
            ->where('processes.items.0.state.tone', StateTone::Good->value)
            ->where('processes.items.0.stop', null)
            ->where('processes.items.1.id', $failed)
            ->where('processes.items.1.state.words', __('core.process.states.failed', ['code' => 2]))
            ->etc());
    }

    #[WritesRecords('a stopped process, whose program only a machine ends')]
    public function test_a_stopped_process_names_who_stopped_it(): void
    {
        $user = $this->current()->actor();

        DB::table('processes')->where('id', $this->start('stopped'))->update([
            'status' => ProcessStatus::Stopped->value,
            'stop_reason' => StopReason::Requested->value,
            'stopper_actor_id' => $user->actorId(),
        ]);

        $words = __('core.engine.shell.stop_reason.requested', ['name' => $this->current()->actor()->name()]);

        $this->get(route('settings.processes'))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('processes.items', 1)
            ->where('processes.items.0.state.words', $words)
            ->etc());
    }

    public function test_a_shell_command_moved_to_the_background_is_left_out(): void
    {
        $listed = $this->start('listed');

        $this->moveCommandToBackground(DriverRun::query()->sole()->id);

        $this->get(route('settings.processes'))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('processes.items', 1)
            ->where('processes.items.0.id', $listed)
            ->etc());
    }

    public function test_who_does_not_own_the_journal_sees_no_process_of_an_agent(): void
    {
        $this->start('running');

        $this->actor();

        $this->get(route('settings.processes'))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('processes.items', 0)->etc());
    }

    public function test_what_ended_is_shown_a_page_at_a_time(): void
    {
        $this->addCopies($this->startEnded(), 24);

        $this->get(route('settings.processes'))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('processes.items', 20)
            ->where('processes.hasOlder', true)
            ->etc());

        $this->withHeaders([PanelListRequest::PAGE_COUNTS => json_encode([ProcessListData::ENDED => 2])])
            ->get(route('settings.processes'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('processes.items', 25)
                ->where('processes.hasOlder', false)
                ->etc());
    }

    public function test_more_processes_take_no_more_queries(): void
    {
        $processId = $this->startEnded();
        $few = $this->countReads();

        $this->addCopies($processId, 15);

        $this->assertSame($few, $this->countReads());
    }

    public function test_a_queue_position_reads_no_processes_behind_the_one_shown(): void
    {
        $this->start('running');

        $next = $this->start('next');
        $last = $this->start('last');

        $this->addCopies($last, 120);

        $read = function () use ($next): void {
            $this->assertSame([$next => 1], Process::queuePositions([$next]));
        };

        $this->assertLessThan(30, $this->recordsReadFrom('processes', $read));
    }

    /**
     * How many queries on processes, their runs and their agents the list does.
     */
    private function countReads(): int
    {
        $list = $this->app->make(ProcessListReader::class);

        $read = static fn () => $list->listOf(Process::query());
        $tables = ['processes', 'driver_runs', 'users', 'agents'];

        return array_sum(array_map(fn (string $table): int => count($this->queriesOn($table, $read)), $tables));
    }

    /**
     * Starts a process that ended, and gives its id.
     */
    private function startEnded(): string
    {
        $processId = $this->start('ended');

        $this->end($processId, 0, 1);

        return $processId;
    }

    /**
     * Adds this many copies of the process.
     */
    #[WritesRecords('a history of more than a page, which is only read and takes seconds to run process by process')]
    private function addCopies(string $processId, int $count): void
    {
        $record = (array) DB::table('processes')->find($processId);
        $records = [];

        for ($made = 1; $made <= $count; $made++) {
            $records[] = [
                ...$record,
                'id' => (string) Str::ulid(),
                'tool_call_id' => (string) Str::ulid(),
                'number' => $record['number'] + $made,
            ];
        }

        DB::table('processes')->insert($records);
    }

    /**
     * Marks the process as ended with the code, this many minutes ago.
     */
    #[WritesRecords('a process that ended some time ago, whose output Docker would have to give')]
    private function end(string $processId, int $exitCode, int $minutesAgo): void
    {
        DB::table('processes')->where('id', $processId)->update([
            'status' => ProcessStatus::Finished->value,
            'exit_code' => $exitCode,
            'updated_at' => now()->subMinutes($minutesAgo),
        ]);
    }

    /**
     * Starts a process of the agent, and gives its id.
     */
    private function start(string $name): string
    {
        return $this->startAs(CreateBackgroundProcessData::new($name, 'make'));
    }

    /**
     * Starts this process of the agent, and gives its id.
     */
    private function startAs(CreateBackgroundProcessData $data): string
    {
        return $this->startInBackground($this->agent, 'chat', $data);
    }

    /**
     * How the page says how many slots are used, with one in each lane.
     */
    private function slots(int $used, int $short): string
    {
        return __('core.process.slots', [
            'used' => $used,
            'limit' => 1,
            'short' => $short,
            'shortLimit' => 1,
        ]);
    }

    /**
     * The words of the lane.
     */
    private static function labelOf(ProcessLane $lane): string
    {
        return $lane->label();
    }
}
