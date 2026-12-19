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
use App\Engine\Sessions\Commands\RecordToolRefusal\RecordToolRefusalCommand;
use App\Engine\Sessions\Data\ToolRefusalData;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;

#[CommandTest(RecordToolRefusalCommand::class)]
final class RecordToolRefusalTest extends EngineTestCase
{
    /**
     * The reason.
     */
    private const string REASON = 'Only an agent in a running turn can start a subagent.';

    public function test_the_refusal_is_written_on_the_newest_request_of_the_tool_without_one(): void
    {
        $runId = $this->startRun();
        $older = $this->request($runId, 'mcp__journal__agents_dispatch');
        $other = $this->request($runId, 'mcp__journal__tasks_create');
        $newer = $this->request($runId, 'mcp__journal__agents_dispatch');

        $this->refuse($runId, 'agents_dispatch');

        $this->assertDatabaseHas('driver_run_hook_calls', [
            'id' => $newer,
            'refusal' => self::REASON,
        ]);

        $this->assertDatabaseHas('driver_run_hook_calls', [
            'id' => $older,
            'refusal' => null,
        ]);

        $this->assertDatabaseHas('driver_run_hook_calls', [
            'id' => $other,
            'refusal' => null,
        ]);

        $this->refuse($runId, 'agents_dispatch');

        $this->assertDatabaseHas('driver_run_hook_calls', [
            'id' => $older,
            'refusal' => self::REASON,
        ]);
    }

    public function test_a_run_without_a_request_of_the_tool_is_left_as_it_is(): void
    {
        $runId = $this->startRun();
        $other = $this->request($runId, 'mcp__journal__tasks_create');

        $this->refuse($runId, 'agents_dispatch');

        $this->assertDatabaseHas('driver_run_hook_calls', [
            'id' => $other,
            'refusal' => null,
        ]);
    }

    /**
     * The id of a run of the test actor's program.
     */
    private function startRun(): string
    {
        $actorId = $this->actor()->actorId();

        $command = new CreateDriverRunCommand(
            $actorId,
            'chat',
            DriverRun::hashOf('token'),
            StreamJsonDriver::class,
            workingFolder: None::create(),
        );

        return $this->dispatch($command)->id;
    }

    /**
     * Records the program's request of the tool on the run, and gives the kept call's id.
     */
    private function request(string $runId, string $toolName): string
    {
        $call = new HookCall(
            'PreToolUse',
            [],
            ToolType::Journal,
            toolName: new Some($toolName),
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        return $this->dispatch(new RecordHookCallCommand($runId, $call, HookResponse::neutral()))->id;
    }

    /**
     * Records that the journal tool refused a call of the run.
     */
    private function refuse(string $runId, string $toolName): void
    {
        $data = ToolRefusalData::new($toolName, self::REASON);

        $this->dispatch(new RecordToolRefusalCommand($runId, $data));
    }
}
