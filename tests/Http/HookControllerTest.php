<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Codex\AppServerDriver;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Sessions\Events\HookCallRefused;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Controllers\Hooks\HookController;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\ScriptsApi;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\TasksApi;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Router;
use PhpOption\None;

#[Tests(HookController::class)]
final class HookControllerTest extends EngineTestCase
{
    use SeedsAccounts;

    private const string SAMPLE_ECHO_HELLO = 'echo hello';

    private const string TOKEN = 'a-token-of-forty-characters-for-the-test';

    public function test_a_recorded_tool_call_is_handled_and_replied_neutrally(): void
    {
        $this->dispatch(new CreateDriverRunCommand($this->actor()->getKey(), 'inbox:01JAAAAAAAAAAAAAAAAAAAAAAA', DriverRun::hashOf(self::TOKEN), driver: StreamJsonDriver::class, workingFolder: None::create()));

        $this->recordEvents();

        $this->withToken(self::TOKEN)->postJson('/hooks/claude', $this->recorded('shell command'))
            ->assertOk()
            ->assertExactJson(['stdout' => '', 'stderr' => '', 'exitCode' => 0]);

        $this->assertRaised(HookCalled::class, fn (HookCalled $call) => $call->event === 'PreToolUse' && $call->toolName === 'Bash');
    }

    public function test_a_shell_command_of_each_provider_is_kept_with_its_output(): void
    {
        foreach ([
            'claude' => StreamJsonDriver::class,
            'codex' => AppServerDriver::class,
        ] as $provider => $driver) {
            $token = self::TOKEN.$provider;

            $this->dispatch(new CreateDriverRunCommand($this->actor()->getKey(), 'inbox:01JAAAAAAAAAAAAAAAAAAAAAAA', DriverRun::hashOf($token), driver: $driver, workingFolder: None::create()));

            $this->withToken($token)->postJson("/hooks/{$provider}", $this->recorded('shell command', $provider))->assertOk();
            $this->withToken($token)->postJson("/hooks/{$provider}", $this->recorded('tool finished', $provider))->assertOk();
        }

        $this->assertDatabaseCount('processes', 2);

        $this->assertDatabaseHas('processes', [
            'command' => self::SAMPLE_ECHO_HELLO,
            'output' => 'hello',
            'status' => 'finished',
        ]);

        $this->assertDatabaseHas('processes', ['command' => self::SAMPLE_ECHO_HELLO, 'output' => 'hello
', 'status' => 'finished']);
    }

    public function test_a_refused_hook_call_keeps_why_it_was_refused(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $tasks = $this->domain(TasksApi::class);

        $task = $this->asActor($agent, fn () => $tasks->create(CreateTaskData::from([
            'title' => 'Fix the socket',
            'brief' => 'It drops.',
        ])));

        $tasks->update($task->id, UpdateTaskData::from(['status' => TaskStatus::Started]));

        $this->dispatch(new CreateDriverRunCommand($agent->getKey(), 'inbox:01JAAAAAAAAAAAAAAAAAAAAAAA', DriverRun::hashOf(self::TOKEN), driver: StreamJsonDriver::class, workingFolder: None::create()));
        $this->recordEvents();

        $this->withToken(self::TOKEN)->postJson('/hooks/claude', $this->recorded('stop'))->assertOk();

        $this->assertRaised(HookCallRefused::class);
        $this->assertDatabaseMissing('driver_run_hook_calls', ['event' => 'Stop', 'refusal' => null]);
    }

    public function test_a_refused_shell_command_leaves_no_running_process(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $source = "GLOBAL SCOPE Journal.Actors.Scope.Agent\n\nON Journal.Agents.Hooks.ToolRequested\n  DENY \"No shell here.\"\nEND\n";

        $this->domain(ScriptsApi::class)->create(CreateScriptData::from([
            'name' => 'No shell',
            'source' => $source,
        ]));

        $this->dispatch(new CreateDriverRunCommand($agent->getKey(), 'inbox:01JAAAAAAAAAAAAAAAAAAAAAAA', DriverRun::hashOf(self::TOKEN), driver: StreamJsonDriver::class, workingFolder: None::create()));

        $this->withToken(self::TOKEN)->postJson('/hooks/claude', $this->recorded('shell command'))->assertOk();

        $this->assertDatabaseMissing('driver_run_hook_calls', ['event' => 'PreToolUse', 'refusal' => null]);
        $this->assertDatabaseMissing('processes', ['status' => 'running']);
    }

    public function test_a_hook_call_skips_the_forgery_validate_tests_never_run(): void
    {
        $route = $this->app->make(Router::class)->getRoutes()->getByName('hooks');

        $this->assertContains(PreventRequestForgery::class, $route->excludedMiddleware());
    }

    public function test_an_unknown_token_is_refused(): void
    {
        $this->withExceptionHandling();

        $this->withToken('no-such-run')->postJson('/hooks/claude', $this->recorded('stop'))->assertUnauthorized();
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
