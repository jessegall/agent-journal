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
use App\Engine\Sessions\Listeners\RecordRefusedToolCall;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Testing\Attributes\ListenerTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\Events\ToolRefused;
use Illuminate\Contracts\Events\Dispatcher;

#[ListenerTest(RecordRefusedToolCall::class)]
final class RecordRefusedToolCallTest extends EngineTestCase
{
    public function test_a_refused_journal_tool_call_keeps_its_reason_on_the_runs_request(): void
    {
        $actorId = $this->actor()->actorId();
        $command = new CreateDriverRunCommand($actorId, 'chat', DriverRun::hashOf('token'), StreamJsonDriver::class, workingFolder: None::create());
        $runId = $this->dispatch($command)->id;
        $call = new HookCall('PreToolUse', [], ToolType::Journal, toolName: new Some('mcp__journal__agents_dispatch'), shellCall: None::create(), toolSummary: None::create());
        $requestId = $this->dispatch(new RecordHookCallCommand($runId, $call, HookResponse::neutral()))->id;

        $this->app->make(Dispatcher::class)->dispatch(new ToolRefused('agents_dispatch', new RunOrigin($runId, $actorId, 'inbox:chat'), 'refused'));

        $this->assertDatabaseHas('driver_run_hook_calls', [
            'id' => $requestId,
            'refusal' => 'refused',
        ]);
    }
}
