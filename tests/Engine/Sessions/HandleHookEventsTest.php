<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Drivers\Claude\PrintDriver;
use App\Drivers\Codex\ExecDriver;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\ToolUseReader;
use App\Engine\Files\Contracts\JournalFilesystem;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\HandleHookEvents\HandleHookEventsCommand;
use App\Engine\Sessions\Commands\ReceiveHookCall\ReceiveHookCallCommand;
use App\Engine\Sessions\Dto\HookEvent;
use App\Engine\Sessions\HookEventLog;
use App\Engine\Sessions\HookEventWorker;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Contracts\ShellLineReader;
use App\Engine\Shell\Events\LineSegmentsStopped;
use App\Engine\Shell\Lines\Data\WrappedSegmentData;
use App\Engine\Shell\Segments\ShellSegmentCache;
use App\Engine\States\Enums\HookType;
use App\Engine\States\Models\ActorFrame;
use App\Engine\States\Models\ToolCard;
use Carbon\CarbonImmutable;
use Domain\Chat\Models\ChatMark;
use Illuminate\Contracts\Encryption\StringEncrypter;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Hooks\AgentCrowd;
use Tests\Hooks\Counting\CountedFiles;
use Tests\Hooks\Counting\FileCounter;
use Tests\Hooks\Counting\WorkCounts;
use Tests\Hooks\PlayedAgent;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;
use Tests\Support\StrictDisplayDelivery;

#[TestSubject(HandleHookEventsCommand::class)]
final class HandleHookEventsTest extends EngineTestCase
{
    use CountsDatabaseQueries;

    /**
     * The name the state of the lines for finished tools is stored under.
     */
    private const string TOOL_LINES = 'engine.tool_lines';

    /**
     * The queries one hook costs at most, with the shell commands it records and all it shows. It only goes down.
     */
    private const int MOST_QUERIES = 36;

    /**
     * The most records one hook of an agent at work writes. It only goes down.
     */
    private const int MOST_WRITTEN = 2;

    /**
     * The most objects the container makes for a hook a worker handles by itself: one of each root state and listener
     * of a hook, and of what gives a turn's start, its holds, the agent's goals and what a process counts for besides.
     */
    private const int MOST_OBJECTS_ALONE = 400;

    /**
     * The most objects the container makes for each hook of those a worker handles in one go.
     */
    private const int MOST_OBJECTS_OF_BATCH = 62;

    /**
     * The queries of the dearest hook of each kind a driver sends. They only go down. A SubagentStart takes one more
     * than it did: the parent notes that it started an agent, so no later stop of it looks for one. A PreCompact
     * marks the run and its chat shows that the agent compacts, and a PostCompact shows that it is done. A PreToolUse reads
     * what the turn counts for besides its chat from a table of its own, which no other hook waits for.
     */
    private const array MOST_QUERIES_OF = [
        'SessionStart' => 60,
        'UserPromptSubmit' => 34,
        'PreToolUse' => 37,
        'PostToolUse' => 46,
        'Stop' => 38,
        'SubagentStart' => 78,
        'SubagentStop' => 57,
        'SessionEnd' => 35,
        'PreCompact' => 29,
        'PostCompact' => 29,
    ];

    /**
     * How many hooks of work a run gets: enough for a shell command, a tool of the journal and a file read.
     */
    private const int WORK_HOOKS = 11;

    /**
     * The ids of the journal, of a session and of a tool call.
     */
    private const string IDS = '/\b01[a-hjkmnp-tv-z0-9]{24}\b|\b[0-9a-f]{8}-[0-9a-f-]{27}\b|toolu_\w+/i';

    public function test_hooks_handled_in_one_go_leave_what_they_leave_one_by_one(): void
    {
        [$alone, $together] = $this->openRuns();
        $lines = [];

        foreach (self::hooksOf($alone) as $payload) {
            $response = $this->receive($alone, $payload);

            if ($payload['hook_event_name'] === HookType::ToolFinished->value) {
                array_push($lines, ...$response->context);
            }
        }

        foreach (self::hooksOf($together) as $payload) {
            $this->add($together, $payload, HookResponse::neutral());
        }

        $handled = $this->dispatch(new HandleHookEventsCommand($together->actor_id));

        $this->assertSame(count(self::hooksOf($together)), $handled);
        $this->assertDatabaseEmpty('hook_events');
        $this->assertSame($this->framesOf($alone), $this->framesOf($together));
        $this->assertSame($lines, $this->toolLinesOf($together));
        $this->assertSame($this->callsOf($alone), $this->callsOf($together));
        $this->assertNotEmpty($this->processesOf($alone));
        $this->assertSame($this->processesOf($alone), $this->processesOf($together));
        $this->assertNotEmpty($this->marksOf($alone));
        $this->assertSame($this->marksOf($alone), $this->marksOf($together));
    }

    public function test_a_refused_tool_is_recorded_with_its_refusal_and_starts_no_process(): void
    {
        [$run] = $this->openRuns();
        $refusal = new HookResponse(HookDecision::Deny, new Some('Start it as a process.'));

        $this->add($run, self::hooksOf($run)[0], $refusal);

        $this->dispatch(new HandleHookEventsCommand($run->actor_id));

        $this->assertDatabaseHas('driver_run_hook_calls', [
            'driver_run_id' => $run->id,
            'decision' => HookDecision::Deny->value,
        ]);

        $this->assertDatabaseMissing('processes', ['actor_id' => $run->actor_id]);
    }

    public function test_a_hook_that_was_set_aside_is_recorded_ten_minutes_later_after_its_run_ended(): void
    {
        [$run] = $this->openRuns();
        $log = $this->app->make(HookEventLog::class);

        $this->add($run, self::hooksOf($run)[0], HookResponse::neutral());

        foreach (range(1, 3) as $ignored) {
            $log->countFailure($run->actor_id);
        }

        $this->assertSame(0, $this->dispatch(new HandleHookEventsCommand($run->actor_id)));

        $this->dispatch(new EndDriverRunCommand($run->id));
        $this->travel(10)->minutes();

        $log->reopenDue();

        $this->assertSame(1, $this->dispatch(new HandleHookEventsCommand($run->actor_id)));
        $this->assertDatabaseEmpty('hook_events');
        $this->assertDatabaseHas('driver_run_hook_calls', ['driver_run_id' => $run->id]);
    }

    public function test_a_shell_line_that_came_with_its_hook_is_not_read_again(): void
    {
        [$run] = $this->openRuns();

        $this->receive($run, new PlayedAgent($run->id, 7)->opening()[0]);

        $payload = array_find(self::hooksOf($run), static fn (array $payload): bool => $payload['tool_name'] === 'Bash');
        $line = $this->app->make(ShellLineReader::class)->read($payload['tool_input']['command']);
        $event = new HookEvent((string) Str::ulid(), $run->id, $payload, HookResponse::neutral(), line: new Some($line));

        $this->seedHookEvent($run->actor_id, $event);

        config(['journal.hooks.address' => 'http://127.0.0.1:1']);

        $this->assertSame(1, $this->dispatch(new HandleHookEventsCommand($run->actor_id)));
        $this->assertDatabaseEmpty('hook_events');
    }

    public function test_the_tools_of_an_agent_at_work_are_counted_and_cost_few_queries(): void
    {
        $counts = new WorkCounts();
        $files = new CountedFiles(new FileCounter($counts, base_path()));

        $this->app->instance(JournalFilesystem::class, $files);
        $this->app->instance('files', $files);

        [$run] = $this->openRuns();
        $agent = new PlayedAgent($run->id, 7);

        foreach ($agent->opening() as $payload) {
            $this->receive($run, $payload);
        }

        $this->endOpening($run);

        $this->receive($run, $agent->nextHook());

        $finished = 0;
        $before = $this->toolUsesOf($run);
        $tables = [];

        self::listenToQuestions(static function (string $sql) use (&$tables): void {
            preg_match('/(?:from|into|update) "(\w+)"/', $sql, $table);

            $tables[] = $table[1] ?? $sql;
        });

        $hooks = array_map(static fn (): array => $agent->nextHook(), range(1, self::WORK_HOOKS));

        $written = 0;

        // A save without a change sends nothing to the database.
        $this->app->make(Dispatcher::class)->listen('eloquent.saved: *', static function (string $event, array $models) use (&$written): void {
            $written += (int) $models[0]->isDirty();
        });

        $counts->take();

        // The first use of a tool of the journal is noted, which is a change.
        $ofOwnTools = array_filter($hooks, static fn (array $hook): bool => ! str_starts_with($hook['tool_name'], 'mcp__'));

        foreach ($ofOwnTools as $payload) {
            $finished += (int) ($payload['hook_event_name'] === HookType::ToolFinished->value);

            $this->add($run, $payload, HookResponse::neutral());

            $this->dispatch(new HandleHookEventsCommand($run->actor_id));
        }

        $asked = array_count_values($tables);
        $perHook = intdiv(count($tables), count($ofOwnTools));

        arsort($asked);

        $this->assertLessThanOrEqual(self::MOST_QUERIES, $perHook, json_encode($asked, JSON_PRETTY_PRINT));
        $this->assertArrayNotHasKey('profiles', $asked);
        $this->assertSame($before + $finished, $this->toolUsesOf($run));
        $this->assertSame([], preg_grep('/^bytes of files read\t/', array_keys($counts->take())));
        $this->assertLessThanOrEqual(self::MOST_WRITTEN, intdiv($written, count($ofOwnTools)));
    }

    public function test_a_worker_makes_few_objects_for_a_hook_alone_and_fewer_for_one_of_a_batch(): void
    {
        [$run] = $this->openRuns();
        $agent = new PlayedAgent($run->id, 7);

        foreach ($agent->opening() as $payload) {
            $this->receive($run, $payload);
        }

        $this->endOpening($run);

        $worker = $this->app->make(HookEventWorker::class);

        // What a program makes once, for the first hook of each kind, is made before the count.
        foreach (range(1, self::WORK_HOOKS) as $hook) {
            $this->add($run, $agent->nextHook(), HookResponse::neutral());

            $worker->handleNext();
        }

        $objects = [];
        $isCounting = false;

        // The objects are held, so no later one gets the number of one that is gone. The test's own delivery is not counted.
        $this->app->resolving(static function (mixed $object) use (&$objects, &$isCounting): void {
            if ($isCounting && is_object($object) && ! $object instanceof StrictDisplayDelivery) {
                $objects[spl_object_id($object)] = $object;
            }
        });

        foreach (range(1, self::WORK_HOOKS) as $hook) {
            $this->add($run, $agent->nextHook(), HookResponse::neutral());

            $isCounting = true;

            $worker->handleNext();

            $isCounting = false;
        }

        $alone = intdiv(count($objects), self::WORK_HOOKS);
        $objects = [];

        foreach (range(1, self::WORK_HOOKS) as $hook) {
            $this->add($run, $agent->nextHook(), HookResponse::neutral());
        }

        $isCounting = true;

        $worker->handleNext();

        $ofBatch = intdiv(count($objects), self::WORK_HOOKS);

        $this->assertLessThanOrEqual(self::MOST_OBJECTS_ALONE, $alone);
        $this->assertLessThanOrEqual(self::MOST_OBJECTS_OF_BATCH, $ofBatch);
    }

    #[DataProvider('recordedDrivers')]
    public function test_each_kind_of_hook_of_a_driver_is_handled_with_few_queries(string $driver, string $recording): void
    {
        [$other] = $this->openRuns();

        $command = new CreateDriverRunCommand(
            $other->actor_id,
            Str::afterLast($other->subject, ':'),
            DriverRun::hashOf(Str::random(40)),
            $driver,
            workingFolder: new Some('/projects/current'),
        );

        $run = DriverRun::query()->findOrFail($this->dispatch($command)->id);
        $payloads = File::json(base_path("tests/Recordings/Hooks/{$recording}.json"))['payloads'];
        $sent = [];
        $queries = 0;

        self::listenToQuestions(static function () use (&$queries): void {
            $queries++;
        });

        foreach (self::inOrder($payloads) as $payload) {
            $before = $queries;

            $this->handle($run, $payload);

            $event = $payload['hook_event_name'];

            $sent[$event] = max($sent[$event] ?? 0, $queries - $before);

            // An agent reads its overview before it uses a tool that changes something, so the state for that is over.
            if ($event === HookType::SessionStarted->value) {
                $this->handle($run, [
                    'hook_event_name' => HookType::ToolFinished->value,
                    'session_id' => $payload['session_id'],
                    'tool_name' => 'mcp__journal__overview_read',
                    'tool_use_id' => 'call-overview',
                    'tool_input' => [],
                    'tool_response' => [],
                ]);
            }
        }

        $this->assertEqualsCanonicalizing(array_keys(self::MOST_QUERIES_OF), array_keys($sent));

        foreach (self::MOST_QUERIES_OF as $event => $most) {
            $this->assertLessThanOrEqual($most, $sent[$event], $event);
        }
    }

    /**
     * @return array<string, array{class-string<Driver>, string}>
     */
    public static function recordedDrivers(): array
    {
        return [
            'Claude' => [PrintDriver::class, 'claude-hooks'],
            'Codex' => [ExecDriver::class, 'codex-hooks'],
        ];
    }

    public function test_the_report_of_a_line_that_came_right_behind_its_hook_is_recorded_once(): void
    {
        [$run, $other] = $this->openRuns();

        $payload = array_find(self::hooksOf($run), static fn (array $payload): bool => $payload['tool_name'] === 'Bash');
        $part = (string) Str::ulid();

        $segments = [WrappedSegmentData::from([
            'id' => $part,
            'text' => $payload['tool_input']['command'],
        ])];

        $event = new HookEvent((string) Str::ulid(), $run->id, $payload, HookResponse::neutral(), segments: $segments);

        $this->seedHookEvent($run->actor_id, $event);

        $this->addReport($run, $part);

        // One about a line of another agent says nothing.
        $this->addReport($other, $part);

        $this->recordEvents();

        $this->assertSame(1, $this->dispatch(new HandleHookEventsCommand($other->actor_id)));
        $this->assertNotRaised(LineSegmentsStopped::class);

        $this->assertSame(2, $this->dispatch(new HandleHookEventsCommand($run->actor_id)));
        $this->assertRaisedTimes(LineSegmentsStopped::class, 1);
        $this->assertDatabaseEmpty('hook_events');
        $this->assertFalse($this->app->make(ShellSegmentCache::class)->segment($part)->get()->isRunning());
    }

    public function test_a_hook_of_a_run_that_is_gone_is_let_go_of(): void
    {
        [$run] = $this->openRuns();
        $event = new HookEvent((string) Str::ulid(), (string) Str::ulid(), self::hooksOf($run)[0], HookResponse::neutral());

        $this->seedHookEvent($run->actor_id, $event);

        $this->assertSame(1, $this->dispatch(new HandleHookEventsCommand($run->actor_id)));
        $this->assertDatabaseEmpty('hook_events');
        $this->assertSame([], $this->callsOf($run));
    }

    /**
     * Adds the report that a part of a shell line ran and ended well, behind the hooks of the run's agent.
     */
    #[WritesRecords('A report as the program in Rust keeps it (rust/hooks/src/line_report.rs).')]
    private function addReport(DriverRun $run, string $segmentId): void
    {
        $now = CarbonImmutable::now();

        $report = ['runs' => [[
            'segment' => $segmentId,
            'startedAt' => $now->getPreciseTimestamp() / 1_000_000 - 1,
            'stoppedAt' => $now->getPreciseTimestamp() / 1_000_000,
            'exitCode' => 0,
        ]]];

        DB::table('hook_events')->insert([
            'hook_id' => (string) Str::ulid(),
            'run_id' => $run->id,
            'actor_id' => $run->actor_id,
            'payload' => $this->app->make(StringEncrypter::class)->encryptString(json_encode(['report' => $report])),
            'created_at' => $now,
        ]);
    }

    /**
     * Takes what an agent has to do first off its stack, as it did all of that.
     */
    #[WritesRecords('A stack of an agent that read all it has to, without the tools that do so.')]
    private function endOpening(DriverRun $run): void
    {
        ActorFrame::query()->forActor($run->actor_id)->forTypes(['agents.read_overview', 'skills.read'])->delete();

        ToolCard::markStale(new Some($run->actor_id));
    }

    /**
     * How many tools the agent used by the count of its memory.
     */
    private function toolUsesOf(DriverRun $run): int
    {
        return ActorFrame::query()->forActor($run->actor_id)->forTypes(['memory.work'])->firstOrFail()->data['toolUses'];
    }

    /**
     * The runs of two agents of one user.
     *
     * @return list<DriverRun>
     */
    private function openRuns(): array
    {
        $this->app->make(AgentCrowd::class)->gather(2, seed: 1);

        return DriverRun::query()->orderBy('id')->get()->all();
    }

    /**
     * What an agent sends: its overview, then shell commands, files it reads and tools of the journal.
     *
     * @param  DriverRun  $run
     * @return list<array<string, mixed>>
     */
    private static function hooksOf(DriverRun $run): array
    {
        $agent = new PlayedAgent($run->id, 7);
        $opening = array_slice($agent->opening(), 2);
        $work = array_map(static fn (): array => $agent->nextHook(), range(1, self::WORK_HOOKS));

        return [...$opening, ...$work];
    }

    /**
     * The recorded hooks the journal does something with, the end of the session last.
     *
     * @param  array<string, array<string, mixed>>  $payloads
     * @return array<string, array<string, mixed>>
     */
    private static function inOrder(array $payloads): array
    {
        return new Collection($payloads)
            ->filter(static fn (array $payload): bool => HookType::tryFrom($payload['hook_event_name']) !== null)
            ->sortBy(static fn (array $payload): bool => $payload['hook_event_name'] === HookType::SessionEnded->value)
            ->flatMap(self::withEndOfCompaction(...))
            ->all();
    }

    /**
     * The payload, and after the start of a compaction the hook a driver sends once it is done.
     *
     * @param  array<string, mixed>  $payload
     * @return list<array<string, mixed>>
     */
    private static function withEndOfCompaction(array $payload): array
    {
        if ($payload['hook_event_name'] !== HookType::CompactionStarted->value) {
            return [$payload];
        }

        return [$payload, [...$payload, 'hook_event_name' => HookType::CompactionFinished->value]];
    }

    /**
     * Handles the hook as the journal does: that of a tool after its answer, every other one for its answer.
     *
     * @param  DriverRun  $run
     * @param  array<string, mixed>  $payload
     */
    private function handle(DriverRun $run, array $payload): void
    {
        if (! isset($payload['tool_name'])) {
            $this->receive($run, $payload);

            return;
        }

        $this->add($run, $payload, HookResponse::neutral());

        $this->dispatch(new HandleHookEventsCommand($run->actor_id));
    }

    /**
     * Sends the hook as the driver does, and gives back the response.
     *
     * @param  DriverRun  $run
     * @param  array<string, mixed>  $payload
     * @return HookResponse
     */
    private function receive(DriverRun $run, array $payload): HookResponse
    {
        return $this->dispatch(new ReceiveHookCallCommand($run->id, $this->callOf($run, $payload)));
    }

    /**
     * Adds the hook with the response it got to those that wait.
     *
     * @param  DriverRun  $run
     * @param  array<string, mixed>  $payload
     * @param  HookResponse  $response
     */
    private function add(DriverRun $run, array $payload, HookResponse $response): void
    {
        $event = new HookEvent((string) Str::ulid(), $run->id, $payload, $response);

        $this->seedHookEvent($run->actor_id, $event);
    }

    /**
     * @param  DriverRun  $run
     * @param  array<string, mixed>  $payload
     * @return HookCall
     */
    private function callOf(DriverRun $run, array $payload): HookCall
    {
        $reported = $run->hooks()->callOf($payload, $run->working_folder);

        return $this->app->make(ToolUseReader::class)->withToolUse($reported);
    }

    /**
     * The states of the agent with their values, without those of the lines for finished tools.
     *
     * @param  DriverRun  $run
     * @return list<string>
     */
    private function framesOf(DriverRun $run): array
    {
        return ActorFrame::query()->forActor($run->actor_id)->where('type', '!=', self::TOOL_LINES)->orderBy('depth')
            ->get()
            ->map(static fn (ActorFrame $frame): string => self::withoutIds([$frame->type, $frame->data]))
            ->all();
    }

    /**
     * @param  DriverRun  $run
     * @return list<string>
     */
    private function toolLinesOf(DriverRun $run): array
    {
        return ActorFrame::query()->forActor($run->actor_id)->where('type', self::TOOL_LINES)->get()
            ->flatMap(static fn (ActorFrame $frame): array => array_values($frame->data['lines']))
            ->all();
    }

    /**
     * @param  DriverRun  $run
     * @return list<string>
     */
    private function callsOf(DriverRun $run): array
    {
        return DB::table('driver_run_hook_calls')->where('driver_run_id', $run->id)->orderBy('id')
            ->get(['number', 'event', 'tool_name', 'tool_type', 'detail', 'decision', 'refusal', 'payload'])
            ->map(static fn (object $call): string => self::withoutIds((array) $call))
            ->all();
    }

    /**
     * @param  DriverRun  $run
     * @return list<string>
     */
    private function processesOf(DriverRun $run): array
    {
        return DB::table('processes')->where('actor_id', $run->actor_id)->orderBy('id')
            ->get(['command', 'status', 'exit_code', 'working_folder', 'is_short'])
            ->map(static fn (object $process): string => self::withoutIds((array) $process))
            ->all();
    }

    /**
     * @param  DriverRun  $run
     * @return list<string>
     */
    private function marksOf(DriverRun $run): array
    {
        return ChatMark::query()->where('actor_id', $run->actor_id)->orderBy('id')->get()
            ->map(static fn (ChatMark $mark): string => self::withoutIds($mark->only([
                'type',
                'icon',
                'details',
                'occurrence',
                'preview',
                'is_inline',
                'search',
            ])))
            ->all();
    }

    /**
     * The values as text, with each id of the two agents written the same.
     *
     * @param  array<array-key, mixed>  $values
     * @return string
     */
    private static function withoutIds(array $values): string
    {
        $text = json_encode($values, JSON_THROW_ON_ERROR);

        return (string) preg_replace(self::IDS, '#', $text);
    }
}
