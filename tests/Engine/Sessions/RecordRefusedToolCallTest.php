<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Events\ToolRefused;
use App\Engine\Sessions\Listeners\RecordRefusedToolCall;
use App\Engine\Sessions\Models\DriverRun;
use Illuminate\Contracts\Events\Dispatcher;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RecordRefusedToolCall::class)]
final class RecordRefusedToolCallTest extends EngineTestCase
{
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

    /**
     * The id of a new run of the actor.
     */
    private function runOf(string $actorId): string
    {
        $hash = DriverRun::hashOf('token');

        return $this->dispatch(new CreateDriverRunCommand($actorId, 'chat', $hash, StreamJsonDriver::class))->id;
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
