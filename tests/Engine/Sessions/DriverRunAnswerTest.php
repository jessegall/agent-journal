<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Models\DriverRun;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(DriverRun::class)]
final class DriverRunAnswerTest extends EngineTestCase
{
    /**
     * The inbox id.
     */
    private const string INBOX_ID = '01jbbbbbbbbbbbbbbbbbbbbbbb';

    public function test_a_run_has_just_answered_until_it_works_on(): void
    {
        $run = $this->workInRun($this->actor(), self::INBOX_ID);

        $this->use($run, 'Bash', ToolType::Shell);

        $this->assertFalse($run->hasJustAnswered());

        $this->use($run, 'mcp__journal__messages_create', ToolType::Journal, ['to' => 'agent:7']);

        $this->assertFalse($run->hasJustAnswered());

        $this->use($run, 'mcp__journal__messages_create', ToolType::Journal, ['to' => self::INBOX_ID]);
        $this->use($run, 'mcp__journal__memories_create', ToolType::Journal);

        $this->assertTrue($run->hasJustAnswered());

        $this->use($run, 'Bash', ToolType::Shell);

        $this->assertFalse($run->hasJustAnswered());
    }

    /**
     * The run asks to use the tool.
     *
     * @param  DriverRun  $run
     * @param  string  $name
     * @param  ToolType  $type
     * @param  array<string, mixed>  $input
     */
    private function use(DriverRun $run, string $name, ToolType $type, array $input = []): void
    {
        $payload = ['tool_name' => $name, 'tool_input' => $input];
        $call = new HookCall('PreToolUse', $payload, $type, toolName: new Some($name), shellCall: None::create(), toolSummary: None::create());

        $this->dispatch(new RecordHookCallCommand($run->id, $call, HookResponse::neutral()));
    }
}
