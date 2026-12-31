<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Codex\AppServerDriver;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Drivers\Contracts\ProviderHookProtocol;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Publishing\Commands\PublishAgentFiles\PublishAgentFilesCommand;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Dto\HookEvent;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Sessions\HookEventRunner;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Models\Process;
use App\Engine\States\Enums\HookType;
use App\Http\Controllers\Hooks\HookController;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Contracts\TasksApi;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Drivers\SeenDocker;
use Tests\Hooks\AgentCrowd;
use Tests\Hooks\PlayedAgent;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(HookController::class)]
final class HookControllerTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAccounts;
    use SeedsInbox;

    private const string COMMAND = 'echo hello';

    private const string TOKEN = 'a-token-of-forty-characters-for-the-test';

    private const string SECOND_TOKEN = 'another-token-of-forty-characters-for-it';

    /**
     * The chat subject.
     */
    private const string CHAT_INBOX_ID = '01JAAAAAAAAAAAAAAAAAAAAAAA';

    /**
     * The second chat subject.
     */
    private const string SECOND_CHAT_INBOX_ID = '01JBBBBBBBBBBBBBBBBBBBBBBB';

    private const string RECORDED_TOOL_USE_ID = 'toolu-redacted';

    /**
     * The queries the start of a session and its first prompt cost at most, each with its whole request and with what
     * the open pages get after the answer. They only go down.
     */
    private const array MOST_QUERIES = ['SessionStart' => 63, 'UserPromptSubmit' => 40];

    /**
     * What only the overview of an agent reads, which the agent opens itself after its start.
     */
    private const array OVERVIEW_TABLES = ['memories', 'plans', 'tags'];

    public function test_a_recorded_tool_call_is_handled_and_replied_neutrally(): void
    {
        $this->dispatch(
            new CreateDriverRunCommand(
                $this->actor()->actorId(),
                '01JAAAAAAAAAAAAAAAAAAAAAAA',
                DriverRun::hashOf(self::TOKEN),
                driver: StreamJsonDriver::class,
                workingFolder: None::create(),
            ),
        );

        $this->recordEvents();

        $this->withToken(self::TOKEN)->postJson('/hooks/claude', $this->recorded('shell command'))
            ->assertOk()
            ->assertExactJson(['exitCode' => 0]);

        $this->assertRaised(
            HookCalled::class,
            fn (HookCalled $call) => $call->event === 'PreToolUse' && $call->toolName->isSameAs(new Some('Bash')),
        );
    }

    public function test_a_stop_after_a_tool_rust_answered_is_the_newest_call(): void
    {
        $this->dispatch(new CreateDriverRunCommand(
            $this->agentActor()->actorId(),
            self::CHAT_INBOX_ID,
            DriverRun::hashOf(self::TOKEN),
            driver: StreamJsonDriver::class,
        ));

        $run = DriverRun::query()->sole();

        // Rust writes the id of a hook in lower case.
        $hookId = Str::lower((string) Str::ulid());
        $tool = new HookEvent($hookId, $run->id, $this->recorded('shell command'), HookResponse::neutral());

        $this->seedHookEvent($run->actor_id, $tool);
        $this->app->make(HookEventRunner::class)->run($run->actor_id);

        $this->travel(1)->seconds();

        $stop = [
            ...$this->recorded('shell command'),
            'hook_event_name' => HookType::StopRequested->value,
        ];

        $this->withToken(self::TOKEN)->postJson('/hooks/claude', $stop)->assertOk();

        $this->assertSame(
            [HookType::StopRequested->value, HookType::ToolRequested->value],
            $run->refresh()->hookCalls()->newestFirst()->pluck('event')->all(),
        );
    }

    public function test_a_call_sent_again_under_its_key_gets_the_first_reply_and_is_handled_once(): void
    {
        $this->dispatch(
            new CreateDriverRunCommand(
                $this->actor()->actorId(),
                '01JAAAAAAAAAAAAAAAAAAAAAAA',
                DriverRun::hashOf(self::TOKEN),
                driver: StreamJsonDriver::class,
                workingFolder: None::create(),
            ),
        );

        $headers = [HookController::KEY_HEADER => 'tmp.call-1'];

        foreach ([1, 2] as $attempt) {
            $this->withToken(self::TOKEN)->withHeaders($headers)->postJson('/hooks/claude', $this->recorded('shell command'))
                ->assertOk()
                ->assertExactJson(['exitCode' => 0]);
        }

        $this->withToken(self::TOKEN)->withHeaders([HookController::KEY_HEADER => 'tmp.call-2'])
            ->postJson('/hooks/claude', $this->recorded('shell command'))
            ->assertOk();

        $this->assertSame(2, DriverRun::query()->sole()->hookCalls()->count());
    }

    public function test_a_refusal_survives_a_lost_cache_and_its_name_takes_no_other_call(): void
    {
        $this->withExceptionHandling();

        $this->dispatch(new CreateDriverRunCommand(
            $this->actor()->actorId(),
            '01JAAAAAAAAAAAAAAAAAAAAAAA',
            DriverRun::hashOf(self::TOKEN),
            driver: StreamJsonDriver::class,
        ));

        $send = fn (string $source): TestResponse => $this->withToken(self::TOKEN)
            ->withHeaders([HookController::KEY_HEADER => 'tmp.start'])
            ->postJson('/hooks/claude', [
                'hook_event_name' => 'SessionStart',
                'source' => $source,
            ]);

        $first = $send('startup')->assertOk()->json();

        Cache::clear();

        $this->assertSame($first, $send('startup')->assertOk()->json());
        $this->assertFalse($send('resume')->isSuccessful());
        $this->assertSame(1, DriverRun::query()->sole()->hookCalls()->count());
    }

    public function test_a_child_that_starts_again_after_its_compaction_is_no_start_of_the_agent(): void
    {
        $this->dispatch(
            new CreateDriverRunCommand(
                $this->actor()->actorId(),
                '01JAAAAAAAAAAAAAAAAAAAAAAA',
                DriverRun::hashOf(self::TOKEN),
                driver: StreamJsonDriver::class,
                workingFolder: None::create(),
            ),
        );

        $start = [
            ...$this->recorded('session start'),
            'source' => 'compact',
        ];

        $this->withToken(self::TOKEN)->postJson('/hooks/claude', [
            ...$start,
            'agent_id' => 'agent-redacted',
        ])
            ->assertOk()
            ->assertExactJson(['exitCode' => 0]);

        $this->assertDatabaseCount('driver_run_hook_calls', 0);

        $this->withToken(self::TOKEN)->postJson('/hooks/claude', $start)->assertOk();

        $this->assertDatabaseCount('driver_run_hook_calls', 1);
    }

    public function test_a_terminal_shows_the_added_context_only_while_the_developer_setting_is_on(): void
    {
        $agent = $this->agentActor();
        $inbox = $this->openInbox('Talk', [$this->actor(), $agent]);

        foreach ([DriverRunType::Terminal, DriverRunType::Turn] as $type) {
            $token = self::TOKEN.$type->value;

            $this->dispatch(
                new CreateDriverRunCommand(
                    $agent->actorId(),
                    $inbox->id,
                    DriverRun::hashOf($token),
                    driver: StreamJsonDriver::class,
                    type: $type,
                ),
            );

            foreach ([false, true] as $isOn) {
                $this->dispatch(new UpdateSettingCommand(ProviderHookProtocol::SHOW_CONTEXT, $isOn));

                $this->asActor($this->actor(), fn () => $this->domain(InboxesApi::class)->send($inbox->id, 'Use the blue one.'));

                $payload = $this->recorded('tool finished');
                $reply = $this->withToken($token)->postJson('/hooks/claude', $payload)->assertOk()->json('stdout');
                $isShown = $isOn && $type->is(DriverRunType::Terminal);

                $this->assertStringContainsString('additionalContext', $reply);
                $this->assertSame($isShown, str_contains($reply, 'systemMessage'));
            }
        }
    }

    public function test_a_terminal_shows_one_line_of_a_refused_stop_and_the_whole_refusal_after_a_few(): void
    {
        foreach (['claude' => StreamJsonDriver::class, 'codex' => AppServerDriver::class] as $provider => $driver) {
            $token = self::TOKEN.$provider;
            $stop = $this->startedTurnWithAWaitingMessage($token, $driver, DriverRunType::Terminal);
            $replies = [];

            foreach (range(1, 4) as $ignored) {
                $replies[] = $this->withToken($token)->postJson("/hooks/{$provider}", $stop)->assertOk()->json();
            }

            $short = __('core.hook_controller.short_stop');

            if ($provider === 'claude') {
                $output = json_decode($replies[0]['stdout'], true);

                $this->assertSame(0, $replies[0]['exitCode']);
                $this->assertSame($short, $output['hookSpecificOutput']['additionalContext']);
                $this->assertSame(2, $replies[3]['exitCode']);
                $this->assertNotSame($short, $replies[3]['stderr']);
            } else {
                $this->assertSame(2, $replies[0]['exitCode']);
                $this->assertSame($short, $replies[0]['stderr']);
                $this->assertNotSame($short, $replies[3]['stderr']);
            }
        }
    }

    public function test_a_stop_is_refused_whole_in_a_terminal_that_shows_the_context_and_outside_one(): void
    {
        foreach ([[DriverRunType::Terminal, true], [DriverRunType::Turn, false]] as [$type, $isOn]) {
            $token = self::TOKEN.$type->value;

            $this->dispatch(new UpdateSettingCommand(ProviderHookProtocol::SHOW_CONTEXT, $isOn));
            $stop = $this->startedTurnWithAWaitingMessage($token, StreamJsonDriver::class, $type);
            $reply = $this->withToken($token)->postJson('/hooks/claude', $stop)->assertOk()->json();

            $this->assertSame(2, $reply['exitCode']);
            $this->assertNotSame(__('core.hook_controller.short_stop'), $reply['stderr']);
        }
    }

    public function test_a_shell_command_of_each_provider_is_kept_with_its_output(): void
    {
        foreach ([
            'claude' => StreamJsonDriver::class,
            'codex' => AppServerDriver::class,
        ] as $provider => $driver) {
            $token = self::TOKEN.$provider;

            $this->dispatch(
                new CreateDriverRunCommand(
                    $this->actor()->actorId(),
                    '01JAAAAAAAAAAAAAAAAAAAAAAA',
                    DriverRun::hashOf($token),
                    driver: $driver,
                    workingFolder: None::create(),
                ),
            );

            $this->withToken($token)
                ->postJson("/hooks/{$provider}", $this->recorded('shell command', $provider))
                ->assertOk();

            $this->withToken($token)
                ->postJson("/hooks/{$provider}", $this->recorded('tool finished', $provider))
                ->assertOk();
        }

        $this->assertDatabaseCount('processes', 2);

        $this->assertDatabaseHas('processes', [
            'command' => self::COMMAND,
            'output' => 'hello',
            'status' => 'finished',
        ]);

        $this->assertDatabaseHas('processes', ['command' => self::COMMAND, 'output' => 'hello
', 'status' => 'finished']);
    }

    public function test_a_refused_hook_call_keeps_why_it_was_refused(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $tasks = $this->domain(TasksApi::class);

        $task = $this->asActor(
            $agent,
            fn () => $this->dispatch(
                new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: 'It drops.')),
            ),
        );

        $this->dispatch(new UpdateTaskCommand($task->id, UpdateTaskData::new(status: TaskStatus::Started)));

        $this->dispatch(
            new CreateDriverRunCommand(
                $agent->actorId(),
                '01JAAAAAAAAAAAAAAAAAAAAAAA',
                DriverRun::hashOf(self::TOKEN),
                driver: StreamJsonDriver::class,
                workingFolder: None::create(),
            ),
        );

        $this->recordEvents();

        $this->withToken(self::TOKEN)->postJson('/hooks/claude', $this->recorded('stop'))->assertOk();

        $this->assertRaised(HookCalled::class, static fn (HookCalled $call): bool => $call->event === 'Stop');

        $this->assertDatabaseMissing('driver_run_hook_calls', [
            'event' => 'Stop',
            'refusal' => null,
        ]);
    }

    public function test_a_refused_shell_command_leaves_no_running_process(): void
    {
        $this->actor();

        $agent = $this->agentActor();

        $this->dispatch(
            new CreateDriverRunCommand(
                $agent->actorId(),
                '01JAAAAAAAAAAAAAAAAAAAAAAA',
                DriverRun::hashOf(self::TOKEN),
                driver: StreamJsonDriver::class,
                workingFolder: None::create(),
            ),
        );

        $call = array_replace_recursive($this->recorded('shell command'), ['tool_input' => ['command' => 'sleep 30']]);

        $this->withToken(self::TOKEN)->postJson('/hooks/claude', $call)->assertOk();

        $this->assertDatabaseMissing('driver_run_hook_calls', [
            'event' => 'PreToolUse',
            'refusal' => null,
        ]);

        $this->assertDatabaseMissing('processes', ['status' => 'running']);
    }

    public function test_two_shell_requests_with_one_driver_id_are_two_commands_its_finish_leaves_running(): void
    {
        $this->dispatch(
            new CreateDriverRunCommand(
                $this->actor()->actorId(),
                self::CHAT_INBOX_ID,
                DriverRun::hashOf(self::TOKEN),
                driver: StreamJsonDriver::class,
                workingFolder: None::create(),
            ),
        );

        $this->withToken(self::TOKEN)->postJson('/hooks/claude', $this->recorded('shell command'))->assertOk();
        $this->withToken(self::TOKEN)->postJson('/hooks/claude', $this->recorded('shell command'))->assertOk();
        $this->withToken(self::TOKEN)->postJson('/hooks/claude', $this->recorded('tool finished'))->assertOk();

        $processes = Process::query()->get();

        $this->assertCount(2, $processes);
        $this->assertNotSame($processes[0]->tool_call_id, $processes[1]->tool_call_id);

        foreach ($processes as $process) {
            $this->assertSame(ProcessStatus::Running, $process->status);

            $this->assertDatabaseHas('driver_run_hook_calls', [
                'id' => $process->tool_call_id,
                'driver_call_id' => self::RECORDED_TOOL_USE_ID,
            ]);
        }
    }

    public function test_a_shell_command_requested_after_its_run_was_stopped_starts_nothing_while_another_run_goes_on(): void
    {
        $this->app->instance(DockerService::class, new SeenDocker());

        $actorId = $this->actor()->actorId();

        $stopped = $this->dispatch(
            new CreateDriverRunCommand(
                $actorId,
                self::CHAT_INBOX_ID,
                DriverRun::hashOf(self::TOKEN),
                driver: StreamJsonDriver::class,
                workingFolder: None::create(),
            ),
        );

        $working = $this->dispatch(
            new CreateDriverRunCommand(
                $actorId,
                self::SECOND_CHAT_INBOX_ID,
                DriverRun::hashOf(self::SECOND_TOKEN),
                driver: StreamJsonDriver::class,
                workingFolder: None::create(),
            ),
        );

        $this->dispatch(new StopDriverRunCommand($stopped->id));

        $this->withToken(self::TOKEN)->postJson('/hooks/claude', $this->recorded('shell command'))->assertOk();
        $this->withToken(self::SECOND_TOKEN)->postJson('/hooks/claude', $this->recorded('shell command'))->assertOk();

        $this->assertSame([$working->id], Process::query()->toBase()->pluck('run_id')->all());
    }

    public function test_a_hook_call_skips_the_forgery_validate_tests_never_run(): void
    {
        $route = $this->app->make(Router::class)->getRoutes()->getByName('hooks');

        $this->assertContains(PreventRequestForgery::class, $route->excludedMiddleware());
    }

    public function test_the_start_of_a_session_and_its_first_prompt_cost_few_queries(): void
    {
        // What is noted again after a second counts the same on a busy machine.
        $this->freezeTime();

        $this->actingOwner();

        $skill = CreateSkillData::new(name: 'Tasks', description: 'Read first.', body: 'All.', isRequired: true);

        $this->dispatch(new CreateSkillCommand($skill));

        [$first, $second] = $this->startingAgents();

        // What is made once for each program that runs is made for the first of them.
        $this->queriesByHook($first);

        foreach ($this->queriesByHook($second) as $event => $tables) {
            $asked = json_encode(array_count_values($tables), JSON_PRETTY_PRINT);

            $this->assertLessThanOrEqual(self::MOST_QUERIES[$event], count($tables), "{$event}: {$asked}");
            $this->assertSame([], array_intersect(self::OVERVIEW_TABLES, $tables));
        }
    }

    /**
     * The stop of a new run's turn, which the journal refuses each time as a user's message waits for its answer.
     *
     * @param  string  $token
     * @param  class-string  $driver
     * @param  DriverRunType  $type
     * @return array<string, mixed>
     */
    private function startedTurnWithAWaitingMessage(string $token, string $driver, DriverRunType $type): array
    {
        $agent = $this->agentActor();
        $inbox = $this->openInbox('Talk', [$this->actor(), $agent]);

        $this->dispatch(
            new CreateDriverRunCommand(
                $agent->actorId(),
                $inbox->id,
                DriverRun::hashOf($token),
                driver: $driver,
                type: $type,
            ),
        );

        $provider = $driver === AppServerDriver::class ? 'codex' : 'claude';
        $stop = [...$this->recorded('stop'), 'last_assistant_message' => ''];
        $prompt = [...$stop, 'hook_event_name' => HookType::PromptSubmitted->value, 'prompt' => 'Go on.'];

        $this->withToken($token)->postJson("/hooks/{$provider}", $prompt)->assertOk();
        $this->asActor($this->actor(), fn () => $this->domain(InboxesApi::class)->send($inbox->id, 'Use the blue one.'));

        return $stop;
    }

    public function test_an_unknown_token_is_refused(): void
    {
        $this->withExceptionHandling();

        $this->withToken('no-such-run')->postJson('/hooks/claude', $this->recorded('stop'))->assertUnauthorized();
    }

    /**
     * Two agents whose files are made, each with the start of its session still to come.
     *
     * @return list<PlayedAgent>
     */
    private function startingAgents(): array
    {
        $agents = $this->app->make(AgentCrowd::class)->gather(2, seed: 1);

        $this->dispatch(new PublishAgentFilesCommand(DriverRun::query()->pluck('actor_id')->all()));

        return $agents;
    }

    /**
     * The tables the start and the first prompt of the agent ask, one for each query, by the hook.
     *
     * @param  PlayedAgent  $agent
     * @return array<string, list<string>>
     */
    private function queriesByHook(PlayedAgent $agent): array
    {
        $asked = [];

        foreach (array_slice($agent->opening(), 0, 2) as $hook) {
            $event = $hook['hook_event_name'];

            // Each request starts with nothing read, as the server lets go of it after the one before.
            $this->app->forgetScopedInstances();

            $asked[$event] = $this->tablesAskedBy(
                fn () => $this->withToken($agent->token)->postJson('/hooks/claude', $hook)->assertOk(),
            );
        }

        return $asked;
    }

    /**
     * @param  string  $hookType
     * @param  string  $provider
     * @return array<string, mixed>
     */
    private function recorded(string $hookType, string $provider = 'claude'): array
    {
        $path = base_path("tests/Recordings/Hooks/{$provider}-hooks.json");
        $recording = json_decode((string) file_get_contents($path), true);

        return $recording['payloads'][$hookType];
    }
}
