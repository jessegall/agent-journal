<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Codex\AppServerDriver;
use App\Engine\Drivers\Dto\ToolFailure;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\HandleHookEvents\HandleHookEventsCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Commands\RecordToolFailure\RecordToolFailureCommand;
use App\Engine\Sessions\Dto\HookEvent;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Events\ToolRefused;
use App\Engine\Sessions\Listeners\RecordRefusedToolCall;
use App\Engine\Sessions\Models\DriverRun;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\SeedsHookEvents;

#[TestSubject(RecordRefusedToolCall::class)]
final class RecordRefusedToolCallTest extends EngineTestCase
{
    use SeedsHookEvents;

    private const string TOOL = 'mcp__journal__agents_dispatch';

    public function test_a_refused_journal_tool_call_keeps_its_reason_on_the_runs_request(): void
    {
        $actorId = $this->actor()->actorId();
        $runId = $this->runOf($actorId);
        $call = new HookCall('PreToolUse', [], ToolType::Journal, toolName: new Some('mcp__journal__agents_dispatch'), shellCall: None::create(), toolSummary: None::create());
        $requestId = $this->dispatch(new RecordHookCallCommand($runId, $call, HookResponse::neutral()))->id;

        $this->app->make(Dispatcher::class)->dispatch(new ToolRefused('agents_dispatch', new RunOrigin($runId, $actorId, 'inbox:chat'), 'refused'));

        $this->assertDatabaseHas('driver_run_hook_calls', [
            'id' => $requestId,
            'refusal' => 'refused',
        ]);
    }

    public function test_the_refusal_stands_on_the_request_of_the_call_the_driver_named_and_not_on_a_newer_one(): void
    {
        $actorId = $this->actor()->actorId();
        $runId = $this->runOf($actorId);
        $refusedId = $this->requestOf($runId, 'toolu_1');
        $newerId = $this->requestOf($runId, 'toolu_2');

        $origin = new RunOrigin($runId, $actorId, 'inbox:chat');
        $refused = new ToolRefused('agents_dispatch', $origin, 'refused', ['claudecode/toolUseId' => 'toolu_1']);

        $this->app->make(Dispatcher::class)->dispatch($refused);
        $this->app->make(Dispatcher::class)->dispatch($refused);

        $this->assertDatabaseHas('driver_run_hook_calls', ['id' => $refusedId, 'refusal' => 'refused']);
        $this->assertDatabaseHas('driver_run_hook_calls', ['id' => $newerId, 'refusal' => null]);
    }

    public function test_a_refusal_that_comes_before_its_request_is_written_once_the_hook_is_handled(): void
    {
        $actorId = $this->actor()->actorId();
        $runId = $this->runOf($actorId, AppServerDriver::class);

        $this->queueHook($actorId, $runId, 'UserPromptSubmit');
        $this->queueHook($actorId, $runId, 'PreToolUse', 'call-1');
        $this->refuse($actorId, $runId, ['callId' => 'call-1']);

        // The stop gives a tool without an end other words, unless the refusal is written before it.
        $this->queueHook($actorId, $runId, 'Stop');

        $this->assertDatabaseEmpty('driver_run_hook_calls');

        $this->dispatch(new HandleHookEventsCommand($actorId));

        $this->assertDatabaseHas('driver_run_hook_calls', ['driver_call_id' => 'call-1', 'refusal' => 'refused']);
        $this->assertDatabaseEmpty('hook_events');
    }

    public function test_a_refusal_whose_request_is_recorded_waits_for_nothing(): void
    {
        $actorId = $this->actor()->actorId();
        $runId = $this->runOf($actorId, AppServerDriver::class);

        $this->queueHook($actorId, $runId, 'PreToolUse', 'call-1');
        $this->dispatch(new HandleHookEventsCommand($actorId));

        $this->refuse($actorId, $runId, ['callId' => 'call-1']);

        $this->assertDatabaseHas('driver_run_hook_calls', ['driver_call_id' => 'call-1', 'refusal' => 'refused']);
        $this->assertDatabaseEmpty('hook_events');
    }

    public function test_a_refusal_whose_hook_never_comes_is_let_go_of(): void
    {
        $actorId = $this->actor()->actorId();
        $runId = $this->runOf($actorId, AppServerDriver::class);

        $this->refuse($actorId, $runId, ['callId' => 'call-1']);

        $this->assertDatabaseCount('hook_events', 1);

        $this->dispatch(new HandleHookEventsCommand($actorId));

        $this->assertDatabaseEmpty('hook_events');
        $this->assertDatabaseEmpty('driver_run_hook_calls');
    }

    public function test_the_drivers_own_report_of_the_failure_does_not_take_the_place_of_the_journals_words(): void
    {
        $actorId = $this->actor()->actorId();
        $runId = $this->runOf($actorId, StreamJsonDriver::class);

        $this->queueHook($actorId, $runId, 'PreToolUse', 'toolu_1');
        $this->refuse($actorId, $runId, ['claudecode/toolUseId' => 'toolu_1']);
        $this->queueHook($actorId, $runId, 'PostToolUseFailure', 'toolu_1');

        $this->dispatch(new HandleHookEventsCommand($actorId));
        $this->dispatch(new RecordToolFailureCommand($runId, new ToolFailure(self::TOOL, 'toolu_1', 'Told again.')));

        $this->assertDatabaseHas('driver_run_hook_calls', ['driver_call_id' => 'toolu_1', 'refusal' => 'refused']);
        $this->assertDatabaseMissing('driver_run_hook_calls', ['refusal' => 'Told again.']);
    }

    /**
     * Puts the hook the driver sent in line, as the program for hooks does before it answers.
     */
    private function queueHook(string $actorId, string $runId, string $event, string|null $callId = null): void
    {
        $tool = $callId === null ? [] : [
            'tool_name' => self::TOOL,
            'tool_use_id' => $callId,
            'tool_input' => ['title' => 'Fix the socket'],
            'error' => 'The driver says it failed.',
        ];

        $payload = ['hook_event_name' => $event, 'prompt' => 'Do it.', ...$tool];

        $hook = new HookEvent((string) Str::ulid(), $runId, $payload, HookResponse::neutral());

        $this->seedHookEvent($actorId, $hook);
    }

    /**
     * Raises the refusal of the call, as the server of the tool does.
     *
     * @param  array<string, string>  $callMeta
     */
    private function refuse(string $actorId, string $runId, array $callMeta): void
    {
        $origin = new RunOrigin($runId, $actorId, 'inbox:chat');

        $this->app->make(Dispatcher::class)->dispatch(new ToolRefused('agents_dispatch', $origin, 'refused', $callMeta));
    }

    /**
     * The id of a new run of the actor.
     */
    private function runOf(string $actorId, string $driver = StreamJsonDriver::class): string
    {
        $hash = DriverRun::hashOf('token');

        return $this->dispatch(new CreateDriverRunCommand($actorId, 'chat', $hash, $driver))->id;
    }

    /**
     * The id of a request of the tool to which the driver gave its own id.
     */
    private function requestOf(string $runId, string $callId): string
    {
        $toolName = new Some('mcp__journal__agents_dispatch');
        $call = new HookCall('PreToolUse', ['tool_use_id' => $callId], ToolType::Journal, toolName: $toolName);

        return $this->dispatch(new RecordHookCallCommand($runId, $call, HookResponse::neutral()))->id;
    }
}
