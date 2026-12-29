<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Domains\Exceptions\RelationNotSelected;
use App\Engine\Drivers\Contracts\HookLog;
use App\Engine\Drivers\Data\FileChangeData;
use App\Engine\Drivers\Enums\FileChangeType;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Presence\Jobs\SetStaleActorsOffline;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\OpenObservedRun\OpenObservedRunCommand;
use App\Engine\Sessions\Commands\RecordFileChanges\RecordFileChangesCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Data\RecordFileChangesData;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\DriverRunStore;
use App\Engine\Sessions\Dto\DriverRunToolCall;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Events\DriverRunStarted;
use App\Engine\Sessions\Models\DriverRun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(DriverRunStore::class)]
final class DriverRunStoreTest extends EngineTestCase
{
    use CountsDatabaseQueries;

    public function test_a_turn_works_for_its_subject_from_its_start_to_its_end(): void
    {
        $runId = $this->startRun('chat', 'token');

        $working = $this->runs()->findFirst(DriverRunFilters::bySubjects('inbox:chat')->working());

        $subjects = $this->runs()
            ->findMany(DriverRunFilters::bySubjects('inbox:chat', 'inbox:other')->working())
            ->pluck('subject')
            ->all();

        $this->dispatch(new EndDriverRunCommand($runId));

        $this->assertSame($runId, $working->get()->id);
        $this->assertSame(['inbox:chat'], $subjects);
        $this->assertTrue($this->runs()->findFirst(DriverRunFilters::bySubjects('inbox:chat')->working())->isEmpty());
    }

    #[WritesRecords('a thousand runs, without which Postgres reads the whole table whatever the index')]
    public function test_the_runs_of_a_subject_are_found_without_reading_the_whole_table(): void
    {
        $runs = array_map(static fn (int $number): array => [
            'id' => (string) Str::ulid(),
            'actor_id' => 'actor',
            'subject' => "inbox:{$number}",
            'token_hash' => DriverRun::hashOf("token {$number}"),
            'driver' => StreamJsonDriver::class,
            'created_at' => now(),
        ], range(1, 1000));

        DB::table('driver_runs')->insert($runs);

        DB::statement('analyze driver_runs');

        $ofSubject = DriverRun::query()->withSubject('inbox:500');
        $newest = $ofSubject->clone()->newestFirst()->limit(50)->explain()->toJson();
        $working = $ofSubject->clone()->notEnded()->explain()->toJson();

        $this->assertStringContainsString('driver_runs_subject_created_at_id_index', $working);
        $this->assertStringContainsString('driver_runs_subject_created_at_id_index', $newest);
    }

    public function test_a_run_left_open_works_no_longer_once_a_newer_run_ended(): void
    {
        $this->startRun('chat', 'lost');

        $runId = $this->startRun('chat', 'token');

        $this->dispatch(new EndDriverRunCommand($runId));

        $this->assertTrue($this->runs()->findFirst(DriverRunFilters::bySubjects('inbox:chat')->working())->isEmpty());
    }

    public function test_a_headless_turn_that_is_silent_for_long_still_runs_until_its_end(): void
    {
        $this->app->instance(DockerService::class, new SeenDocker());

        $this->startRun('chat', 'lost');

        $this->travel(16)->minutes();

        $this->app->make(SetStaleActorsOffline::class)();

        $this->assertTrue($this->runs()->findFirst(DriverRunFilters::bySubjects('inbox:chat')->working())->isDefined());
    }

    public function test_a_started_run_raises_its_start(): void
    {
        $this->recordEvents();

        $this->startRun('chat', 'token');

        $this->assertRaised(DriverRunStarted::class);
    }

    public function test_the_activity_of_a_run_and_the_run_it_works_in_come_only_when_the_filters_ask_for_them(): void
    {
        $hostId = $this->startRun('chat', 'token');
        $command = new OpenObservedRunCommand($this->newActor()->actorId(), $hostId, 'native-chat', 'key');
        $observedId = $this->dispatch($command)->id;
        $filters = DriverRunFilters::all()->only($observedId);

        $bare = $this->runs()->findById($observedId)->get();
        $whole = $this->runs()->findFirst($filters->withMachineRun()->withActivity())->get();

        $this->assertThrows($bare->machineRun(...), RelationNotSelected::class);
        $this->assertThrows($bare->hasCalled(...), RelationNotSelected::class);
        $this->assertSame($hostId, $whole->machineRun()->id);
        $this->assertFalse($whole->hasCalled());
        $this->assertTrue($whole->lastActiveAt()->equalTo($whole->updatedAt));

        $this->travel(5)->minutes();
        $this->recordUnknown($observedId, 'PostToolUse', []);

        $called = $this->runs()->findFirst($filters->withActivity())->get();

        $this->assertTrue($called->hasCalled());
        $this->assertTrue($called->lastActiveAt()->equalTo(now()->startOfSecond()));
    }

    public function test_the_newest_run_of_each_actor_about_each_subject_is_read_at_once(): void
    {
        [$first, $second] = [$this->newActor()->actorId(), $this->newActor()->actorId()];

        $this->startRunOf($first, 'chat', 'first');

        $newestIds = [
            $this->startRunOf($first, 'chat', 'second'),
            $this->startRunOf($second, 'chat', 'third'),
            $this->startRunOf($second, 'other', 'fourth'),
        ];

        $filters = DriverRunFilters::newestOfEach([$first, $second], ['inbox:chat', 'inbox:other']);

        $this->assertEqualsCanonicalizing($newestIds, $this->runs()->findMany($filters)->keys()->all());
    }

    public function test_a_tool_call_shows_its_result_only_when_its_id_names_one_request_and_one_finish(): void
    {
        $runId = $this->startRun('chat', 'token');

        $this->recordRead($runId, 'PreToolUse', ['tool_use_id' => 'toolu_1']);

        $this->recordRead($runId, 'PostToolUse', [
            'tool_use_id' => 'toolu_1',
            'tool_response' => 'one',
        ]);

        $this->recordRead($runId, 'PreToolUse', ['tool_use_id' => 'toolu_2']);
        $this->recordRead($runId, 'PreToolUse', ['tool_use_id' => 'toolu_2']);

        $this->recordRead($runId, 'PostToolUse', [
            'tool_use_id' => 'toolu_2',
            'tool_response' => 'two',
        ]);

        $calls = $this->runs()->toolCallsOf(DriverRunFilters::bySubjects('inbox:chat'), [ToolType::Read]);
        $actual = array_map(static fn (DriverRunToolCall $call): bool => $call->output->isDefined(), $calls);

        $this->assertSame([false, false, true], $actual);
    }

    public function test_the_tools_of_many_runs_are_read_at_once_the_newest_run_first(): void
    {
        foreach (range(1, 6) as $number) {
            $runId = $this->startRun('chat', "token-{$number}");

            foreach (['a', 'b'] as $place) {
                $callId = "toolu_{$number}{$place}";

                $this->recordRead($runId, 'PreToolUse', ['tool_use_id' => $callId]);
                $this->recordRead($runId, 'PostToolUse', ['tool_use_id' => $callId, 'tool_response' => $callId]);
            }
        }

        $calls = [];

        $queries = $this->queriesOn('driver_run_hook_calls', function () use (&$calls): void {
            $calls = $this->runs()->toolCallsOf(DriverRunFilters::bySubjects('inbox:chat'), [ToolType::Read], 7);
        });

        $names = array_map(static fn (DriverRunToolCall $call): string => trim($call->output->get(), '"'), $calls);

        $this->assertSame(
            ['toolu_6b', 'toolu_6a', 'toolu_5b', 'toolu_5a', 'toolu_4b', 'toolu_4a', 'toolu_3b'],
            $names,
        );

        $this->assertCount(4, $queries);
    }

    public function test_a_run_uses_a_tool_while_one_of_its_own_agent_runs_in_this_turn(): void
    {
        $runId = $this->startRun('chat', 'token');
        $usingTool = DriverRunFilters::all()->only($runId)->usingTool();

        $this->recordRead($runId, 'PreToolUse', [
            'session_id' => 'session',
            'agent_id' => 'child',
            'tool_use_id' => 'of_child',
        ]);

        $this->assertTrue($this->runs()->findFirst($usingTool)->isEmpty());

        $this->recordRead($runId, 'PreToolUse', ['tool_use_id' => 'long']);
        $this->recordRead($runId, 'PreToolUse', ['tool_use_id' => 'short']);
        $this->recordRead($runId, 'PostToolUse', ['tool_use_id' => 'short']);

        $this->assertTrue($this->runs()->findFirst($usingTool)->isDefined());

        $this->recordRead($runId, 'PostToolUse', ['tool_use_id' => 'long']);
        $this->assertTrue($this->runs()->findFirst($usingTool)->isEmpty());
    }

    public function test_the_paths_an_actor_changed_are_found_over_all_its_runs_and_since_a_time(): void
    {
        $actorId = $this->actor()->actorId();

        $this->changeIn($this->startRunOf($actorId, 'chat', 'first'), 'notes.md');

        $this->travel(1)->hours();

        $since = now();

        $this->changeIn($this->startRunOf($actorId, 'chat', 'second'), 'notes.md', 'docs/new.md');

        $ofActor = $this->runs()->changedPathsOf(DriverRunFilters::byActors($actorId));

        $this->assertEqualsCanonicalizing(['notes.md', 'docs/new.md'], $ofActor);
        $this->assertSame([], $this->runs()->changedPathsOf(DriverRunFilters::byActors('another')));
        $this->assertTrue($this->runs()->fileChangeExists(DriverRunFilters::byActors($actorId)));
        $this->assertFalse($this->runs()->fileChangeExists(DriverRunFilters::byActors('another')));
        $this->assertSame([], $this->runs()->changedPathsSince($since->copy()->addMinute()));

        $changed = $this->runs()->changedPathsSince($since);

        $this->assertSame([$actorId], array_keys($changed));
        $this->assertEqualsCanonicalizing(['notes.md', 'docs/new.md'], $changed[$actorId]);
    }

    public function test_a_stopping_run_is_no_longer_active(): void
    {
        $this->app->instance(DockerService::class, new SeenDocker());

        $runId = $this->startRun('chat', 'token');
        $actorId = DriverRun::query()->findOrFail($runId)->actor_id;
        $origin = new RunOrigin($runId, $actorId, 'inbox:chat');

        $active = DriverRunFilters::ofOrigin($origin)->open()->unstopped();
        $elsewhere = DriverRunFilters::ofOrigin(new RunOrigin($runId, $actorId, 'inbox:other'));

        $this->assertTrue($this->runs()->findFirst($active)->isDefined());

        $this->dispatch(new StopDriverRunCommand($runId));

        $this->assertTrue($this->runs()->findFirst($active)->isEmpty());
        $this->assertTrue($this->runs()->findFirst($elsewhere)->isEmpty());
    }

    public function test_a_turn_begins_with_its_run_and_the_next_one_with_the_session_that_resumed(): void
    {
        $this->freezeSecond();

        $runId = $this->startRun('chat', 'token');
        $begun = now();

        $this->travel(5)->minutes();

        $this->assertTrue($this->runs()->startOfTurn($runId)->equalTo($begun));

        $resumed = now();

        $this->recordUnknown($runId, 'UserPromptSubmit', ['prompt' => 'apple']);
        $this->travel(5)->minutes();

        $this->assertTrue($this->runs()->startOfTurn($runId)->equalTo($resumed));
    }

    public function test_a_run_reads_its_hook_calls_after_a_number_in_their_order(): void
    {
        $runId = $this->startRun('chat', 'token');

        $this->recordUnknown($runId, 'SessionStart', ['session_id' => 'fake-session']);
        $this->recordUnknown($runId, 'UserPromptSubmit', ['prompt' => 'apple']);
        $this->recordUnknown($runId, 'Stop', ['last_assistant_message' => 'apple']);

        $log = $this->app->make(HookLog::class);
        $all = $log->callsAfter('token', 0);
        $afterFirst = $log->callsAfter('token', 1);

        $this->assertSame([1, 2, 3], array_map(static fn ($call): int => $call->number, $all));

        $actual = array_map(static fn ($call): string => $call->event, $afterFirst);

        $this->assertSame(['UserPromptSubmit', 'Stop'], $actual);

        $this->assertSame([], $log->callsAfter('token', 3));
    }

    public function test_a_call_gives_its_closing_words_and_its_provider_session(): void
    {
        $runId = $this->startRun('chat', 'token');

        $this->recordUnknown($runId, 'Stop', [
            'session_id' => 'fake-session',
            'last_assistant_message' => 'apple',
        ]);

        $this->recordUnknown($runId, 'SessionEnd', []);

        [$stop, $end] = $this->app->make(HookLog::class)->callsAfter('token', 0);

        $this->assertSame('apple', $stop->closingWords()->get());
        $this->assertSame('fake-session', $stop->providerSessionId()->get());
        $this->assertEquals(None::create(), $end->closingWords());
        $this->assertEquals(None::create(), $end->providerSessionId());
    }

    public function test_a_run_sees_only_its_calls_and_an_unknown_token_none(): void
    {
        $this->recordUnknown($this->startRun('chat', 'token'), 'Stop', []);
        $this->recordUnknown($this->startRun('other', 'other-token'), 'SessionStart', []);

        $log = $this->app->make(HookLog::class);

        $this->assertSame(['Stop'], array_map(static fn ($call): string => $call->event, $log->callsAfter('token', 0)));
        $this->assertSame([], $log->callsAfter('no-such-run', 0));
    }

    /**
     * Records a hook call of the run for no tool it knows.
     *
     * @param  string  $runId
     * @param  string  $event
     * @param  array<string, mixed>  $payload
     */
    private function recordUnknown(string $runId, string $event, array $payload): void
    {
        $call = new HookCall($event, $payload, ToolType::Other, shellCall: None::create(), toolSummary: None::create());

        $this->dispatch(new RecordHookCallCommand($runId, $call, HookResponse::neutral()));
    }

    /**
     * Records a call of the run's file reading tool with the payload.
     *
     * @param  string  $runId
     * @param  string  $event
     * @param  array<string, mixed>  $payload
     * @return void
     */
    private function recordRead(string $runId, string $event, array $payload): void
    {
        $call = new HookCall($event, $payload, ToolType::Read, toolName: new Some('Read'), shellCall: None::create(), toolSummary: None::create());

        $this->dispatch(new RecordHookCallCommand($runId, $call, HookResponse::neutral()));
    }

    public function test_the_changes_of_one_run_are_read_without_those_of_the_runs_before_it(): void
    {
        $this->changeIn($this->startRun('chat', 'first'), 'first.md');

        $newest = $this->startRun('chat', 'second');

        $this->changeIn($newest, 'second.md');

        DB::enableQueryLog();

        $paths = array_column($this->runs()->fileChangesOf(DriverRunFilters::all()->only($newest)), 'path');
        $queries = array_column(DB::getQueryLog(), 'query');
        $reads = array_filter($queries, static fn (string $query): bool => str_contains($query, 'driver_run_file_changes'));

        $this->assertSame(['second.md'], $paths);
        $this->assertCount(1, $reads);
        $this->assertSame([], $this->runs()->fileChangesOf(DriverRunFilters::all()->only('gone')));
    }

    /**
     * Records that the run changed the files.
     */
    private function changeIn(string $runId, string ...$paths): void
    {
        $changes = array_map(
            static fn (string $path): FileChangeData => new FileChangeData($path, FileChangeType::Update, 1, 0, []),
            array_values($paths),
        );

        $this->dispatch(new RecordFileChangesCommand($runId, RecordFileChangesData::new($changes)));
    }

    /**
     * Starts a run of the acting actor for the subject and gives its id.
     */
    private function startRun(string $inboxId, string $token): string
    {
        return $this->startRunOf($this->actor()->actorId(), $inboxId, $token);
    }

    /**
     * Starts a run of the actor for the subject and gives its id.
     */
    private function startRunOf(string $actorId, string $inboxId, string $token): string
    {
        return $this->dispatch(new CreateDriverRunCommand(
            $actorId,
            $inboxId,
            DriverRun::hashOf($token),
            StreamJsonDriver::class,
            workingFolder: None::create(),
        ))->id;
    }

    /**
     * The store of the driver runs.
     */
    private function runs(): DriverRunStore
    {
        return $this->app->make(DriverRunStore::class);
    }
}
